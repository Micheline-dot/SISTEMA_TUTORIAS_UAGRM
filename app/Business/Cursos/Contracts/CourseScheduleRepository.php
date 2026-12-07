<?php

namespace App\Business\Cursos\Contracts;

use App\Business\Cursos\DTO\CourseSchedule;
use App\Business\Cursos\DTO\CourseScheduleSlot;

/** (+) Tablas horario_curso y curso.lugar. */
interface CourseScheduleRepository
{
    public function of(string $courseId): CourseSchedule;

    /**
     * Reemplaza todos los bloques y el lugar de la tutoría.
     *
     * @param  list<CourseScheduleSlot>  $slots
     */
    public function replace(string $courseId, array $slots, ?string $location): void;

    /** Borra los recordatorios ya enviados de sesiones futuras (el horario cambió). */
    public function resetFutureReminders(string $courseId, string $fromDate): void;
}
