<?php

namespace App\Business\Notificaciones\DTO;

/** (+) Dispositivo donde el usuario activó los avisos push. */
final readonly class SuscripcionPush
{
    public function __construct(
        public string $idUsuario,
        public string $endpoint,
        public string $p256dh,
        public string $auth,
    ) {
    }
}
