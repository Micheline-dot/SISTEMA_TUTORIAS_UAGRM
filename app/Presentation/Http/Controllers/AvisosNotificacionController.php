<?php

namespace App\Presentation\Http\Controllers;

use App\Business\Notificaciones\UseCases\GestionarAvisosPush;
use App\Business\Notificaciones\UseCases\GestionarMisNotificaciones;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;

/**
 * (+) CU19 Avisos del sistema y avisos push.
 *   - ultima:      la notificación sin leer más reciente. La consulta el service worker al
 *                  recibir un aviso push; se identifica con el endpoint y la clave "auth"
 *                  del dispositivo (no necesita la sesión, que pudo vencer).
 *   - abrir:       marca como leída y lleva a su enlace (clic en el aviso).
 *   - suscribir / desuscribir: activa o desactiva los avisos push en este dispositivo.
 */
final class AvisosNotificacionController
{
    public function ultima(Request $request, GestionarMisNotificaciones $notificaciones, GestionarAvisosPush $push): JsonResponse
    {
        $id = $push->usuarioDelDispositivo((string) $request->input('endpoint', ''), (string) $request->input('auth', ''));
        if ($id === null) {
            return response()->json(['message' => 'Dispositivo no registrado.'], 404)->header('Cache-Control', 'no-store');
        }
        $n = $notificaciones->ultimaNoLeida($id);

        return response()->json([
            'noLeidas' => $notificaciones->contarNoLeidas($id),
            'ultima' => $n === null ? null : [
                'id' => $n->id,
                'titulo' => $n->titulo,
                'mensaje' => $n->mensaje,
                'url' => route('notificaciones.abrir', $n->id, false),
            ],
        ])->header('Cache-Control', 'no-store');
    }

    public function abrir(Request $request, string $id, GestionarMisNotificaciones $notificaciones): RedirectResponse
    {
        $enlace = ctype_digit($id) ? $notificaciones->abrir((string) $request->user()->getAuthIdentifier(), $id) : null;

        return $enlace !== null && str_starts_with($enlace, '/') && ! str_starts_with($enlace, '//')
            ? redirect($enlace)
            : redirect()->route('notificaciones');
    }

    public function suscribir(Request $request, GestionarAvisosPush $push): Response|JsonResponse
    {
        $datos = $request->validate([
            'endpoint' => ['required', 'string', 'max:1000'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:100'],
        ]);

        try {
            $push->suscribir(
                (string) $request->user()->getAuthIdentifier(),
                $datos['endpoint'], $datos['keys']['p256dh'], $datos['keys']['auth'],
                $request->userAgent(),
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->noContent();
    }

    public function desuscribir(Request $request, GestionarAvisosPush $push): Response
    {
        $datos = $request->validate(['endpoint' => ['required', 'string', 'max:1000']]);
        $push->desuscribir((string) $request->user()->getAuthIdentifier(), $datos['endpoint']);

        return response()->noContent();
    }
}
