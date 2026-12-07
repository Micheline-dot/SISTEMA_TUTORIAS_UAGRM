<?php

namespace Tests\Integration\Flows;

use App\Business\Usuarios\UseCases\ManageUsers;

/** Control de acceso por rol en todas las rutas de la aplicación. */
final class AccesoPorRolTest extends FlowTestCase
{
    private const COMUNES = ['/inicio', '/mi-perfil', '/notificaciones'];

    private const ESTUDIANTE = ['/estudiante/buscar-tutorias', '/estudiante/mis-inscripciones', '/solicitar-habilitacion'];

    private const TUTOR = ['/tutor/mis-tutorias', '/tutor/perfil-academico', '/tutor/resenas', '/tutor/reportes'];

    private const ADMIN = ['/administracion/solicitudes-tutor', '/administracion/tutorias', '/administracion/usuarios', '/administracion/categorias', '/administracion/reportes'];

    public function test_invitado_es_enviado_al_login(): void
    {
        foreach ([...self::COMUNES, ...self::ESTUDIANTE, ...self::TUTOR, ...self::ADMIN] as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }
        $this->get('/login')->assertOk();
        $this->get('/registro')->assertOk();
    }

    public function test_estudiante(): void
    {
        $this->assertAccess($this->student(), [...self::COMUNES, ...self::ESTUDIANTE], [...self::TUTOR, ...self::ADMIN]);
    }

    public function test_tutor_conserva_el_area_de_estudiante(): void
    {
        $this->assertAccess($this->tutor(), [...self::COMUNES, '/estudiante/buscar-tutorias', ...self::TUTOR], self::ADMIN);
    }

    public function test_administrador(): void
    {
        $this->assertAccess($this->adminId, [...self::COMUNES, ...self::ADMIN], [...self::ESTUDIANTE, ...self::TUTOR]);
    }

    public function test_usuario_desactivado_pierde_el_acceso(): void
    {
        $student = $this->student();
        app(ManageUsers::class)->setActive($this->adminId, $student, false);

        $this->actingAs($this->user($student))->get('/estudiante/mis-inscripciones')->assertRedirect(route('login'));
    }

    public function test_login_no_devuelve_a_una_pagina_de_otro_rol(): void
    {
        // Livewire::test no adjunta sesión a la petición: autenticador equivalente sin regenerar la sesión.
        $this->app->bind(\App\Business\Usuarios\Contracts\SessionAuthenticator::class, fn () => new class implements \App\Business\Usuarios\Contracts\SessionAuthenticator {
            public function attempt(string $email, string $plainTextPassword): ?string
            {
                return \Illuminate\Support\Facades\Auth::attempt(['correo' => $email, 'password' => $plainTextPassword, 'activo' => true]) ? (string) \Illuminate\Support\Facades\Auth::id() : null;
            }

            public function logout(): void
            {
                \Illuminate\Support\Facades\Auth::logout();
            }
        });

        // La página recordada antes del login era de estudiante; entra un administrador.
        $this->get('/estudiante/mis-inscripciones')->assertRedirect(route('login'));
        \Livewire\Livewire::test(\App\Presentation\Livewire\Auth\Login::class)
            ->set('email', 'admin.pruebas@gmail.com')->set('password', self::PASSWORD)
            ->call('login')->assertRedirect(route('home'));
        auth()->logout();

        // Un estudiante sí vuelve a la página que intentaba abrir.
        $student = $this->student();
        $email = \Illuminate\Support\Facades\DB::table('usuario')->where('id_usuario', (int) $student)->value('correo');
        $this->get('/estudiante/mis-inscripciones')->assertRedirect(route('login'));
        \Livewire\Livewire::test(\App\Presentation\Livewire\Auth\Login::class)
            ->set('email', $email)->set('password', self::PASSWORD)
            ->call('login')->assertRedirect(url('/estudiante/mis-inscripciones'));
    }

    public function test_pagina_403_amigable(): void
    {
        $this->actingAs($this->user($this->adminId))->get('/estudiante/buscar-tutorias')
            ->assertForbidden()->assertSee('No tienes acceso a esta sección')->assertSee('Ir a mi inicio')->assertSee('Administrador');
    }

    public function test_menu_muestra_solo_las_secciones_del_rol(): void
    {
        $this->actingAs($this->user($this->student()))->get('/inicio')
            ->assertSee('Área estudiantil')->assertDontSee('Área tutor')->assertDontSee('Administración');
        $this->actingAs($this->user($this->adminId))->get('/inicio')
            ->assertSee('Administración')->assertSee('Reportes')->assertDontSee('Área estudiantil');
    }

    /**
     * @param  list<string>  $allowed
     * @param  list<string>  $denied
     */
    private function assertAccess(string $userId, array $allowed, array $denied): void
    {
        $user = $this->user($userId);
        foreach ($allowed as $uri) {
            $this->actingAs($user)->get($uri)->assertOk();
        }
        foreach ($denied as $uri) {
            $this->actingAs($user)->get($uri)->assertForbidden();
        }
    }
}
