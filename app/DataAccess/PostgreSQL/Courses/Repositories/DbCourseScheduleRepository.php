<?php

namespace App\DataAccess\PostgreSQL\Courses\Repositories;

use App\Business\Cursos\Contracts\CourseScheduleRepository;
use App\Business\Cursos\DTO\CourseSchedule;
use App\Business\Cursos\DTO\CourseScheduleSlot;
use Illuminate\Support\Facades\DB;

final class DbCourseScheduleRepository implements CourseScheduleRepository
{
    public function of(string $courseId): CourseSchedule
    {
        $slots = DB::table('horario_curso')
            ->where('id_curso', (int) $courseId)
            ->orderBy('dia_semana')->orderBy('hora_inicio')
            ->get(['dia_semana', 'hora_inicio', 'hora_fin'])
            ->map(static fn (object $r): CourseScheduleSlot => new CourseScheduleSlot(
                (int) $r->dia_semana,
                substr((string) $r->hora_inicio, 0, 5),
                substr((string) $r->hora_fin, 0, 5),
            ))
            ->all();

        return new CourseSchedule($slots, DB::table('curso')->where('id_curso', (int) $courseId)->value('lugar'));
    }

    public function replace(string $courseId, array $slots, ?string $location): void
    {
        DB::transaction(function () use ($courseId, $slots, $location): void {
            DB::table('horario_curso')->where('id_curso', (int) $courseId)->delete();
            if ($slots !== []) {
                DB::table('horario_curso')->insert(array_map(static fn (CourseScheduleSlot $s): array => [
                    'id_curso' => (int) $courseId,
                    'dia_semana' => $s->day,
                    'hora_inicio' => $s->startTime,
                    'hora_fin' => $s->endTime,
                ], $slots));
            }
            DB::table('curso')->where('id_curso', (int) $courseId)->update(['lugar' => $location]);
        });
    }

    public function resetFutureReminders(string $courseId, string $fromDate): void
    {
        DB::table('recordatorio_sesion')->where('id_curso', (int) $courseId)->where('fecha', '>=', $fromDate)->delete();
    }
}
