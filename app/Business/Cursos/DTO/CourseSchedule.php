<?php

namespace App\Business\Cursos\DTO;

/** (+) Horario de la tutoría: bloques semanales + lugar común a todas las sesiones. */
final readonly class CourseSchedule
{
    /** @param list<CourseScheduleSlot> $slots ordenados por día y hora */
    public function __construct(
        public array $slots,
        public ?string $location,
    ) {
    }

    public function isDefined(): bool
    {
        return $this->slots !== [];
    }

    public function locationIsLink(): bool
    {
        return $this->location !== null && preg_match('#^https?://#i', $this->location) === 1;
    }

    /** Ej. "Lunes 18:00–20:00 · Miércoles 18:00–20:00". */
    public function summary(): string
    {
        return implode(' · ', array_map(static fn (CourseScheduleSlot $s): string => $s->label(), $this->slots));
    }
}
