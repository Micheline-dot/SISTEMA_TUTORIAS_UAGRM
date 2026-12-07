<?php

namespace App\Presentation\Livewire\Calificaciones;

use App\Business\Calificaciones\Exceptions\RatingRuleViolation;
use App\Business\Calificaciones\UseCases\GetTutorReviews;
use App\Business\Calificaciones\UseCases\ModerateReviews;
use App\Business\Cursos\DTO\ListTutorCoursesInput;
use App\Business\Cursos\UseCases\ListTutorCourses;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** CU18 Ver reseñas y formularios (tutor). */
final class ResenasTutor extends Component
{
    #[Url(as: 'tutoria', except: '')]
    public string $curso = '';

    /** (+) CU32 reseña cuyo comentario se está reportando */
    public ?string $reportandoId = null;

    public string $motivo = '';

    protected GetTutorReviews $resenas;

    protected ListTutorCourses $cursos;

    protected ModerateReviews $moderacion;

    public function boot(GetTutorReviews $resenas, ListTutorCourses $cursos, ModerateReviews $moderacion): void
    {
        $this->resenas = $resenas;
        $this->cursos = $cursos;
        $this->moderacion = $moderacion;
    }

    // ---------- (+) CU32 silenciar y reportar comentarios ----------

    public function silenciar(string $id): void
    {
        $this->accion(fn () => $this->moderacion->hide($this->tutorId(), $id), 'Comentario silenciado: ya no se muestra en tu perfil público. La calificación sigue contando.');
    }

    public function mostrar(string $id): void
    {
        $this->accion(fn () => $this->moderacion->show($this->tutorId(), $id), 'El comentario vuelve a ser visible.');
    }

    public function abrirReporte(string $id): void
    {
        $this->resetValidation();
        $this->reportandoId = $id;
        $this->motivo = '';
    }

    public function cancelarReporte(): void
    {
        $this->reset('reportandoId', 'motivo');
    }

    public function enviarReporte(): void
    {
        $this->validate(['motivo' => ['required', 'string', 'min:'.ModerateReviews::REASON_MIN, 'max:'.ModerateReviews::REASON_MAX]], [], ['motivo' => 'motivo']);

        try {
            $this->moderacion->report($this->tutorId(), (string) $this->reportandoId, $this->motivo);
            $this->cancelarReporte();
            session()->flash('ok', 'Comentario reportado y silenciado. Un administrador lo revisará.');
        } catch (RatingRuleViolation $e) {
            $this->addError('motivo', $e->getMessage());
        }
    }

    private function accion(callable $fn, string $mensaje): void
    {
        try {
            $fn();
            session()->flash('ok', $mensaje);
        } catch (RatingRuleViolation $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    private function tutorId(): string
    {
        return (string) auth()->id();
    }

    public function render(): View
    {
        $tutorId = (string) auth()->id();
        $cursos = array_values(array_filter(
            $this->cursos->execute(new ListTutorCoursesInput($tutorId)),
            fn ($c) => $c->status->value !== 'BORRADOR',
        ));

        return view('livewire.calificaciones.resenas-tutor', [
            'datos' => $this->resenas->execute($tutorId, $this->curso !== '' ? $this->curso : null),
            'cursos' => $cursos,
        ])->layout('layouts.dashboard')->title('Reseñas y encuestas');
    }
}
