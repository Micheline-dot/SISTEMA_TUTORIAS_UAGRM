<?php

namespace App\Business\Horarios\DTO;

/**
 * (+) CU30: qué tan bien encaja una tutoría en el horario académico del usuario.
 * Solo cuenta las sesiones futuras que tienen hora de inicio y fin.
 */
final readonly class CourseFit
{
    public function __construct(
        public string $courseId,
        public int $totalSessions,
        public int $freeSessions,
        /** @var list<array{date: string, startTime: string, endTime: string, topic: string, block: string}> */
        public array $conflicts = [],
        public ?string $nextSessionDate = null,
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
