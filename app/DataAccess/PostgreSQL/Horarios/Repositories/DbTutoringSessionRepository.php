<?php

namespace App\DataAccess\PostgreSQL\Horarios\Repositories;

use App\Business\Horarios\Contracts\TutoringSessionRepository;
use Illuminate\Support\Facades\DB;

final class DbTutoringSessionRepository implements TutoringSessionRepository
{
    private const VIGENTES = ['activa', 'asistio', 'confirmada'];

    public function upcomingScheduled(string $fromDate): array
    {
        return DB::table('temario as t')
            ->join('curso as c', 'c.id_curso', '=', 't.id_curso')
            ->where('c.estado', 'PUBLICADO')
            ->where('t.fecha', '>=', $fromDate)
            ->whereNotNull('t.hora_inicio')
            ->whereNotNull('t.hora_fin')
            ->where('t.estado', '<>', 'COMPLETADO')
            ->orderBy('t.fecha')->orderBy('t.hora_inicio')
            ->get(['t.id_curso', 'c.titulo', 't.nombre', 't.fecha', 't.hora_inicio', 't.hora_fin'])
            ->map(fn (object $r): array => [
                'courseId' => (string) $r->id_curso,
                'courseTitle' => (string) $r->titulo,
                'topic' => (string) $r->nombre,
                'date' => substr((string) $r->fecha, 0, 10),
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
