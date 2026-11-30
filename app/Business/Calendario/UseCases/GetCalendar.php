<?php

namespace App\Business\Calendario\UseCases;

use App\Business\Calendario\Contracts\ScheduleRepository;
use App\Business\Calendario\DTO\Session;
use App\Business\Usuarios\Contracts\RoleAssignmentRepository;

/**
 * (+) CU26 Ver calendario: sesiones de la semana del usuario, como estudiante
 * (tutorías donde está inscrito) y como tutor (tutorías que dicta).
 */
final class GetCalendar
{
    public function __construct(
        private readonly ScheduleRepository $schedule,
        private readonly RoleAssignmentRepository $roles,
    ) {
    }

    /**
     * @return array{from: string, to: string, days: array<string, list<Session>>}
     *   days: los 7 días (lunes a domingo) de la semana que contiene $anyDate
     */
    public function week(string $userId, string $anyDate): array
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $anyDate) ?: new \DateTimeImmutable('today');
        $monday = $date->modify('monday this week');
        $sunday = $monday->modify('+6 days');

        $days = [];
        for ($d = $monday; $d <= $sunday; $d = $d->modify('+1 day')) {
            $days[$d->format('Y-m-d')] = [];
        }

        foreach ($this->sessions($userId, $monday->format('Y-m-d'), $sunday->format('Y-m-d')) as $s) {
            $days[$s->date][] = $s;
        }

        return ['from' => $monday->format('Y-m-d'), 'to' => $sunday->format('Y-m-d'), 'days' => $days];
    }

    /** @return list<Session> próximas sesiones (hoy en adelante) */
    public function upcoming(string $userId, int $limit = 5, int $days = 30): array
    {
        $today = new \DateTimeImmutable('today');
        $sessions = $this->sessions($userId, $today->format('Y-m-d'), $today->modify("+{$days} days")->format('Y-m-d'));

        return array_slice(array_values(array_filter($sessions, fn (Session $s) => ! $s->completed)), 0, $limit);
    }

    /** @return list<Session> */
    private function sessions(string $userId, string $from, string $to): array
    {
        $sessions = [];
        if ($this->roles->hasRole($userId, 'ESTUDIANTE')) {
            $sessions = $this->schedule->forStudent($userId, $from, $to);
        }
        if ($this->roles->hasRole($userId, 'TUTOR')) {
            $sessions = [...$sessions, ...$this->schedule->forTutor($userId, $from, $to)];
        }

        usort($sessions, fn (Session $a, Session $b) => strcmp($a->sortKey(), $b->sortKey()));

        return $sessions;
    }
}
