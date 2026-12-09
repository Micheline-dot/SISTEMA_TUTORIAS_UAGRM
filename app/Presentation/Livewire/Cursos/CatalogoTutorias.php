<?php

namespace App\Presentation\Livewire\Cursos;

use App\Business\Categorias\UseCases\ManageCategories;
use App\Business\Cursos\DTO\CourseCatalogFilters;
use App\Business\Cursos\DTO\CourseModality;
use App\Business\Cursos\UseCases\SearchPublishedCourses;
use App\Business\Horarios\UseCases\RecommendCourses;
use App\Business\Recomendaciones\UseCases\RecommendForStudent;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * CU11 Realizar búsqueda · CU12 Filtrar resultados · (+) CU30 Recomendaciones por horario
 * · (+) CU35 Recomendaciones personalizadas.
 */
final class CatalogoTutorias extends Component
{
    private const ORDENES = ['RELEVANCIA', 'RECIENTES', 'PROXIMOS', 'VALORACION'];

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $categoria = '';

    #[Url(except: '')]
    public string $modality = '';

    #[Url(except: '')]
    public string $free = '';

    #[Url(except: '')]
    public string $valoracion = '';

    #[Url(except: false)]
    public bool $conCupos = false;

    /** RELEVANCIA: por relevancia si hay texto de búsqueda; si no, las más recientes. */
    #[Url(except: 'RELEVANCIA')]
    public string $orden = 'RELEVANCIA';

    /** (+) CU30: solo tutorías cuyas sesiones no chocan con el horario académico. */
    #[Url(except: false)]
    public bool $compatibles = false;

    protected SearchPublishedCourses $searchCourses;

    protected ManageCategories $categorias;

    protected RecommendCourses $recomendaciones;

    protected RecommendForStudent $paraTi;

    public function boot(SearchPublishedCourses $searchCourses, ManageCategories $categorias, RecommendCourses $recomendaciones, RecommendForStudent $paraTi): void
    {
        $this->searchCourses = $searchCourses;
        $this->categorias = $categorias;
        $this->recomendaciones = $recomendaciones;
        $this->paraTi = $paraTi;
    }

    public function limpiarFiltros(): void
    {
        $this->reset(['search', 'categoria', 'modality', 'free', 'valoracion', 'conCupos', 'orden', 'compatibles']);
    }

    /** Quita los filtros pero conserva el texto buscado. */
    public function quitarFiltros(): void
    {
        $this->reset(['categoria', 'modality', 'free', 'valoracion', 'conCupos', 'orden', 'compatibles']);
    }

    /** (+) "¿Quisiste decir…?" */
    public function usarSugerencia(string $texto): void
    {
        $this->search = mb_substr(trim($texto), 0, 100);
    }

    public function render(): View
    {
        $texto = trim($this->search) !== '' ? mb_substr(trim($this->search), 0, 100) : null;
        $filters = new CourseCatalogFilters(
            search: $texto,
            modality: CourseModality::tryFrom($this->modality),
            isFree: match ($this->free) { '1' => true, '0' => false, default => null },
            categoryId: ctype_digit($this->categoria) ? $this->categoria : null,
            minRating: in_array($this->valoracion, ['3', '4', '5'], true) ? (int) $this->valoracion : null,
            onlyAvailable: $this->conCupos,
            sort: in_array($this->orden, self::ORDENES, true) ? $this->orden : 'RELEVANCIA',
        );

        $hayFiltros = $this->search !== '' || $this->categoria !== '' || $this->modality !== ''
            || $this->free !== '' || $this->valoracion !== '' || $this->conCupos || $this->compatibles;

        // (+) Búsqueda híbrida: por texto + por significado (Ollama), fusionadas con RRF.
        $resultado = $this->searchCourses->search($filters);
        $tutorias = $resultado->courses;

        // (+) CU30 Compatibilidad con el horario académico
        $userId = (string) auth()->id();
        $tieneHorario = $this->recomendaciones->hasSchedule($userId);
        $ajustes = $tieneHorario ? $this->recomendaciones->fits($userId) : [];
        if ($this->compatibles && $tieneHorario) {
            $tutorias = array_values(array_filter($tutorias, fn ($t) => isset($ajustes[$t->id]) && $ajustes[$t->id]->fitsCompletely()));
        }

        // Sin resultados con texto: ¿los ocultan los filtros, o el texto no coincide con nada?
        $ocultasPorFiltros = 0;
        $sugerencia = null;
        if ($texto !== null && $tutorias === []) {
            $ocultasPorFiltros = count($this->searchCourses->execute(new CourseCatalogFilters(search: $texto)));
            $sugerencia = $ocultasPorFiltros === 0 ? $this->searchCourses->suggestion($texto) : null;
        }

        return view('livewire.cursos.catalogo-tutorias', [
            'tutorias' => $tutorias,
            'categorias' => $this->categorias->list(),
            'hayFiltros' => $hayFiltros,
            'tieneHorario' => $tieneHorario,
            'ajustes' => $ajustes,
            // (+) CU35 Recomendaciones personalizadas (solo sin filtros, para no distraer de la búsqueda)
            'recomendadas' => $hayFiltros ? [] : $this->paraTi->execute($userId),
            'sugerencia' => $sugerencia,
            'ocultasPorFiltros' => $ocultasPorFiltros,
            'porSignificado' => $resultado->bySemantics,
        ])->layout('layouts.student')->title('Buscar tutorías');
    }
}
