<?php

namespace App\Business\Calendario\UseCases;

use App\Business\Calendario\Contracts\ScheduleRepository;
use App\Business\Notificaciones\UseCases\EnviarNotificacion;

/**
 * (+) CU26 Recordatorios: avisa a los inscritos y al tutor de las sesiones de
 * hoy y mañana (ventana de 24 h). Se ejecuta cada hora con el programador de
 * tareas (php artisan schedule:run) y no repite el aviso de una misma sesión.
 */
final class SendSessionReminders
{
    public function __construct(
        private readonly ScheduleRepository $schedule,
        private readonly EnviarNotificacion $notificar,
    ) {
    }

    /** @return int cantidad de sesiones recordadas */
    public function execute(?\DateTimeImmutable $now = null): int
    {
        $now ??= new \DateTimeImmutable();
        $limit = $now->modify('+24 hours');
        $sent = 0;

        foreach ($this->schedule->pendingReminders($now->format('Y-m-d'), $limit->format('Y-m-d')) as $s) {
            $start = new \DateTimeImmutable($s['date'].' '.($s['startTime'] ?? '00:00'));
            // Sin hora: se recuerda el día anterior o el mismo día. Con hora: dentro de las próximas 24 h.
            if ($s['startTime'] !== null && ($start < $now || $start > $limit)) {
                continue;
            }

            $cuando = $this->when($s['date'], $s['startTime'], $now);
            $donde = $s['location'] !== null ? ' Lugar: '.$s['location'].'.' : '';
            $mensaje = "Recuerda la sesión \"{$s['topicName']}\" de la tutoría \"{$s['courseTitle']}\" {$cuando}.{$donde}";
            $mensaje = mb_substr($mensaje, 0, 500);

            $this->notificar->aUsuarios($this->schedule->enrolledStudentIds($s['courseId']), 'Recordatorio de sesión', $mensaje, '/calendario');
            $this->notificar->aUsuario($s['tutorId'], 'Recordatorio: dictas una sesión', $mensaje, '/calendario');
            $this->schedule->markReminded($s['courseId'], $s['topicId']);
            $sent++;
        }

        return $sent;
    }

    private function when(string $date, ?string $time, \DateTimeImmutable $now): string
    {
        $day = $date === $now->format('Y-m-d') ? 'hoy'
            : ($date === $now->modify('+1 day')->format('Y-m-d') ? 'mañana' : 'el '.date('d/m/Y', strtotime($date)));

        return $time === null ? $day : "{$day} a las {$time}";
    }
}
