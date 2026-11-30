<?php

namespace App\Presentation\Livewire\Auth;

use App\Business\Usuarios\Exceptions\PasswordResetFailed;
use App\Business\Usuarios\UseCases\RecoverPassword;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** (+) CU24 paso 2: desde el enlace del correo se crea la contraseña nueva. */
final class RestablecerClave extends Component
{
    #[Locked]
    public string $token = '';

    #[Locked]
    public string $correo = '';

    public string $clave = '';

    public string $confirmacion = '';

    public bool $enlaceValido = true;

    public function mount(string $token, RecoverPassword $recover): void
    {
        $this->token = $token;
        $this->correo = (string) request()->query('correo', '');
        $this->enlaceValido = $this->correo !== '' && $recover->isValidToken($this->correo, $this->token);
    }

    public function guardar(RecoverPassword $recover)
    {
        $this->validate([
            'clave' => ['required', 'string'],
            'confirmacion' => ['required', 'string'],
        ], [
            'clave.required' => 'Escribe la contraseña nueva.',
            'confirmacion.required' => 'Repite la contraseña nueva.',
        ]);

        try {
            $recover->reset($this->correo, $this->token, $this->clave, $this->confirmacion);
        } catch (PasswordResetFailed $e) {
            $this->reset('clave', 'confirmacion');
            $this->addError('clave', $e->getMessage());

            return null;
        }

        session()->flash('status', 'Tu contraseña se actualizó. Ya puedes iniciar sesión con la nueva.');

        return $this->redirectRoute('login', navigate: true);
    }

    public function render(): View
    {
        return view('presentation.auth.restablecer-clave')->layout('layouts.auth');
    }
}
