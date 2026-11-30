<?php

namespace App\Presentation\Livewire\Cursos;

use App\Business\Categorias\UseCases\ManageCategories;
use App\Business\Cursos\DTO\CourseCatalogFilters;
use App\Business\Cursos\DTO\CourseModality;
use App\Business\Cursos\UseCases\SearchPublishedCourses;
use App\Business\Horarios\UseCases\RecommendCourses;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** CU11 Realizar búsqueda · CU12 Filtrar resultados · (+) CU30 Recomendaciones por horario. */
final class CatalogoTutorias extends Component
{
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

    #[Url(except: 'RECIENTES')]
    public string $orden = 'RECIENTES';

    /** (+) CU30: solo tutorías cuyas sesiones no chocan con el horario académico. */
    #[Url(except: false)]
    public bool $compatibles = false;

    protected SearchPublishedCourses $searchCourses;

    protected ManageCategories $categorias;

    protected RecommendCourses $recomendaciones;

    public function boot(SearchPublishedCourses $searchCourses, ManageCategories $categorias, RecommendCourses $recomendaciones): void
    {
        $this->searchCourses = $searchCourses;
        $this->categorias = $categorias;
        $this->recomendaciones = $recomendaciones;
    }

    public function limpiarFiltros(): void
    {
        $this->reset(['search', 'categoria', 'modality', 'free', 'valoracion', 'conCupos', 'orden', 'compatibles']);
    }

    public function render(): View
    {
        $filters = new CourseCatalogFilters(
            search: trim($this->search) !== '' ? mb_substr(trim($this->search), 0, 100) : null,
            modality: CourseModality::tryFrom($this->modality),
            isFree: match ($this->free) { '1' => true, '0' => false, default => null },
            categoryId: ctype_digit($this->categoria) ? $this->categoria : null,
            minRating: in_array($this->valoracion, ['3', '4', '5'], true) ? (int) $this->valoracion : null,
            onlyAvailable: $this->conCupos,
            sort: in_array($this->orden, ['RECIENTES', 'PROXIMOS', 'VALORACION'], true) ? $this->orden : 'RECIENTES',
        );

        $hayFiltros = $this->search !== '' || $this->categoria !== '' || $this->modality !== ''
            || $this->free !== '' || $this->valoracion !== '' || $this->conCupos || $this->compatibles;

        $tutorias = $this->searchCourses->execute($filters);

        // (+) CU30 Recomendaciones según el horario académico
        $userId = (string) auth()->id();
        $tieneHorario = $this->recomendaciones->hasSchedule($userId);
        $ajustes = $tieneHorario ? $this->recomendaciones->fits($userId) : [];
        if ($this->compatibles && $tieneHorario) {
            $tutorias = array_values(array_filter($tutorias, fn ($t) => isset($ajustes[$t->id]) && $ajustes[$t->id]->fitsCompletely()));
        }

        $recomendadas = [];
        if ($tieneHorario && ! $hayFiltros) {
            $porId = [];
            foreach ($tutorias as $t) {
                $porId[$t->id] = $t;
            }
            foreach ($this->recomendaciones->recommended($userId) as $fit) {
                if (isset($porId[$fit->courseId])) {
                    $recomendadas[] = $porId[$fit->courseId];
                }
            }
        }

        return view('livewire.cursos.catalogo-tutorias', [
            'tutorias' => $tutorias,
            'categorias' => $this->categorias->list(),
            'hayFiltros' => $hayFiltros,
            'tieneHorario' => $tieneHorario,
            'ajustes' => $ajustes,
            'recomendadas' => $recomendadas,
        ])->layout('layouts.student')->title('Buscar tutorías');
    }
}
