<?php

namespace App\Business\Calendario\Contracts;

use App\Business\Calendario\DTO\Session;

interface ScheduleRepository
{
    /** @return list<Session> sesiones de las tutorías donde el estudiante está inscrito (vigente) */
    public function forStudent(string $studentId, string $fromDate, string $toDate): array;

    /** @return list<Session> sesiones de las tutorías publicadas o finalizadas del tutor */
    public function forTutor(string $tutorId, string $fromDate, string $toDate): array;

    /**
     * Sesiones de tutorías publicadas, pendientes de recordatorio, con fecha entre
     * $fromDate y $toDate (inclusive).
     *
     * @return list<array{courseId: string, topicId: string, courseTitle: string, topicName: string,
     *   date: string, startTime: ?string, location: ?string, tutorId: string}>
     */
    public function pendingReminders(string $fromDate, string $toDate): array;

    /** @return list<string> estudiantes con inscripción vigente en el curso */
    public function enrolledStudentIds(string $courseId): array;

    public function markReminded(string $courseId, string $topicId): void;
}
