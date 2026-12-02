<?php

namespace App\Business\CatalogoAcademico\DTO;

/** Carrera: siempre pertenece a una facultad (CU31). */
final readonly class Career
{
    public function __construct(
        public string $id,
        public string $facultyId,
        public string $name,
        public ?string $code,
        public bool $active,
        public int $userCount = 0,
    ) {
    }

    public function canBeDeleted(): bool
    {
        return $this->userCount === 0;
    }
}
