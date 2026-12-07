<?php

namespace App\Presentation\Livewire\Administracion;

use App\Business\Calificaciones\Exceptions\RatingRuleViolation;
use App\Business\Calificaciones\UseCases\ModerateReviews;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** (+) CU32: el administrador revisa los comentarios reportados por los tutores. */
final class ComentariosReportados extends Component
{
    #[Url(as: 'estado', except: 'PENDIENTE')]
    public string $estado = 'PENDIENTE';

    protected ModerateReviews $moderacion;

    public function boot(ModerateReviews $moderacion): void
    {
        $this->moderacion = $moderacion;
    }

    public function retirar(string $id): void
    {
        $this->resolver($id, 'ELIMINADO', 'Comentario retirado. Se avisó al estudiante.');
    }

    public function desestimar(string $id): void
    {
        $this->resolver($id, 'DESESTIMADO', 'Reporte desestimado. El tutor puede volver a mostrar el comentario si lo desea.');
    }

    private function resolver(string $id, string $decision, string $mensaje): void
    {
        try {
            $this->moderacion->resolve((string) auth()->id(), $id, $decision);
            session()->flash('ok', $mensaje);
        } catch (RatingRuleViolation $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(): View
    {
        $estado = in_array($this->estado, ['PENDIENTE', 'ELIMINADO', 'DESESTIMADO'], true) ? $this->estado : null;

        return view('livewire.administracion.comentarios-reportados', [
            'reportes' => $this->moderacion->reports($estado),
        ])->layout('layouts.admin')->title('Comentarios reportados');
    }
}
