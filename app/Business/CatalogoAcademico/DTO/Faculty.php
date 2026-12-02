<?php

namespace App\Business\CatalogoAcademico\DTO;

/** Facultad del catálogo administrable (CU31). */
final readonly class Faculty
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $acronym,
        public bool $active,
        public int $careerCount = 0,
        public int $userCount = 0,
    ) {
    }

    /** Solo se elimina si no tiene carreras ni usuarios; si no, se desactiva. */
    public function canBeDeleted(): bool
    {
        return $this->careerCount === 0 && $this->userCount === 0;
    }
}
