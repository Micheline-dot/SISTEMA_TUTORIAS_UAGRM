<?php

namespace Tests\Integration\Flows;

use App\Business\CatalogoAcademico\UseCases\ManageAcademicCatalog;
use App\Business\Cursos\DTO\CourseCatalogFilters;
use App\Business\Cursos\DTO\CourseDraftData;
use App\Business\Cursos\DTO\CourseModality;
use App\Business\Cursos\DTO\CreateCourseDraftInput;
use App\Business\Cursos\UseCases\CreateCourseDraft;
use App\Business\Cursos\UseCases\ManageSyllabus;
use App\Business\Cursos\UseCases\PublishCourseDraft;
use App\Business\Cursos\UseCases\SearchPublishedCourses;
use App\Business\Inscripciones\UseCases\EnrollStudent;
use App\Business\Recomendaciones\DTO\Recommendation;
use App\Business\Recomendaciones\DTO\RecommendationSource;
use App\Business\Recomendaciones\UseCases\RecommendForStudent;
use App\Business\Recomendaciones\UseCases\RecommendRelatedCourses;
use App\Presentation\Livewire\Cursos\CatalogoTutorias;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/**
 * (+) CU11 Búsqueda por texto mejorada · CU34 Tutorías relacionadas ·
 * CU35 Recomendaciones personalizadas (filtrado colaborativo + híbrido).
 */
final class BusquedaRecomendacionFlowTest extends FlowTestCase
{
    /** @param list<string> $topics */
    private function course(string $tutorId, string $title, array $topics = ['Introducción'], int $category = 0, int $seats = 10, string $description = 'Descripción de la tutoría'): string
    {
        $draft = app(CreateCourseDraft::class)->execute(new CreateCourseDraftInput($tutorId, new CourseDraftData(
            $title, $description, CourseModality::VIRTUAL, $seats, true,
            $this->categoryId($category), $this->date(1), $this->date(30),
        )));
        foreach ($topics as $topic) {
            app(ManageSyllabus::class)->addTopic($tutorId, $draft->id, $topic, null);
        }
        app(PublishCourseDraft::class)->execute($draft->id, $tutorId);

        return $draft->id;
    }

    /** @return list<string> */
    private function titles(?string $search): array
    {
        return array_map(fn ($c) => $c->title, app(SearchPublishedCourses::class)->execute(new CourseCatalogFilters(search: $search)));
    }

    /** @param list<Recommendation> $list @return list<string> */
    private function ids(array $list): array
    {
        return array_map(fn (Recommendation $r) => $r->course->id, $list);
    }

    private function enroll(string $student, string ...$courses): void
    {
        foreach ($courses as $course) {
            app(EnrollStudent::class)->execute($student, $course);
        }
    }

    public function test_busqueda_sin_tildes_por_raices_con_errores_y_por_relevancia(): void
    {
        $tutor = $this->tutor('Gutiérrez');
        $this->course($tutor, 'Cálculo I', ['Límites', 'Derivadas parciales']);
        $this->course($tutor, 'Diseño Web', ['HTML y CSS'], category: 1, description: 'Sitios web con buenas prácticas de programación');
        $this->course($tutor, 'Programación Web', ['PHP'], category: 1);

        $this->assertSame(['Cálculo I'], $this->titles('calculo'), 'Sin tildes ni mayúsculas.');
        $this->assertSame(['Cálculo I'], $this->titles('derivada'), 'Por raíz en español y dentro del temario.');
        $this->assertSame(['Cálculo I'], $this->titles('calclo'), 'Tolera un error de escritura.');
        $this->assertCount(3, $this->titles('gutierrez'), 'Nombre del tutor sin tilde.');
        $this->assertSame('Programación Web', $this->titles('programacion web')[0], 'El título que coincide va primero.');
        $this->assertCount(2, $this->titles('programacion web'));
        $this->assertSame([], $this->titles('biología'));
        // Los caracteres especiales no rompen la consulta.
        $this->assertSame([], $this->titles("'&|!:* ()"));
    }

    public function test_sugerencia_quisiste_decir(): void
    {
        $this->course($this->tutor(), 'Estadística Descriptiva');
        $search = app(SearchPublishedCourses::class);

        $this->assertSame([], $this->titles('estadisticaz inferencial bayesiana'));
        $this->assertSame('Estadística Descriptiva', $search->suggestion('estadisticaz inferencial bayesiana'));
        $this->assertNull($search->suggestion('zzzz'));

        Livewire::actingAs($this->user($this->student()))->test(CatalogoTutorias::class)
            ->set('search', 'estadisticaz inferencial bayesiana')->assertSee('¿Quisiste decir')
            ->call('usarSugerencia', 'Estadística Descriptiva')->assertSet('search', 'Estadística Descriptiva')
            ->assertSee('1 tutoría(s) encontrada(s)');
    }

