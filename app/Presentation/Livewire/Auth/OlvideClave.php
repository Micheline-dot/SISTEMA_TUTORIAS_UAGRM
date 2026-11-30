<?php

namespace App\Presentation\Livewire\Auth;

use App\Business\Usuarios\UseCases\RecoverPassword;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** (+) CU24 paso 1: el usuario pide el enlace para restablecer su contraseña. */
final class OlvideClave extends Component
{
    public string $correo = '';

    public bool $enviado = false;

    public function enviar(RecoverPassword $recover): void
    {
        $this->validate(['correo' => ['required', 'email', 'max:150']], [
            'correo.required' => 'Escribe tu correo electrónico.',
            'correo.email' => 'Escribe un correo electrónico válido.',
        ]);

        $recover->request($this->correo);

        // Mismo mensaje exista o no la cuenta.
        $this->enviado = true;
    }

    public function render(): View
    {
        return view('presentation.auth.olvide-clave')->layout('layouts.auth');
    }
}
