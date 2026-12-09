<?php

namespace App\DataAccess\WebPush;

use App\Business\Notificaciones\Contracts\EmisorPush;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use Throwable;

/**
 * (+) Web Push con la librería minishlink/web-push (cifrado aes128gcm + firma VAPID).
 * Las claves se generan una vez con `php artisan tutorias:vapid` y viven en el .env.
 */
final class MinishlinkEmisorPush implements EmisorPush
{
    public function configurado(): bool
    {
        return (string) config('services.webpush.public_key') !== '' && (string) config('services.webpush.private_key') !== '';
    }

    public function clavePublica(): ?string
    {
        $clave = (string) config('services.webpush.public_key');

        return $clave === '' ? null : $clave;
    }

    public function enviar(array $suscripciones, string $contenido): array
    {
        $resultado = ['enviados' => [], 'vencidos' => []];
        if ($suscripciones === [] || ! $this->configurado()) {
            return $resultado;
        }

        try {
            $factory = new HttpFactory();
            $webPush = new WebPush(
                ['VAPID' => [
                    'subject' => (string) (config('services.webpush.subject') ?: config('app.url')),
                    'publicKey' => (string) config('services.webpush.public_key'),
                    'privateKey' => (string) config('services.webpush.private_key'),
                ]],
                // TTL: el servicio push guarda el aviso 1 día si el dispositivo está apagado.
                // topic: varios avisos pendientes se reemplazan por uno solo.
                ['TTL' => 86400, 'urgency' => 'normal', 'topic' => 'tutorias-notificaciones'],
                new Client(['timeout' => 8, 'connect_timeout' => 4]),
                $factory,
                $factory,
            );

            foreach ($suscripciones as $s) {
                $webPush->queueNotification(Subscription::create([
                    'endpoint' => $s->endpoint,
                    'publicKey' => $s->p256dh,
                    'authToken' => $s->auth,
                    'contentEncoding' => 'aes128gcm',
                ]), $contenido);
            }

            foreach ($webPush->flush() as $report) {
                if ($report->isSuccess()) {
                    $resultado['enviados'][] = $report->getEndpoint();
                } elseif ($report->isSubscriptionExpired()) {
                    $resultado['vencidos'][] = $report->getEndpoint();
                } else {
                    Log::info('Aviso push no entregado: '.$report->getReason());
                }
            }
        } catch (Throwable $e) {
            Log::warning('No se pudieron enviar los avisos push: '.$e->getMessage());
        }

        return $resultado;
    }
}
