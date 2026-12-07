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

    /**
     * (+) Las sesiones salen del horario de la tutoría (vista sesion_curso).
     * topicId = fecha de la sesión (una sesión por curso y fecha).
     */
    public function pendingReminders(string $fromDate, string $toDate): array
    {
        return DB::table('sesion_curso as s')
            ->join('curso as c', 'c.id_curso', '=', 's.id_curso')
            ->where('c.estado', 'PUBLICADO')
            ->whereBetween('s.fecha', [$fromDate, $toDate])
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('recordatorio_sesion as r')
                ->whereColumn('r.id_curso', 's.id_curso')->whereColumn('r.fecha', 's.fecha'))
            ->orderBy('s.fecha')->orderBy('s.hora_inicio')
            ->select(['s.id_curso', 'c.titulo', 's.fecha', 's.hora_inicio', 'c.lugar', 'c.id_tutor', DB::raw(self::TEMAS.' AS temas')])
            ->get()
            ->unique(fn (object $r) => $r->id_curso.'|'.$r->fecha) // dos bloques el mismo día: un solo aviso
            ->map(fn (object $r): array => [
                'courseId' => (string) $r->id_curso,
                'topicId' => substr((string) $r->fecha, 0, 10),
                'courseTitle' => (string) $r->titulo,
                'topicName' => $r->temas ?? 'Sesión de tutoría',
                'date' => substr((string) $r->fecha, 0, 10),
                'startTime' => substr((string) $r->hora_inicio, 0, 5),
                'location' => $r->lugar,
                'tutorId' => (string) $r->id_tutor,
            ])
            ->values()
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

    /** $topicId es la fecha de la sesión (YYYY-MM-DD). */
    public function markReminded(string $courseId, string $topicId): void
    {
        DB::table('recordatorio_sesion')->insertOrIgnore(['id_curso' => (int) $courseId, 'fecha' => $topicId]);
    }

    /** Temas del temario programados para la fecha de la sesión (si los hay). */
    private const TEMAS = "(SELECT string_agg(t.nombre, ' · ' ORDER BY t.id_temario) FROM temario t WHERE t.id_curso = s.id_curso AND t.fecha = s.fecha)";

    private function base(string $fromDate, string $toDate): Builder
    {
        return DB::table('sesion_curso as s')
            ->join('curso as c', 'c.id_curso', '=', 's.id_curso')
            ->join('usuario as tu', 'tu.id_usuario', '=', 'c.id_tutor')
            ->whereIn('c.estado', ['PUBLICADO', 'FINALIZADO'])
            ->whereBetween('s.fecha', [$fromDate, $toDate])
            ->select([
                's.id_curso', 'c.titulo', 's.fecha', 's.hora_inicio', 's.hora_fin', 'c.lugar',
                DB::raw(self::TEMAS.' AS temas'),
                DB::raw("EXISTS (SELECT 1 FROM temario t WHERE t.id_curso = s.id_curso AND t.fecha = s.fecha AND t.estado = 'COMPLETADO') AS completado"),
                'tu.nombres as t_nombres', 'tu.apellidos as t_apellidos',
            ]);
    }

    private function toSession(object $r, string $role, ?string $counterpart): Session
    {
        return new Session(
            courseId: (string) $r->id_curso,
            courseTitle: (string) $r->titulo,
            topicId: substr((string) $r->fecha, 0, 10),
            topicName: $r->temas ?? 'Sesión de tutoría',
            date: substr((string) $r->fecha, 0, 10),
            startTime: substr((string) $r->hora_inicio, 0, 5),
            endTime: substr((string) $r->hora_fin, 0, 5),
            location: $r->lugar,
            role: $role,
            completed: (bool) $r->completado,
            counterpart: $counterpart,
        );
    }
}
