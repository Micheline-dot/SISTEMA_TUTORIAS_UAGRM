<?php

namespace App\Business\Notificaciones\Contracts;

use App\Business\Notificaciones\DTO\SuscripcionPush;

/** (+) Envía avisos Web Push (protocolo estándar con claves VAPID). */
interface EmisorPush
{
    /** ¿Hay claves VAPID configuradas? Sin ellas no se ofrecen los avisos push. */
    public function configurado(): bool;

    /** Clave pública VAPID que el navegador necesita para suscribirse. */
    public function clavePublica(): ?string;

    /**
     * @param  list<SuscripcionPush>  $suscripciones
     * @return array{enviados: list<string>, vencidos: list<string>} endpoints
     */
    public function enviar(array $suscripciones, string $contenido): array;
}
