<?php

namespace App\Business\Horarios\Contracts;

interface TutoringSessionRepository
{
    /**
     * Sesiones con fecha >= $fromDate, hora de inicio y fin, no completadas,
     * de tutorías PUBLICADAS.
     *
     * @return list<array{courseId: string, courseTitle: string, topic: string, date: string, startTime: string, endTime: string}>
     */
    public function upcomingScheduled(string $fromDate): array;

    /**
     * (+) Bloques semanales (horario_curso) de las tutorías PUBLICADAS.
     * day: 1 = lunes … 7 = domingo.
     *
     * @return list<array{courseId: string, day: int, startTime: string, endTime: string}>
     */
    public function weeklySlots(): array;

    /** @return list<string> tutorías donde el usuario ya está inscrito (vigente) o que dicta */
    public function coursesToExclude(string $userId): array;
}
