<?php

namespace App\Business\Horarios\DTO;

/**
 * (+) CU30: qué tan bien encaja una tutoría en el horario académico del usuario.
 * Cuenta las sesiones futuras con hora de inicio y fin. Si a la tutoría ya no le
 * quedan sesiones futuras pero tiene horario semanal, se evalúan sus bloques
 * semanales ($weekly = true; totalSessions = número de bloques).
 */
final readonly class CourseFit
{
    public function __construct(
        public string $courseId,
        public int $totalSessions,
        public int $freeSessions,
        /** @var list<array{date: ?string, day: ?int, startTime: string, endTime: string, topic: string, block: string}> */
        public array $conflicts = [],
        public ?string $nextSessionDate = null,
        public bool $weekly = false,
    ) {
    }

    public function fitsCompletely(): bool
    {
        return $this->totalSessions > 0 && $this->freeSessions === $this->totalSessions;
    }

    public function percent(): int
    {
        return $this->totalSessions === 0 ? 0 : (int) round($this->freeSessions * 100 / $this->totalSessions);
    }
}
