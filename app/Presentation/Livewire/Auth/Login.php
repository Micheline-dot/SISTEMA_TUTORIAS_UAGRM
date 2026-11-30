<?php

namespace App\Presentation\Livewire\Auth;

use App\Business\Usuarios\DTO\AuthenticateUserInput;
use App\Business\Usuarios\UseCases\AuthenticateUser;
use App\Business\Usuarios\UseCases\InvalidCredentials;
use Illuminate\Http\Request;
use Livewire\Component;

final class Login extends Component
{
    public string $email = '';

    public string $password = '';

    private AuthenticateUser $authenticateUser;

    public function boot(AuthenticateUser $authenticateUser): void
    {
        $this->authenticateUser = $authenticateUser;
    }

    public function login()
    {
        $validated = $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        try {
            $this->authenticateUser->execute(new AuthenticateUserInput(
                $validated['email'],
                $validated['password'],
            ));
        } catch (InvalidCredentials) {
            $this->addError('email', 'Correo o contraseña incorrectos, o cuenta inactiva.');

            return null;
        }

        return redirect()->to($this->destinoPermitido());
    }

    /**
     * Vuelve a la página que se intentó abrir antes del login solo si el rol del
     * usuario tiene permiso (p. ej. un administrador no vuelve a una página de
     * estudiante que quedó recordada de otra sesión); si no, va a Inicio.
     */
    private function destinoPermitido(): string
    {
        $inicio = route('home');
        $intended = session()->pull('url.intended');
        if (! is_string($intended) || $intended === '') {
            return $inicio;
        }

        try {
            $route = app('router')->getRoutes()->match(Request::create($intended));
        } catch (\Throwable) {
            return $inicio;
        }

        $user = auth()->user();
        foreach ($route->gatherMiddleware() as $middleware) {
            if (is_string($middleware) && str_starts_with($middleware, 'rol:')) {
                $roles = array_map(fn ($r) => strtoupper(trim($r)), explode(',', substr($middleware, 4)));
                $permitido = array_filter($roles, fn ($r) => $user?->tieneRol($r));
                if ($permitido === []) {
                    return $inicio;
                }
            }
        }

        return $intended;
    }

    public function render()
    {
        return view('presentation.auth.login')->layout('layouts.auth');
    }
}
