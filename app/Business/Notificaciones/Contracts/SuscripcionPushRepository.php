<?php

namespace App\Business\Notificaciones\Contracts;

use App\Business\Notificaciones\DTO\SuscripcionPush;

/** (+) Tabla suscripcion_push (migración 100035). */
interface SuscripcionPushRepository
{
    /** Guarda o actualiza (por endpoint) el dispositivo del usuario. */
    public function guardar(SuscripcionPush $suscripcion, ?string $agente): void;

    /** Quita el dispositivo si pertenece al usuario. */
    public function eliminar(string $idUsuario, string $endpoint): bool;

    /**
     * @param  list<string>  $idsUsuario
     * @return list<SuscripcionPush>
     */
    public function deUsuarios(array $idsUsuario): array;

    /**
     * Borra los dispositivos que el servicio push dio por vencidos.
     *
     * @param  list<string>  $endpoints
     */
    public function eliminarEndpoints(array $endpoints): int;

    /** Dueño del dispositivo si endpoint y clave auth coinciden (la usa el service worker). */
    public function usuarioDe(string $endpoint, string $auth): ?string;

    /** @param  list<string>  $endpoints */
    public function marcarEnviados(array $endpoints): void;
}
