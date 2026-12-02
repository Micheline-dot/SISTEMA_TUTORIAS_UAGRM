<?php

namespace App\Presentation\Livewire\Administracion;

use App\Business\CatalogoAcademico\Exceptions\AcademicCatalogRuleViolation;
use App\Business\CatalogoAcademico\UseCases\ManageAcademicCatalog;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * (+) CU31 Gestionar facultades y carreras (administrador).
 * Paso 1: registrar la facultad. Paso 2: seleccionarla y registrar sus carreras.
 */
final class GestionarFacultades extends Component
{
    // Formulario de facultad (crear o editar)
    public ?string $facultadEditandoId = null;

    public string $facultadNombre = '';

    public string $facultadSigla = '';

    /** Facultad seleccionada para ver/registrar sus carreras. */
    #[Url(as: 'facultad')]
    public ?string $facultadId = null;

    // Formulario de carrera (crear o editar)
    public ?string $carreraEditandoId = null;

    public string $carreraNombre = '';

    public string $carreraCodigo = '';

    protected ManageAcademicCatalog $catalogo;

    public function boot(ManageAcademicCatalog $catalogo): void
    {
        $this->catalogo = $catalogo;
    }

    // ---------- Facultades ----------

    public function guardarFacultad(): void
    {
        $this->validate([
            'facultadNombre' => ['required', 'string', 'min:3', 'max:150'],
            'facultadSigla' => ['nullable', 'string', 'max:15'],
        ], [], ['facultadNombre' => 'nombre de la facultad', 'facultadSigla' => 'sigla']);

        try {
            if ($this->facultadEditandoId === null) {
                $id = $this->catalogo->createFaculty($this->facultadNombre, $this->facultadSigla);
                $this->facultadId = $id; // pasa directo al paso 2: sus carreras
                $mensaje = 'Facultad registrada. Ahora registra sus carreras.';
            } else {
                $this->catalogo->updateFaculty($this->facultadEditandoId, $this->facultadNombre, $this->facultadSigla);
                $mensaje = 'Facultad actualizada.';
            }

            $this->cancelarFacultad();
            $this->cancelarCarrera();
            session()->flash('ok', $mensaje);
        } catch (AcademicCatalogRuleViolation $e) {
            $this->addError('facultadNombre', $e->getMessage());
        }
    }

    public function editarFacultad(string $id): void
    {
        try {
            $f = $this->catalogo->faculty($id);
            $this->resetValidation();
            $this->facultadEditandoId = $f->id;
            $this->facultadNombre = $f->name;
            $this->facultadSigla = $f->acronym ?? '';
        } catch (AcademicCatalogRuleViolation $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function cancelarFacultad(): void
    {
        $this->reset('facultadEditandoId', 'facultadNombre', 'facultadSigla');
        $this->resetValidation(['facultadNombre', 'facultadSigla']);
    }

    public function alternarFacultad(string $id): void
    {
        $this->accion(fn () => session()->flash('ok', $this->catalogo->toggleFaculty($id) ? 'Facultad activada.' : 'Facultad desactivada: ya no aparecerá en los perfiles.'));
    }

    public function eliminarFacultad(string $id): void
    {
        $this->accion(function () use ($id): void {
            $this->catalogo->deleteFaculty($id);
            if ($this->facultadId === $id) {
                $this->facultadId = null;
            }
            session()->flash('ok', 'Facultad eliminada.');
        });
    }

    public function verCarreras(string $id): void
    {
        $this->facultadId = $id;
        $this->cancelarCarrera();
    }

    // ---------- Carreras ----------

    public function guardarCarrera(): void
    {
        $this->validate([
            'carreraNombre' => ['required', 'string', 'min:3', 'max:150'],
            'carreraCodigo' => ['nullable', 'string', 'max:20'],
        ], [], ['carreraNombre' => 'nombre de la carrera', 'carreraCodigo' => 'código']);

        if ($this->facultadId === null) {
            $this->addError('carreraNombre', 'Primero selecciona una facultad.');

            return;
        }

        try {
            if ($this->carreraEditandoId === null) {
                $this->catalogo->createCareer($this->facultadId, $this->carreraNombre, $this->carreraCodigo);
                $mensaje = 'Carrera registrada.';
            } else {
                $this->catalogo->updateCareer($this->carreraEditandoId, $this->carreraNombre, $this->carreraCodigo);
                $mensaje = 'Carrera actualizada.';
            }

            $this->cancelarCarrera();
            session()->flash('ok', $mensaje);
        } catch (AcademicCatalogRuleViolation $e) {
            $this->addError('carreraNombre', $e->getMessage());
        }
    }

    public function editarCarrera(string $id, string $nombre, ?string $codigo): void
    {
        $this->resetValidation();
        $this->carreraEditandoId = $id;
        $this->carreraNombre = $nombre;
        $this->carreraCodigo = $codigo ?? '';
    }

    public function cancelarCarrera(): void
    {
        $this->reset('carreraEditandoId', 'carreraNombre', 'carreraCodigo');
        $this->resetValidation(['carreraNombre', 'carreraCodigo']);
    }

    public function alternarCarrera(string $id): void
    {
        $this->accion(fn () => session()->flash('ok', $this->catalogo->toggleCareer($id) ? 'Carrera activada.' : 'Carrera desactivada: ya no aparecerá en los perfiles.'));
    }

    public function eliminarCarrera(string $id): void
    {
        $this->accion(function () use ($id): void {
            $this->catalogo->deleteCareer($id);
            session()->flash('ok', 'Carrera eliminada.');
        });
    }

    private function accion(callable $fn): void
    {
        try {
            $fn();
        } catch (AcademicCatalogRuleViolation $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function render(): View
    {
        $facultades = $this->catalogo->faculties();
        $seleccionada = null;
        foreach ($facultades as $f) {
            if ($f->id === $this->facultadId) {
                $seleccionada = $f;
            }
        }

        return view('livewire.administracion.gestionar-facultades', [
            'facultades' => $facultades,
            'seleccionada' => $seleccionada,
            'carreras' => $seleccionada ? $this->catalogo->careers($seleccionada->id) : [],
        ])->layout('layouts.admin')->title('Facultades y carreras');
    }
}
