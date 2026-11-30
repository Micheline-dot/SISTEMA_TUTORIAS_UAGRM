<?php

namespace App\Business\Calendario\DTO;

/** (+) CU26: una sesión de tutoría (tema del temario con fecha). */
final readonly class Session
{
    public function __construct(
        public string $courseId,
        public string $courseTitle,
        public string $topicId,
        public string $topicName,
        public string $date,
        public ?string $startTime,
        public ?string $endTime,
        public ?string $location,
        /** ESTUDIANTE (asiste) | TUTOR (la dicta) */
        public string $role,
        public bool $completed = false,
        public ?string $counterpart = null,
    ) {
    }

    public function locationIsLink(): bool
    {
        return $this->location !== null && preg_match('#^https?://#i', $this->location) === 1;
    }

    public function sortKey(): string
    {
        return $this->date.' '.($this->startTime ?? '99:99').' '.$this->courseTitle;
    }
}