    /** @return array{0: string, 1: string, 2: string, 3: string, 4: string} [nuevo, calculo, algebra, progra, fisica] */
    private function historial(): array
    {
        $tutor = $this->tutor();
        $calculo = $this->course($tutor, 'Cálculo I');
        $algebra = $this->course($tutor, 'Álgebra Lineal');
        $progra = $this->course($tutor, 'Programación Web', category: 1);
        $fisica = $this->course($tutor, 'Física General', category: 2);

        $this->enroll($this->student(), $calculo, $algebra);
        $this->enroll($this->student(), $calculo, $algebra);
        $this->enroll($this->student(), $calculo, $progra);
        $nuevo = $this->student();
        $this->enroll($nuevo, $calculo);

        return [$nuevo, $calculo, $algebra, $progra, $fisica];
    }

    public function test_filtrado_colaborativo_item_item(): void
    {
        [$nuevo, $calculo, $algebra, $progra, $fisica] = $this->historial();

        // Detalle de Cálculo I: Álgebra comparte 2 estudiantes, Programación 1; Física, por contenido.
        $rel = app(RecommendRelatedCourses::class)->execute($calculo, $nuevo);
        $this->assertSame([$algebra, $progra], array_slice($this->ids($rel), 0, 2));
        $this->assertSame(RecommendationSource::COLABORATIVO, $rel[0]->source);
        $this->assertSame('2 estudiantes de esta tutoría también la tomaron', $rel[0]->reason);
        $this->assertGreaterThan($rel[1]->score, $rel[0]->score);
        $this->assertNotContains($calculo, $this->ids($rel));

        // Para el estudiante: colaborativo primero y con el motivo.
        $para = app(RecommendForStudent::class)->execute($nuevo);
        $this->assertSame([$algebra, $progra], array_slice($this->ids($para), 0, 2));
        $this->assertSame('Quienes tomaron «Cálculo I» también se inscribieron', $para[0]->reason);
        $this->assertNotContains($calculo, $this->ids($para), 'No recomienda donde ya está inscrito.');
        $this->assertContains($fisica, $this->ids($para), 'Se completa con otras estrategias.');
    }

    public function test_arranque_en_frio_carrera_facultad_y_restricciones(): void
    {
        $tutor = $this->tutor();
        $p = $this->course($tutor, 'Química');
        $q = $this->course($tutor, 'Bases de Datos', category: 1);
        $lleno = $this->course($tutor, 'Redes', seats: 1);
        $sinInscritos = $this->course($tutor, 'Inglés Técnico', category: 2);

        $deCarrera = $this->student();
        $this->enroll($deCarrera, $q);
        $this->enroll($this->student(), $p);
        $this->enroll($this->student(), $p);
        $this->enroll($this->student(), $lleno);
        $nuevo = $this->student();

        // La carrera se registra después: con carreras registradas el perfil la exige (CU31).
        $facultad = (int) DB::table('facultad')->where('nombre', $this->faculty())->value('id_facultad');
        $carrera = app(ManageAcademicCatalog::class)->createCareer((string) $facultad, 'Ingeniería Informática', null);
        DB::table('usuario')->whereIn('id_usuario', [(int) $deCarrera, (int) $nuevo])->update(['id_carrera' => (int) $carrera]);

        $para = app(RecommendForStudent::class)->execute($nuevo);

        $this->assertSame([$q, $p, $sinInscritos], $this->ids($para), 'Sin historial: carrera → facultad → nuevas; sin la tutoría llena.');
        $this->assertSame(
            [RecommendationSource::CARRERA, RecommendationSource::FACULTAD, RecommendationSource::NUEVA],
            array_map(fn (Recommendation $r) => $r->source, $para),
        );
        $this->assertSame('Popular en Ingeniería Informática', $para[0]->reason);
        $this->assertNotContains($lleno, $this->ids($para));
        $this->assertNotContains($p, $this->ids(app(RecommendForStudent::class)->execute($tutor)), 'El tutor no ve sus propias tutorías.');
    }

    public function test_pantallas_muestran_las_recomendaciones(): void
    {
        [$nuevo, $calculo] = $this->historial();
        $user = $this->user($nuevo);

        Livewire::actingAs($user)->test(CatalogoTutorias::class)
            ->assertSee('Recomendadas para ti')->assertSee('Quienes tomaron «Cálculo I» también se inscribieron')
            ->set('search', 'algebra')->assertSee('Álgebra Lineal')->assertDontSee('Recomendadas para ti');

        $this->actingAs($user)->get(route('estudiante.tutoria', $calculo))->assertOk()
            ->assertSee('Quienes tomaron esta tutoría también tomaron')->assertSee('2 estudiantes de esta tutoría también la tomaron');

        $this->actingAs($user)->get(route('home'))->assertOk()->assertSee('Recomendadas para ti')->assertSee('Álgebra Lineal');
    }
}
