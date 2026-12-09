<?php

namespace App\DataAccess\PostgreSQL\Horarios\Repositories;

use App\Business\Horarios\Contracts\TutoringSessionRepository;
use Illuminate\Support\Facades\DB;

final class DbTutoringSessionRepository implements TutoringSessionRepository
{
    private const VIGENTES = ['activa', 'asistio', 'confirmada'];

    public function upcomingScheduled(string $fromDate): array
    {
        // (+) Sesiones generadas del horario de la tutoría (vista sesion_curso).
        return DB::table('sesion_curso as s')
            ->join('curso as c', 'c.id_curso', '=', 's.id_curso')
            ->where('c.estado', 'PUBLICADO')
            ->where('s.fecha', '>=', $fromDate)
            ->orderBy('s.fecha')->orderBy('s.hora_inicio')
            ->get(['s.id_curso', 'c.titulo', 's.fecha', 's.hora_inicio', 's.hora_fin'])
            ->map(fn (object $r): array => [
                'courseId' => (string) $r->id_curso,
                'courseTitle' => (string) $r->titulo,
                'topic' => 'Sesión',
                'date' => substr((string) $r->fecha, 0, 10),
                'startTime' => substr((string) $r->hora_inicio, 0, 5),
                'endTime' => substr((string) $r->hora_fin, 0, 5),
            ])
            ->all();
    }

    public function weeklySlots(): array
    {
        return DB::table('horario_curso as h')
            ->join('curso as c', 'c.id_curso', '=', 'h.id_curso')
            ->where('c.estado', 'PUBLICADO')
            ->orderBy('h.id_curso')->orderBy('h.dia_semana')->orderBy('h.hora_inicio')
            ->get(['h.id_curso', 'h.dia_semana', 'h.hora_inicio', 'h.hora_fin'])
            ->map(fn (object $r): array => [
                'courseId' => (string) $r->id_curso,
                'day' => (int) $r->dia_semana,
                'startTime' => substr((string) $r->hora_inicio, 0, 5),
                'endTime' => substr((string) $r->hora_fin, 0, 5),
            ])
            ->all();
    }

    public function coursesToExclude(string $userId): array
    {
        $enrolled = DB::table('curso_inscripcion as ci')
            ->join('inscripcion as i', 'i.id_inscripcion', '=', 'ci.id_inscripcion')
            ->where('i.id_usuario', (int) $userId)
            ->where('i.estado', true)
            ->whereIn('ci.estado', self::VIGENTES)
            ->pluck('ci.id_curso');
        $own = DB::table('curso')->where('id_tutor', (int) $userId)->pluck('id_curso');

        return $enrolled->merge($own)->map(fn ($id) => (string) $id)->unique()->values()->all();
    }
}
