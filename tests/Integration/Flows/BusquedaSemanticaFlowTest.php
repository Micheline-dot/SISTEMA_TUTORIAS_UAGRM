<?php

namespace Tests\Integration\Flows;

use App\Business\Busqueda\Contracts\TextEmbedder;
use App\Business\Busqueda\Support\Ranking;
use App\Business\Busqueda\UseCases\IndexCourseEmbeddings;
use App\Business\Cursos\DTO\CourseCatalogFilters;
use App\Business\Cursos\DTO\CourseDraftData;
use App\Business\Cursos\DTO\CourseModality;
use App\Business\Cursos\DTO\CreateCourseDraftInput;
use App\Business\Cursos\UseCases\CreateCourseDraft;
use App\Business\Cursos\UseCases\ManageSyllabus;
use App\Business\Cursos\UseCases\PublishCourseDraft;
use App\Business\Cursos\UseCases\SearchPublishedCourses;
use App\Business\Recomendaciones\UseCases\RecommendRelatedCourses;
use App\DataAccess\Ollama\OllamaEmbedder;
use App\Presentation\Livewire\Cursos\CatalogoTutorias;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * (+) CU11 Búsqueda semántica (etapa 2): embeddings + fusión RRF con la búsqueda por texto.
 * Usa un embedder de prueba por temas (sin Ollama) para que el resultado sea predecible.
 */
