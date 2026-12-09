<?php

namespace App\DataAccess\PostgreSQL\Notificaciones\Repositories;

use App\Business\Notificaciones\Contracts\SuscripcionPushRepository;
use App\Business\Notificaciones\DTO\SuscripcionPush;
use Illuminate\Support\Facades\DB;

/** (+) Tabla suscripcion_push (migración 100035). */
final class DbSuscripcionPushRepository implements SuscripcionPushRepository
{
    public function guardar(SuscripcionPush $suscripcion, ?string $agente): void
    {
        // Si el mismo navegador lo usa otra persona, el dispositivo pasa a ella.
        DB::table('suscripcion_push')->upsert([[
            'id_usuario' => (int) $suscripcion->idUsuario,
            'endpoint' => $suscripcion->endpoint,
            'p256dh' => $suscripcion->p256dh,
            'auth' => $suscripcion->auth,
            'agente' => $agente,
            'creado_en' => now(),
        ]], ['endpoint'], ['id_usuario', 'p256dh', 'auth', 'agente', 'creado_en']);
    }

    public function eliminar(string $idUsuario, string $endpoint): bool
    {
        return DB::table('suscripcion_push')
            ->where('id_usuario', (int) $idUsuario)
            ->where('endpoint', $endpoint)
            ->delete() > 0;
    }

    public function deUsuarios(array $idsUsuario): array
    {
        return DB::table('suscripcion_push')
            ->whereIn('id_usuario', array_map('intval', $idsUsuario))
            ->orderBy('id_suscripcion')
            ->get(['id_usuario', 'endpoint', 'p256dh', 'auth'])
            ->map(static fn (object $r): SuscripcionPush => new SuscripcionPush((string) $r->id_usuario, $r->endpoint, $r->p256dh, $r->auth))
            ->all();
    }

    public function eliminarEndpoints(array $endpoints): int
    {
        return $endpoints === [] ? 0 : DB::table('suscripcion_push')->whereIn('endpoint', $endpoints)->delete();
    }

    public function usuarioDe(string $endpoint, string $auth): ?string
    {
        $r = DB::table('suscripcion_push')->where('endpoint', $endpoint)->first(['id_usuario', 'auth']);

        return $r !== null && hash_equals((string) $r->auth, $auth) ? (string) $r->id_usuario : null;
    }

    public function marcarEnviados(array $endpoints): void
    {
        if ($endpoints !== []) {
            DB::table('suscripcion_push')->whereIn('endpoint', $endpoints)->update(['ultimo_envio' => now()]);
        }
    }
}
