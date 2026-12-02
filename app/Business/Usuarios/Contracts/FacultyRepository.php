<?php

namespace App\Business\Usuarios\Contracts;

use App\Business\Usuarios\DTO\CareerOption;
use App\Business\Usuarios\DTO\FacultyOption;

/** Opciones de facultad y carrera que el usuario puede elegir en su perfil (solo activas). */
interface FacultyRepository
{
    public function exists(string $facultyId): bool;

    /** @return list<FacultyOption> */
    public function listAll(): array;

    /**
     * (+) CU31: carreras activas de la facultad.
     *
     * @return list<CareerOption>
     */
    public function careers(string $facultyId): array;

    /** (+) CU31: la carrera existe, está activa y pertenece a la facultad. */
    public function careerBelongsTo(string $careerId, string $facultyId): bool;
}
