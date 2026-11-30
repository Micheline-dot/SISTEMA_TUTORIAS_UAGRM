<?php

namespace Tests\Integration\Flows;

use App\Business\Usuarios\Exceptions\PasswordResetFailed;
use App\Business\Usuarios\UseCases\RecoverPassword;
use App\DataAccess\Mail\RestablecerClaveMail;
use App\Presentation\Livewire\Auth\OlvideClave;
use App\Presentation\Livewire\Auth\RestablecerClave;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

/** (+) CU24 Recuperar contraseña. */
final class RecuperarClaveFlowTest extends FlowTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    public function test_flujo_completo_con_el_enlace_del_correo(): void
    {
        $id = $this->register('Ana', 'Recupera');
        $email = DB::table('usuario')->where('id_usuario', (int) $id)->value('correo');

        Livewire::test(OlvideClave::class)->set('correo', strtoupper($email))->call('enviar')
            ->assertHasNoErrors()->assertSee('te enviamos un correo');

        $url = null;
        Mail::assertSent(RestablecerClaveMail::class, function (RestablecerClaveMail $m) use ($email, &$url) {
            $url = $m->url;

            return $m->hasTo($email) && str_contains($m->url, '/restablecer-clave/');
        });
        $this->assertNotSame('', DB::table('restablecimiento_clave')->where('correo', $email)->value('token_hash'));

        preg_match('#/restablecer-clave/([a-f0-9]{64})#', $url, $m);
        $token = $m[1];
        $this->assertNotSame(hash('sha256', $token), $token);
        $this->assertSame(hash('sha256', $token), DB::table('restablecimiento_clave')->where('correo', $email)->value('token_hash'));

        $this->get($url)->assertOk()->assertSee('Crear contraseña nueva')->assertSee('Guardar contraseña');

        Livewire::withQueryParams(['correo' => $email])->test(RestablecerClave::class, ['token' => $token])
            ->set('clave', 'NuevaClave2026')->set('confirmacion', 'NuevaClave2026')
            ->call('guardar')->assertHasNoErrors()->assertRedirect(route('login'));

        $this->assertTrue(auth()->attempt(['correo' => $email, 'password' => 'NuevaClave2026']));
        $this->assertNull(DB::table('restablecimiento_clave')->where('correo', $email)->value('token_hash')); // un solo uso
        auth()->logout();
        $this->get($url)->assertSee('ya venció');
    }

    public function test_correo_inexistente_responde_igual_y_no_envia_nada(): void
    {
        Livewire::test(OlvideClave::class)->set('correo', 'nadie.aqui@gmail.com')->call('enviar')
            ->assertHasNoErrors()->assertSee('te enviamos un correo');

        Mail::assertNothingSent();
    }

    public function test_limita_una_solicitud_por_minuto(): void
    {
        $email = DB::table('usuario')->where('id_usuario', (int) $this->register())->value('correo');
        $recover = app(RecoverPassword::class);

        $recover->request($email);
        $recover->request($email);

        Mail::assertSent(RestablecerClaveMail::class, 1);
    }

    public function test_token_vencido_invalido_y_validaciones(): void
    {
        $email = DB::table('usuario')->where('id_usuario', (int) $this->register())->value('correo');
        $recover = app(RecoverPassword::class);
        $recover->request($email);
        $token = null;
        Mail::assertSent(RestablecerClaveMail::class, function ($m) use (&$token) {
            preg_match('#/restablecer-clave/([a-f0-9]{64})#', $m->url, $x);
            $token = $x[1];

            return true;
        });

        foreach ([['corta', 'corta'], ['ClaveLarga123', 'OtraClave123']] as [$p, $c]) {
            try {
                $recover->reset($email, $token, $p, $c);
                $this->fail('Aceptó una contraseña inválida.');
            } catch (PasswordResetFailed) {
                $this->addToAssertionCount(1);
            }
        }

        try {
            $recover->reset($email, str_repeat('a', 64), 'ClaveLarga123', 'ClaveLarga123');
            $this->fail('Aceptó un token falso.');
        } catch (PasswordResetFailed) {
        }

        DB::table('restablecimiento_clave')->where('correo', $email)->update(['creado_en' => now()->subMinutes(61)]);
        $this->assertFalse($recover->isValidToken($email, $token));
        $this->expectException(PasswordResetFailed::class);
        $recover->reset($email, $token, 'ClaveLarga123', 'ClaveLarga123');
    }

    public function test_login_muestra_el_enlace(): void
    {
        $this->get('/login')->assertOk()->assertSee('¿Olvidaste tu contraseña?')->assertSee(route('password.request'), false);
        $this->get('/olvide-mi-clave')->assertOk()->assertSee('Recuperar contraseña');
    }
}
