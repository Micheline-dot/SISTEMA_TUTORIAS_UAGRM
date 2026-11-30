<?php

namespace App\Business\Cursos\DTO;

/** CU08: tema del temario de un curso con sus recursos. */
final readonly class SyllabusTopic
{
    /** @param list<SyllabusResource> $resources */
    public function __construct(
        public string $id,
        public string $name,
        public ?string $date,
        public string $status,
        public array $resources = [],
        /** (+) CU26 horario de la sesión (HH:MM) y lugar (aula o enlace). */
        public ?string $startTime = null,
        public ?string $endTime = null,
        public ?string $location = null,
    ) {
    }

    public function hasSchedule(): bool
    {
        return $this->startTime !== null || $this->location !== null;
    }

    public function locationIsLink(): bool
    {
        return $this->location !== null && preg_match('#^https?://#i', $this->location) === 1;
    }

    public function isCompleted(): bool
    {
        return $this->status === 'COMPLETADO';
    }
}
