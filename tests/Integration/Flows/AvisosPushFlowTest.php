<?php

namespace Tests\Integration\Flows;

use App\Business\Notificaciones\Contracts\EmisorPush;
use App\Business\Notificaciones\UseCases\EnviarNotificacion;
use App\Business\Notificaciones\UseCases\GestionarAvisosPush;
use App\Business\Notificaciones\UseCases\GestionarMisNotificaciones;
use App\DataAccess\WebPush\MinishlinkEmisorPush;
use App\Presentation\Livewire\Notificaciones\ContadorNotificaciones;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Livewire\Livewire;
use Minishlink\WebPush\VAPID;

/** (+) CU19 Avisos con sonido / del sistema (caso 2) y avisos push con la pestaña cerrada (caso 3). */
final class AvisosPushFlowTest extends FlowTestCase
{
    private const FCM = 'https://fcm.googleapis.com/fcm/send/';

    private FakeEmisorPush $emisor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->emisor = new FakeEmisorPush();
        $this->app->instance(EmisorPush::class, $this->emisor);
        $this->withoutDefer();
    }

    /** @return array{endpoint: string, keys: array{p256dh: string, auth: string}} */
    private function dispositivo(string $sufijo = 'abc'): array
    {
        $b64 = fn (int $n) => rtrim(strtr(base64_encode(random_bytes($n)), '+/', '-_'), '=');

        return ['endpoint' => self::FCM.$sufijo, 'keys' => ['p256dh' => $b64(65), 'auth' => $b64(16)]];
    }

    public function test_activar_avisar_y_quitar_dispositivo(): void
    {
        $student = $this->student();
        $otro = $this->student();
        $pc = $this->dispositivo('pc');

        $this->actingAs($this->user($student))->postJson(route('notificaciones.push.suscribir'), $pc)->assertNoContent();
        $this->actingAs($this->user($student))->postJson(route('notificaciones.push.suscribir'), $this->dispositivo('cel'))->assertNoContent();
        $this->assertSame(2, DB::table('suscripcion_push')->where('id_usuario', (int) $student)->count());

        // Una notificación avisa a todos sus dispositivos (y a nadie más). El aviso no lleva datos personales.
        app(EnviarNotificacion::class)->aUsuario($student, 'Nuevo material', 'Se subió el tema 2', '/notificaciones');
        $this->assertCount(1, $this->emisor->envios);
        $this->assertEqualsCanonicalizing([self::FCM.'pc', self::FCM.'cel'], array_map(fn ($s) => $s->endpoint, $this->emisor->envios[0]['a']));
        $this->assertSame('{"tipo":"notificacion"}', $this->emisor->envios[0]['contenido']);
        $this->assertNotNull(DB::table('suscripcion_push')->where('endpoint', self::FCM.'pc')->value('ultimo_envio'));

        app(EnviarNotificacion::class)->aUsuario($otro, 'Hola', 'Sin dispositivos');
        $this->assertCount(1, $this->emisor->envios);

        // El servicio push da por vencido un dispositivo: se borra.
        $this->emisor->vencidos = [self::FCM.'cel'];
        app(EnviarNotificacion::class)->aUsuario($student, 'Otra', 'Más novedades');
        $this->assertDatabaseMissing('suscripcion_push', ['endpoint' => self::FCM.'cel']);

        // Otro usuario no puede quitar un dispositivo ajeno; el dueño sí.
        $this->actingAs($this->user($otro))->deleteJson(route('notificaciones.push.desuscribir'), ['endpoint' => $pc['endpoint']])->assertNoContent();
        $this->assertDatabaseHas('suscripcion_push', ['endpoint' => $pc['endpoint']]);
        $this->actingAs($this->user($student))->deleteJson(route('notificaciones.push.desuscribir'), ['endpoint' => $pc['endpoint']])->assertNoContent();
        $this->assertDatabaseMissing('suscripcion_push', ['endpoint' => $pc['endpoint']]);
    }

    public function test_solo_acepta_servicios_push_conocidos(): void
    {
        $student = $this->user($this->student());
        foreach (['http://fcm.googleapis.com/x', 'https://127.0.0.1:11434/api', 'https://evil.com/fcm.googleapis.com', 'https://fcm.googleapis.com.evil.com/x', 'https://fcm.googleapis.com:8443/x'] as $malo) {
            $this->actingAs($student)->postJson(route('notificaciones.push.suscribir'), ['endpoint' => $malo] + $this->dispositivo())->assertStatus(422);
        }
        $this->assertTrue(GestionarAvisosPush::endpointValido('https://updates.push.services.mozilla.com/wpush/v2/x'));
        $this->assertTrue(GestionarAvisosPush::endpointValido('https://web.push.apple.com/abc'));

        $malas = ['keys' => ['p256dh' => 'corta', 'auth' => 'x']] + $this->dispositivo();
        $this->actingAs($student)->postJson(route('notificaciones.push.suscribir'), $malas)->assertStatus(422);

        // Sin claves VAPID no se ofrece el push.
        $this->emisor->listo = false;
        $this->assertNull(app(GestionarAvisosPush::class)->clavePublica());
        $this->expectException(InvalidArgumentException::class);
        app(GestionarAvisosPush::class)->suscribir((string) $student->getKey(), self::FCM.'x', $this->dispositivo()['keys']['p256dh'], $this->dispositivo()['keys']['auth']);
    }

    public function test_service_worker_obtiene_la_ultima_y_el_clic_la_abre(): void
    {
        $student = $this->student();
        $d = $this->dispositivo();
        $this->actingAs($this->user($student))->postJson(route('notificaciones.push.suscribir'), $d)->assertNoContent();
        app(EnviarNotificacion::class)->aUsuario($student, 'Tutoría confirmada', 'Cálculo I empieza mañana', '/mis-inscripciones');
        auth()->logout();

        // Sin sesión: se identifica con el endpoint y la clave auth del dispositivo.
        $r = $this->postJson(route('avisos-push.ultima'), ['endpoint' => $d['endpoint'], 'auth' => $d['keys']['auth']])
            ->assertOk()->assertJsonPath('ultima.titulo', 'Tutoría confirmada')->assertJsonPath('noLeidas', 1);
        $this->postJson(route('avisos-push.ultima'), ['endpoint' => $d['endpoint'], 'auth' => 'otra-clave-cualquiera'])->assertNotFound();

        // Clic en el aviso: marca como leída y lleva a su enlace.
        $this->actingAs($this->user($student))->get($r->json('ultima.url'))->assertRedirect('/mis-inscripciones');
        $this->assertNull(app(GestionarMisNotificaciones::class)->ultimaNoLeida($student));
    }

    public function test_campana_y_panel_en_pantalla(): void
    {
        $student = $this->student();
        app(EnviarNotificacion::class)->aUsuario($student, 'Aviso de prueba', 'Mensaje');
        $id = app(GestionarMisNotificaciones::class)->ultimaNoLeida($student)->id;

        Livewire::actingAs($this->user($student))->test(ContadorNotificaciones::class)
            ->assertSeeHtml('data-ultima-id="'.$id.'"')->assertSeeHtml('data-ultima-titulo="Aviso de prueba"');

        $this->actingAs($this->user($student))->get(route('notificaciones'))->assertOk()
            ->assertSee('Avisos en este dispositivo')->assertSee('Activar avisos del sistema')
            ->assertSee('window.AvisosTutorias', false)->assertSee('sonidos/notificacion.mp3', false);
        $this->assertFileExists(public_path('sw.js')); // lo sirve Nginx como archivo estático
    }

    public function test_genera_claves_vapid_sin_mostrar_la_privada(): void
    {
        if (openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]) === false) {
            $this->markTestSkipped('El OpenSSL de este PHP no encuentra openssl.cnf (pasa en Windows sin OPENSSL_CONF); en Linux funciona.');
        }
        $dir = sys_get_temp_dir().'/vapid-'.bin2hex(random_bytes(4));
        mkdir($dir);
        file_put_contents($dir.'/.env', "APP_NAME=Prueba\nVAPID_PUBLIC_KEY=\nVAPID_PRIVATE_KEY=\n");
        $this->app->useEnvironmentPath($dir);

        try {
            $this->artisan('tutorias:vapid')->expectsOutputToContain('la privada no se muestra')->assertSuccessful();
            $env = file_get_contents($dir.'/.env');
            preg_match('/^VAPID_PRIVATE_KEY=(\S+)$/m', $env, $priv);
            preg_match('/^VAPID_PUBLIC_KEY=(\S+)$/m', $env, $pub);
            $this->assertNotEmpty($priv[1] ?? null);
            $this->assertSame(87, strlen($pub[1]));
            $this->assertStringContainsString('APP_NAME=Prueba', $env);

            // No reemplaza claves existentes sin --forzar.
            $this->artisan('tutorias:vapid')->expectsOutputToContain('No se cambiaron')->doesntExpectOutputToContain($priv[1])->assertSuccessful();
            $this->assertSame($env, file_get_contents($dir.'/.env'));

            // El emisor real queda configurado con esas claves.
            config(['services.webpush.public_key' => $pub[1], 'services.webpush.private_key' => $priv[1]]);
            $real = new MinishlinkEmisorPush();
            $this->assertTrue($real->configurado());
            $this->assertSame($pub[1], $real->clavePublica());
            $this->assertSame(['enviados' => [], 'vencidos' => []], $real->enviar([], '{}'));
        } finally {
            @unlink($dir.'/.env');
            @rmdir($dir);
        }
        $this->assertArrayHasKey('publicKey', VAPID::createVapidKeys());
    }
}

/** Emisor de prueba: registra los envíos en lugar de llamar a los servicios push. */
final class FakeEmisorPush implements EmisorPush
{
    public bool $listo = true;

    /** @var list<string> */
    public array $vencidos = [];

    /** @var list<array{a: list<\App\Business\Notificaciones\DTO\SuscripcionPush>, contenido: string}> */
    public array $envios = [];

    public function configurado(): bool
    {
        return $this->listo;
    }

    public function clavePublica(): ?string
    {
        return $this->listo ? 'BClavePublicaDePrueba' : null;
    }

    public function enviar(array $suscripciones, string $contenido): array
    {
        $this->envios[] = ['a' => $suscripciones, 'contenido' => $contenido];
        $vencidos = array_values(array_filter(array_map(fn ($s) => $s->endpoint, $suscripciones), fn ($e) => in_array($e, $this->vencidos, true)));

        return ['enviados' => array_values(array_diff(array_map(fn ($s) => $s->endpoint, $suscripciones), $vencidos)), 'vencidos' => $vencidos];
    }
}
