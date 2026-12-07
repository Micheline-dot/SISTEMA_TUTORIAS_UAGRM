<?php

namespace App\Business\Cursos\UseCases;

use App\Business\Calendario\Contracts\ScheduleRepository;
use App\Business\Cursos\Contracts\CourseRepository;
use App\Business\Cursos\Contracts\CourseScheduleRepository;
use App\Business\Cursos\Contracts\TutorEligibility;
use App\Business\Cursos\DTO\CourseSchedule;
use App\Business\Cursos\DTO\CourseScheduleSlot;
use App\Business\Cursos\DTO\CourseStatus;
use App\Business\Cursos\Policies\CourseOwnershipPolicy;
use App\Business\Notificaciones\UseCases\EnviarNotificacion;

/**
 * (+) Horario de la tutoría (a nivel de curso, ya no por tema).
 *
 * El tutor define en qué días de la semana y horas se dicta, y el lugar
 * (aula o enlace). Cada fecha del periodo (inicio–fin) que cae en uno de
 * esos días es una sesión: así se arman el calendario, los recordatorios y
 * las recomendaciones según el horario académico.
 */
final class ManageCourseSchedule
{
    public const MAX_SLOTS = 14;

    public function __construct(
        private readonly CourseRepository $courses,
        private readonly CourseScheduleRepository $schedules,
        private readonly TutorEligibility $tutors,
        private readonly CourseOwnershipPolicy $ownership,
        private readonly ScheduleRepository $calendar,
        private readonly EnviarNotificacion $notificar,
    ) {
    }

    /** Lectura pública (detalle de la tutoría). */
    public function of(string $courseId): CourseSchedule
    {
        return ctype_digit($courseId) ? $this->schedules->of($courseId) : new CourseSchedule([], null);
    }

    /**
     * @param  list<array{day: int|string, start: ?string, end: ?string}>  $rows
     * @return CourseSchedule el horario guardado
     */
    public function save(string $tutorId, string $courseId, array $rows, ?string $location): CourseSchedule
    {
        if (! $this->tutors->isEnabledTutor($tutorId)) {
            throw new TutorNotEnabled('Only enabled tutors can manage schedules.');
        }

        $course = (ctype_digit($courseId) ? $this->courses->findById($courseId) : null)
            ?? throw new CourseNotFound('Course was not found.');
        $this->ownership->assertOwner($tutorId, $course);

        if (! in_array($course->status, [CourseStatus::BORRADOR, CourseStatus::PUBLICADO], true)) {
            throw new CourseRuleViolation('El horario de una tutoría cancelada o finalizada no se puede modificar.');
        }

        $slots = $this->slots($rows);
        $location = $this->location($location);
        $before = $this->schedules->of($courseId);

        $this->schedules->replace($courseId, $slots, $location);
        $after = $this->schedules->of($courseId);

        if ($course->status === CourseStatus::PUBLICADO
            && ($before->summary() !== $after->summary() || $before->location !== $after->location)) {
            $this->schedules->resetFutureReminders($courseId, date('Y-m-d'));
            $texto = $after->isDefined() ? $after->summary() : 'sin horario definido';
            $this->notificar->aUsuarios(
                $this->calendar->enrolledStudentIds($courseId),
                'Cambió el horario de una tutoría',
                mb_substr("La tutoría \"{$course->title}\" ahora se dicta: {$texto}."
                    .($after->location ? " Lugar: {$after->location}." : ''), 0, 500),
                '/calendario',
            );
        }

        return $after;
    }

    /**
     * @param  list<array{day: int|string, start: ?string, end: ?string}>  $rows
     * @return list<CourseScheduleSlot>
     */
    private function slots(array $rows): array
    {
        $slots = [];
        foreach ($rows as $row) {
            $start = trim((string) ($row['start'] ?? ''));
            $end = trim((string) ($row['end'] ?? ''));
            $day = (int) ($row['day'] ?? 0);

            if ($start === '' && $end === '') {
                continue; // fila vacía
            }
            if (! isset(CourseScheduleSlot::DAYS[$day])) {
                throw new CourseRuleViolation('Selecciona un día válido para cada bloque.');
            }
            foreach (['inicio' => $start, 'fin' => $end] as $label => $value) {
                if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) !== 1) {
                    throw new CourseRuleViolation("La hora de {$label} no es válida (usa HH:MM).");
                }
            }
            if ($end <= $start) {
                throw new CourseRuleViolation('La hora de fin debe ser posterior a la de inicio.');
            }

            $slot = new CourseScheduleSlot($day, $start, $end);
            foreach ($slots as $other) {
                if ($slot->overlaps($other)) {
                    throw new CourseRuleViolation("Los bloques {$other->label()} y {$slot->label()} se superponen.");
                }
            }
            $slots[] = $slot;
        }

        if (count($slots) > self::MAX_SLOTS) {
            throw new CourseRuleViolation('El horario admite como máximo '.self::MAX_SLOTS.' bloques por semana.');
        }

        usort($slots, static fn (CourseScheduleSlot $a, CourseScheduleSlot $b): int => [$a->day, $a->startTime] <=> [$b->day, $b->startTime]);

        return $slots;
    }

    /** Aula ("Aula 236, Módulo 225") o enlace http/https (Meet, Zoom). */
    private function location(?string $location): ?string
    {
        $location = $location === null ? null : trim((string) preg_replace('/\s+/u', ' ', $location));
        if ($location === null || $location === '') {
            return null;
        }
        if (mb_strlen($location) > 255) {
            throw new CourseRuleViolation('El lugar no debe superar 255 caracteres.');
        }
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $location) === 1 && preg_match('#^https?://#i', $location) !== 1) {
            throw new CourseRuleViolation('El enlace debe empezar con http:// o https://.');
        }

        return $location;
    }
}
