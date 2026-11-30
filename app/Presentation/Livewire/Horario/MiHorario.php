<?php

namespace App\Presentation\Livewire\Horario;

use App\Business\Horarios\DTO\AcademicBlock;
use App\Business\Horarios\Exceptions\InvalidAcademicSchedule;
use App\Business\Horarios\UseCases\ManageAcademicSchedule;
use App\Business\Horarios\UseCases\RecommendCourses;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * (+) CU29 Gestionar horario académico (manual o importando la boleta) y
 * vista de las tutorías sugeridas en las horas libres (CU30).
 */
final class MiHorario extends Component
{
    use WithFileUploads;

    // Formulario de bloque
    public bool $mostrarForm = false;
    public ?string $bloqueId = null;
    public string $dia = '1';
    public string $inicio = '';
    public string $fin = '';
    public string $tipo = 'CLASE';
    public string $descripcion = '';

    // Importación de la boleta
    public $boleta = null;

    /** @var list<array<string, mixed>> bloques leídos de la boleta, pendientes de confirmar */
    public array $vistaPrevia = [];

    public bool $verSugerencias = true;

    protected ManageAcademicSchedule $horario;

    protected RecommendCourses $recomendaciones;

    public function boot(ManageAcademicSchedule $horario, RecommendCourses $recomendaciones): void
    {
        $this->horario = $horario;
        $this->recomendaciones = $recomendaciones;
    }

    // ---------- Bloques manuales ----------

    public function nuevo(int $dia = 1): void
    {
        $this->resetValidation();
        $this->reset('bloqueId', 'inicio', 'fin', 'descripcion');
        $this->tipo = 'CLASE';
        $this->dia = (string) max(1, min(6, $dia));
        $this->mostrarForm = true;
    }

    public function editar(string $id): void
    {
        foreach ($this->horario->blocks($this->userId()) as $b) {
            if ($b->id === $id) {
                $this->resetValidation();
                $this->bloqueId = $b->id;
                $this->dia = (string) $b->day;
                $this->inicio = $b->startTime;
                $this->fin = $b->endTime;
                $this->tipo = $b->type;
                $this->descripcion = $b->description ?? '';
                $this->mostrarForm = true;

                return;
            }
        }
    }

    public function cancelar(): void
    {
        $this->resetValidation();
        $this->reset('mostrarForm', 'bloqueId', 'inicio', 'fin', 'descripcion');
    }

    public function guardar(): void
    {
        $this->validate([
            'dia' => ['required', 'integer', 'between:1,6'],
            'inicio' => ['required', 'date_format:H:i'],
            'fin' => ['required', 'date_format:H:i'],
            'tipo' => ['required', 'in:'.implode(',', AcademicBlock::TYPES)],
            'descripcion' => ['nullable', 'string', 'max:100'],
        ], [], ['inicio' => 'hora de inicio', 'fin' => 'hora de fin', 'descripcion' => 'descripción']);

        $block = new AcademicBlock($this->bloqueId, (int) $this->dia, $this->inicio, $this->fin, $this->tipo, $this->descripcion);
        try {
            if ($this->bloqueId === null) {
                $this->horario->add($this->userId(), $block);
            } else {
                $this->horario->update($this->userId(), $block);
            }
        } catch (InvalidAcademicSchedule $e) {
            $this->addError('bloque', $e->getMessage());

            return;
        }

        $this->cancelar();
        session()->flash('ok', 'Horario actualizado.');
    }

    public function eliminar(string $id): void
    {
        try {
            $this->horario->remove($this->userId(), $id);
            $this->cancelar();
            session()->flash('ok', 'Bloque eliminado.');
        } catch (InvalidAcademicSchedule $e) {
            $this->addError('bloque', $e->getMessage());
        }
    }

    public function vaciar(): void
    {
        $n = $this->horario->clear($this->userId());
        $this->cancelar();
        session()->flash('ok', "Se eliminaron {$n} bloque(s) de tu horario.");
    }

    // ---------- Importar boleta ----------

    public function leerBoleta(): void
    {
        $this->validate([
            'boleta' => ['required', 'file', 'mimes:pdf', 'max:2048'],
        ], [
            'boleta.required' => 'Selecciona el PDF de tu boleta de inscripción.',
            'boleta.mimes' => 'La boleta debe ser un archivo PDF.',
            'boleta.max' => 'El PDF no debe superar 2 MB.',
        ]);

        try {
            $blocks = $this->horario->previewImport($this->userId(), $this->boleta->getRealPath());
            $this->vistaPrevia = array_map(fn (AcademicBlock $b) => $b->toArray(), $blocks);
        } catch (InvalidAcademicSchedule $e) {
            $this->addError('boleta', $e->getMessage());
        } finally {
            // El PDF tiene datos personales: no se conserva el archivo temporal.
            $this->boleta?->delete();
            $this->reset('boleta');
        }
    }

    public function quitarDeVistaPrevia(int $indice): void
    {
        unset($this->vistaPrevia[$indice]);
        $this->vistaPrevia = array_values($this->vistaPrevia);
    }

    public function descartarImportacion(): void
    {
        $this->reset('vistaPrevia');
    }

    public function confirmarImportacion(): void
    {
        try {
            $result = $this->horario->applyImport(
                $this->userId(),
                array_map(fn (array $b) => AcademicBlock::fromArray($b), $this->vistaPrevia),
            );
        } catch (InvalidAcademicSchedule $e) {
            $this->addError('importacion', $e->getMessage());

            return;
        }

        $this->reset('vistaPrevia');
        $mensaje = "Se importaron {$result['saved']} bloque(s) de tu boleta.";
        if ($result['skipped'] !== []) {
            $mensaje .= ' Se omitieron '.count($result['skipped']).' porque se cruzan con bloques que agregaste a mano: '
                .implode(', ', array_map(fn (AcademicBlock $b) => $b->label().' ('.$b->dayName().' '.$b->startTime.')', $result['skipped'])).'.';
        }
        session()->flash('ok', $mensaje);
    }

    private function userId(): string
    {
        return (string) auth()->id();
    }

    public function render(): View
    {
        $userId = $this->userId();
        $roles = auth()->user()->nombresRoles();
        $esEstudiante = in_array('ESTUDIANTE', $roles, true);
        $bloques = $this->horario->blocks($userId);
        $sugeridas = $this->verSugerencias && $esEstudiante && $bloques !== [] ? $this->recomendaciones->suggestedThisWeek($userId) : [];

        // Rango de la cuadrícula: 07:00–22:00 como mínimo, ampliado si hace falta.
        $desde = 7;
        $hasta = 22;
        foreach ([...array_map(fn ($b) => [$b->startTime, $b->endTime], $bloques), ...array_map(fn ($s) => [$s['startTime'], $s['endTime']], $sugeridas)] as [$i, $f]) {
            $desde = min($desde, (int) substr($i, 0, 2));
            $hasta = max($hasta, (int) ceil(((int) substr($f, 0, 2) * 60 + (int) substr($f, 3, 2)) / 60));
        }

        $esTutor = in_array('TUTOR', $roles, true);

        return view('livewire.horario.mi-horario', [
            'bloques' => $bloques,
            'sugeridas' => $sugeridas,
            'desde' => $desde,
            'hasta' => min(24, $hasta),
            'dias' => AcademicBlock::DAYS,
            'tipos' => AcademicBlock::TYPES,
            'esEstudiante' => $esEstudiante,
        ])->layout($esTutor ? 'layouts.dashboard' : 'layouts.student')->title('Mi horario académico');
    }
}
