<?php

namespace App\Business\Cursos\DTO;

/** (+) Bloque semanal del horario de una tutoría: día (1 = lunes … 7 = domingo) y horas HH:MM. */
final readonly class CourseScheduleSlot
{
    public const DAYS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];

    public function __construct(
        public int $day,
        public string $startTime,
        public string $endTime,
    ) {
    }

    public function overlaps(self $other): bool
    {
        return $this->day === $other->day
            && $this->startTime < $other->endTime
            && $other->startTime < $this->endTime;
    }

    public function dayName(): string
    {
        return self::DAYS[$this->day] ?? '—';
    }

    /** Ej. "Lunes 18:00–20:00". */
    public function label(): string
    {
        return $this->dayName().' '.$this->startTime.'–'.$this->endTime;
    }
}
