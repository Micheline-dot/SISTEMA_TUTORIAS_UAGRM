<?php

namespace App\Business\CatalogoAcademico\Contracts;

use App\Business\CatalogoAcademico\DTO\Career;
use App\Business\CatalogoAcademico\DTO\Faculty;

interface AcademicCatalogRepository
{
    /** @return list<Faculty> ordenadas por nombre, con cantidad de carreras y usuarios */
    public function faculties(bool $onlyActive = false): array;

    public function findFaculty(string $id): ?Faculty;

    public function facultyNameTaken(string $name, ?string $exceptId = null): bool;

    public function createFaculty(string $name, ?string $acronym): string;

    /** Renombra la facultad y actualiza usuario.facultad de quienes la tenían. */
    public function updateFaculty(string $id, string $oldName, string $name, ?string $acronym): void;

    public function setFacultyActive(string $id, bool $active): void;

    public function deleteFaculty(string $id): void;

    /** @return list<Career> de la facultad, ordenadas por nombre, con cantidad de usuarios */
    public function careers(string $facultyId, bool $onlyActive = false): array;

    public function findCareer(string $id): ?Career;

    public function careerNameTaken(string $facultyId, string $name, ?string $exceptId = null): bool;

    public function createCareer(string $facultyId, string $name, ?string $code): string;

    public function updateCareer(string $id, string $name, ?string $code): void;

    public function setCareerActive(string $id, bool $active): void;

    public function deleteCareer(string $id): void;
}
