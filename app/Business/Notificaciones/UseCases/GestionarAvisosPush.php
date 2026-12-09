<?php

namespace App\Business\Notificaciones\UseCases;

use App\Business\Notificaciones\Contracts\EmisorPush;
use App\Business\Notificaciones\Contracts\SuscripcionPushRepository;
use App\Business\Notificaciones\DTO\SuscripcionPush;
use InvalidArgumentException;

/**
 * (+) CU19 Avisos push: el usuario activa o desactiva los avisos del sistema en un
 * navegador/dispositivo, y el sistema le avisa aunque tenga la pestaña cerrada.
 *
 * El mensaje push no lleva datos personales (solo "hay algo nuevo"); el navegador
 * pide con la sesión del usuario la última notificación para mostrarla.
 */
final class GestionarAvisosPush
{
    /**
     * Servicios push de los navegadores. El servidor solo envía a estos dominios
     * (evita que alguien registre una URL interna y el servidor la llame).
     */
    private const SERVICIOS_PUSH = [
        'fcm.googleapis.com',            // Chrome, Edge (Chromium), Opera, Android
        '.push.services.mozilla.com',    // Firefox
        '.notify.windows.com',           // Edge antiguo
        '.push.apple.com',               // Safari (macOS / iPhone)
    ];

    private const CONTENIDO = '{"tipo":"notificacion"}';

    public function __construct(
        private readonly SuscripcionPushRepository $suscripciones,
        private readonly EmisorPush $emisor,
    ) {
    }

    public function disponible(): bool
    {
        return $this->emisor->configurado();
    }

    public function clavePublica(): ?string
    {
        return $this->emisor->configurado() ? $this->emisor->clavePublica() : null;
    }

    public function suscribir(string $idUsuario, string $endpoint, string $p256dh, string $auth, ?string $agente = null): void
    {
        if (! $this->emisor->configurado()) {
            throw new InvalidArgumentException('Los avisos push no están configurados en el servidor.');
        }
        if (! self::endpointValido($endpoint)) {
            throw new InvalidArgumentException('El navegador entregó una dirección de avisos no válida.');
        }
        if (! preg_match('/^[A-Za-z0-9_-]{80,100}={0,2}$/', $p256dh) || ! preg_match('/^[A-Za-z0-9_-]{16,30}={0,2}$/', $auth)) {
            throw new InvalidArgumentException('El navegador entregó claves de cifrado no válidas.');
        }

        $this->suscripciones->guardar(
            new SuscripcionPush($idUsuario, $endpoint, $p256dh, $auth),
            $agente === null ? null : mb_substr($agente, 0, 255),
        );
    }

    public function desuscribir(string $idUsuario, string $endpoint): bool
    {
        return $this->suscripciones->eliminar($idUsuario, $endpoint);
    }

    /**
     * Avisa a los dispositivos de esos usuarios. Lo llama EnviarNotificacion
     * después de responder (no hace esperar al usuario).
     *
     * @param  list<string>  $idsUsuario
     */
    public function avisar(array $idsUsuario): int
    {
        if ($idsUsuario === [] || ! $this->emisor->configurado()) {
            return 0;
        }

        $destinos = $this->suscripciones->deUsuarios($idsUsuario);
        if ($destinos === []) {
            return 0;
        }

        $r = $this->emisor->enviar($destinos, self::CONTENIDO);
        $this->suscripciones->eliminarEndpoints($r['vencidos']);
        $this->suscripciones->marcarEnviados($r['enviados']);

        return count($r['enviados']);
    }

    /**
     * Usuario dueño del dispositivo, validado con su clave "auth" (secreto que solo
     * conocen el navegador y este servidor). Así el service worker puede consultar la
     * última notificación aunque la sesión haya vencido.
     */
    public function usuarioDelDispositivo(string $endpoint, string $auth): ?string
    {
        return self::endpointValido($endpoint) && $auth !== '' ? $this->suscripciones->usuarioDe($endpoint, $auth) : null;
    }

    public static function endpointValido(string $endpoint): bool
    {
        if (strlen($endpoint) > 1000 || ! str_starts_with($endpoint, 'https://')) {
            return false;
        }
        $host = parse_url($endpoint, PHP_URL_HOST);
        if (! is_string($host) || parse_url($endpoint, PHP_URL_PORT) !== null || parse_url($endpoint, PHP_URL_USER) !== null) {
            return false;
        }
        $host = strtolower($host);
        foreach (self::SERVICIOS_PUSH as $dominio) {
            if (str_starts_with($dominio, '.') ? str_ends_with($host, $dominio) : $host === $dominio) {
                return true;
            }
        }

        return false;
    }
}