final class BusquedaSemanticaFlowTest extends FlowTestCase
{
    private FakeTopicEmbedder $embedder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->embedder = new FakeTopicEmbedder();
        $this->app->instance(TextEmbedder::class, $this->embedder);
    }

    private function course(string $tutorId, string $title, string $description = 'Descripción de la tutoría', int $category = 0): string
    {
        $draft = app(CreateCourseDraft::class)->execute(new CreateCourseDraftInput($tutorId, new CourseDraftData(
            $title, $description, CourseModality::VIRTUAL, 10, true,
            $this->categoryId($category), $this->date(1), $this->date(30),
        )));
        app(ManageSyllabus::class)->addTopic($tutorId, $draft->id, 'Introducción', null);
        app(PublishCourseDraft::class)->execute($draft->id, $tutorId);

        return $draft->id;
    }

    /** @return list<string> */
    private function titles(string $search, int $category = -1): array
    {
        $result = app(SearchPublishedCourses::class)->execute(new CourseCatalogFilters(
            search: $search, categoryId: $category >= 0 ? $this->categoryId($category) : null,
        ));

        return array_map(fn ($c) => $c->title, $result);
    }

    public function test_indexa_solo_lo_nuevo_o_modificado(): void
    {
        $tutor = $this->tutor();
        $python = $this->course($tutor, 'Introducción a Python');
        $this->course($tutor, 'Cálculo Diferencial', 'Límites y derivadas');
        $index = app(IndexCourseEmbeddings::class);

        $first = $index->execute();
        $this->assertSame([2, 0, 0], [$first['indexed'], $first['unchanged'], $first['failed']]);
        $this->assertSame(2, DB::table('curso_embedding')->where('modelo', 'tema-prueba')->count());

        $this->assertSame([0, 2], [$index->execute()['indexed'], $index->execute()['unchanged']]);

        DB::table('curso')->where('id_curso', (int) $python)->update(['descripcion' => 'Aprende a escribir código']);
        $this->assertSame(1, $index->execute()['indexed']);
        $this->assertSame(2, $index->execute(force: true)['indexed']);

        $this->artisan('tutorias:indexar')->expectsOutputToContain('sin cambios: 2')->assertSuccessful();
    }

    public function test_encuentra_por_significado_y_fusiona_con_el_texto(): void
    {
        $tutor = $this->tutor();
        $this->course($tutor, 'Introducción a Python', 'Primeros pasos con variables y bucles');
        $this->course($tutor, 'Cálculo Diferencial', 'Límites y derivadas');
        $this->course($tutor, 'SQL desde cero', 'Consultas SELECT y JOIN', category: 1);
        $this->course($tutor, 'Bases de datos relacionales', 'Modelo entidad relación', category: 1);

        // Sin índice: solo búsqueda por texto, que no relaciona "programar" con "Python".
        $this->assertSame([], $this->titles('aprender a programar'));

        app(IndexCourseEmbeddings::class)->execute();

        $this->assertSame(['Introducción a Python'], $this->titles('aprender a programar'));
        // RRF: la que coincide por texto y por significado va primero; la otra aparece por tema.
        $this->assertSame(['Bases de datos relacionales', 'SQL desde cero'], $this->titles('bases de datos'));
        // Los filtros (CU12) se aplican también a lo hallado por significado.
        $this->assertSame([], $this->titles('aprender a programar', category: 1));
        // Otros órdenes siguen respetándose.
        $recientes = app(SearchPublishedCourses::class)->execute(new CourseCatalogFilters(search: 'bases de datos', sort: 'RECIENTES'));
        $this->assertSame(['Bases de datos relacionales', 'SQL desde cero'], array_map(fn ($c) => $c->title, $recientes));

        Livewire::actingAs($this->user($this->student()))
            ->test(CatalogoTutorias::class)
            ->set('search', 'aprender a programar')
            ->assertSee('Introducción a Python')
            ->assertSee('Relacionada por tema con tu búsqueda')
            ->assertDontSee('Cálculo Diferencial');
    }

    public function test_tutorias_relacionadas_por_tema(): void
    {
        $tutor = $this->tutor();
        $python = $this->course($tutor, 'Introducción a Python', category: 0);
        $this->course($tutor, 'Programación en Java', category: 1);
        $this->course($tutor, 'Estadística', 'Media y varianza', category: 2);
        app(IndexCourseEmbeddings::class)->execute();

        $related = app(RecommendRelatedCourses::class)->execute($python, $this->student());

        $this->assertSame(['Programación en Java'], array_map(fn ($r) => $r->course->title, $related));
        $this->assertSame('Tema parecido', $related[0]->reason);
    }

    public function test_sin_ollama_sigue_la_busqueda_por_texto(): void
    {
        $this->app->forgetInstance(TextEmbedder::class);
        $this->app->bind(TextEmbedder::class, OllamaEmbedder::class);
        $this->course($this->tutor(), 'Introducción a Python');
        Cache::flush();
        $ollamaOk = false;
        Http::fake(function ($request) use (&$ollamaOk) {
            return $ollamaOk
                ? Http::response(['embeddings' => array_map(fn () => [0.6, 0.8], (array) $request['input'])])
                : Http::response('error', 500);
        });

        // Desactivada: no llama a Ollama.
        config(['services.ollama.enabled' => false]);
        $this->assertSame(['Introducción a Python'], $this->titles('python'));
        $this->assertSame(0, app(IndexCourseEmbeddings::class)->execute()['indexed']);
        Http::assertNothingSent();

        // Activada pero Ollama caído: el índice queda pendiente y la búsqueda no falla.
        config(['services.ollama.enabled' => true, 'services.ollama.url' => 'http://127.0.0.1:11434']);
        $this->assertSame(1, app(IndexCourseEmbeddings::class)->execute()['failed']);
        $this->assertSame(['Introducción a Python'], $this->titles('python'));
        $this->artisan('tutorias:indexar')->assertFailed();

        // Activada y funcionando: lee los vectores de /api/embed.
        Cache::flush();
        $ollamaOk = true;
        $this->assertSame([[0.6, 0.8]], app(OllamaEmbedder::class)->embed(['hola'], forQuery: true));
        Http::assertSent(fn ($r) => $r['model'] === config('services.ollama.model') && $r['input'] === ['hola']);
        $this->assertSame(1, app(IndexCourseEmbeddings::class)->execute()['indexed']);
    }

    public function test_formulas_de_coseno_y_rrf(): void
    {
        $this->assertEqualsWithDelta(1.0, Ranking::cosine([1, 2], [2, 4]), 1e-9);
        $this->assertEqualsWithDelta(0.0, Ranking::cosine([1, 0], [0, 1]), 1e-9);
        $this->assertSame(0.0, Ranking::cosine([0, 0], [1, 1]));

        $fused = Ranking::rrf([['a', 'b', 'c'], ['c', 'a']]);
        $this->assertSame(['a', 'c', 'b'], array_map('strval', array_keys($fused)));
        $this->assertEqualsWithDelta(1 / 61 + 1 / 62, $fused['a'], 1e-12);
    }
}

/** Embedder de prueba: un eje por tema, cuenta las palabras clave de cada tema. */
final class FakeTopicEmbedder implements TextEmbedder
{
    private const TEMAS = [
        ['python', 'program', 'código', 'java', 'bucles', 'variables'],
        ['sql', 'bases de datos', 'consultas', 'entidad relación', 'tablas'],
        ['cálculo', 'derivadas', 'límites', 'integrales'],
        ['estadística', 'media', 'varianza'],
    ];

    public function model(): string
    {
        return 'tema-prueba';
    }

    public function enabled(): bool
    {
        return true;
    }

    public function minSimilarity(): float
    {
        return 0.5;
    }

    public function embed(array $texts, bool $forQuery = false): ?array
    {
        return array_map(function (string $text): array {
            $text = mb_strtolower($text);

            return array_map(fn (array $words): float => (float) array_sum(array_map(fn ($w) => substr_count($text, $w), $words)), self::TEMAS);
        }, $texts);
    }
}
