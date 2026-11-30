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

    /** @return list<string> tutorías donde el usuario ya está inscrito (vigente) o que dicta */
    public function coursesToExclude(string $userId): array;
}
