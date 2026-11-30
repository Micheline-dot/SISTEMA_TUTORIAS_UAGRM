<?php

namespace App\DataAccess\PostgreSQL\Calendario\Repositories;

use App\Business\Calendario\Contracts\ScheduleRepository;
use App\Business\Calendario\DTO\Session;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class DbScheduleRepository implements ScheduleRepository
{
    private const VIGENTES = ['activa', 'asistio', 'confirmada'];

    public function forStudent(string $studentId, string $fromDate, string $toDate): array
    {
        return $this->base($fromDate, $toDate)
            ->join('curso_inscripcion as ci', 'ci.id_curso', '=', 'c.id_curso')
            ->join('inscripcion as i', 'i.id_inscripcion', '=', 'ci.id_inscripcion')
            ->where('i.id_usuario', (int) $studentId)
            ->where('i.estado', true)
            ->whereIn('ci.estado', self::VIGENTES)
            ->get()
            ->map(fn (object $r) => $this->toSession($r, 'ESTUDIANTE', trim($r->t_nombres.' '.$r->t_apellidos)))
            ->all();
    }

    public function forTutor(string $tutorId, string $fromDate, string $toDate): array
    {
        return $this->base($fromDate, $toDate)
            ->where('c.id_tutor', (int) $tutorId)
            ->get()
            ->map(fn (object $r) => $this->toSession($r, 'TUTOR', null))
            ->all();
    }

    public function pendingReminders(string $fromDate, string $toDate): array
    {
        return DB::table('temario as t')
            ->join('curso as c', 'c.id_curso', '=', 't.id_curso')
            ->where('c.estado', 'PUBLICADO')
            ->where('t.recordatorio_enviado', false)
            ->where('t.estado', '<>', 'COMPLETADO')
            ->whereBetween('t.fecha', [$fromDate, $toDate])
            ->orderBy('t.fecha')
            ->get(['t.id_curso', 't.id_temario', 'c.titulo', 't.nombre', 't.fecha', 't.hora_inicio', 't.lugar', 'c.id_tutor'])
            ->map(fn (object $r): array => [
                'courseId' => (string) $r->id_curso,
                'topicId' => (string) $r->id_temario,
                'courseTitle' => (string) $r->titulo,
                'topicName' => $r->nombre,
                'date' => substr((string) $r->fecha, 0, 10),
                'startTime' => $r->hora_inicio === null ? null : substr((string) $r->hora_inicio, 0, 5),
                'location' => $r->lugar,
                'tutorId' => (string) $r->id_tutor,
            ])
            ->all();
    }

    public function enrolledStudentIds(string $courseId): array
    {
        return DB::table('curso_inscripcion as ci')
            ->join('inscripcion as i', 'i.id_inscripcion', '=', 'ci.id_inscripcion')
            ->join('usuario as u', 'u.id_usuario', '=', 'i.id_usuario')
            ->where('ci.id_curso', (int) $courseId)
            ->where('i.estado', true)
            ->where('u.activo', true)
            ->whereIn('ci.estado', self::VIGENTES)
            ->pluck('i.id_usuario')
            ->map(fn ($id) => (string) $id)
            ->unique()
            ->values()
            ->all();
    }

    public function markReminded(string $courseId, string $topicId): void
    {
        DB::table('temario')->where('id_curso', (int) $courseId)->where('id_temario', (int) $topicId)->update(['recordatorio_enviado' => true]);
    }

    private function base(string $fromDate, string $toDate): Builder
    {
        return DB::table('temario as t')
            ->join('curso as c', 'c.id_curso', '=', 't.id_curso')
            ->join('usuario as tu', 'tu.id_usuario', '=', 'c.id_tutor')
            ->whereIn('c.estado', ['PUBLICADO', 'FINALIZADO'])
            ->whereBetween('t.fecha', [$fromDate, $toDate])
            ->select([
                't.id_curso', 't.id_temario', 'c.titulo', 't.nombre', 't.fecha', 't.hora_inicio', 't.hora_fin', 't.lugar', 't.estado',
                'tu.nombres as t_nombres', 'tu.apellidos as t_apellidos',
            ]);
    }

    private function toSession(object $r, string $role, ?string $counterpart): Session
    {
        return new Session(
            courseId: (string) $r->id_curso,
            courseTitle: (string) $r->titulo,
            topicId: (string) $r->id_temario,
            topicName: $r->nombre,
            date: substr((string) $r->fecha, 0, 10),
            startTime: $r->hora_inicio === null ? null : substr((string) $r->hora_inicio, 0, 5),
            endTime: $r->hora_fin === null ? null : substr((string) $r->hora_fin, 0, 5),
            location: $r->lugar,
            role: $role,
            completed: $r->estado === 'COMPLETADO',
            counterpart: $counterpart,
        );
    }
}
