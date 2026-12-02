<?php

namespace App\Business\CatalogoAcademico\UseCases;

use App\Business\CatalogoAcademico\Contracts\AcademicCatalogRepository;
use App\Business\CatalogoAcademico\DTO\Career;
use App\Business\CatalogoAcademico\DTO\Faculty;
use App\Business\CatalogoAcademico\Exceptions\AcademicCatalogRuleViolation;
use App\Business\Shared\Contracts\TransactionManager;

/**
 * (+) CU31 Gestionar facultades y carreras (administrador).
 *
 * Reglas:
 *  - Primero existe la facultad; una carrera solo se registra dentro de una
 *    facultad activa.
 *  - Nombres únicos (facultad en todo el catálogo; carrera dentro de su facultad).
 *  - Una facultad con carreras o usuarios no se elimina: se desactiva.
 *    Una carrera con usuarios tampoco: se desactiva.
 *  - Lo desactivado deja de ofrecerse en "Mi perfil", pero los usuarios que
 *    ya lo tenían lo conservan.
 */
final class ManageAcademicCatalog
{
    public function __construct(
        private readonly AcademicCatalogRepository $catalog,
        private readonly TransactionManager $transactions,
    ) {
    }

    /** @return list<Faculty> */
    public function faculties(): array
    {
        return $this->catalog->faculties();
    }

    public function faculty(string $id): Faculty
    {
        return $this->facultyOrFail($id);
    }

    public function createFaculty(string $name, ?string $acronym): string
    {
        $name = $this->cleanName($name, 'facultad');
        $acronym = $this->cleanCode($acronym, 'La sigla', 15);

        if ($this->catalog->facultyNameTaken($name)) {
            throw new AcademicCatalogRuleViolation("Ya existe la facultad \"{$name}\".");
        }

        return $this->catalog->createFaculty($name, $acronym);
    }

    public function updateFaculty(string $id, string $name, ?string $acronym): void
    {
        $faculty = $this->facultyOrFail($id);
        $name = $this->cleanName($name, 'facultad');
        $acronym = $this->cleanCode($acronym, 'La sigla', 15);

        if ($this->catalog->facultyNameTaken($name, $id)) {
            throw new AcademicCatalogRuleViolation("Ya existe la facultad \"{$name}\".");
        }

        $this->transactions->run(fn () => $this->catalog->updateFaculty($id, $faculty->name, $name, $acronym));
    }

    public function toggleFaculty(string $id): bool
    {
        $faculty = $this->facultyOrFail($id);
        $this->catalog->setFacultyActive($id, ! $faculty->active);

        return ! $faculty->active;
    }

    public function deleteFaculty(string $id): void
    {
        $faculty = $this->facultyOrFail($id);

        if ($faculty->careerCount > 0) {
            throw new AcademicCatalogRuleViolation(
                "No se puede eliminar \"{$faculty->name}\": tiene {$faculty->careerCount} carrera(s). Elimínalas primero o desactiva la facultad."
            );
        }

        if ($faculty->userCount > 0) {
            throw new AcademicCatalogRuleViolation(
                "No se puede eliminar \"{$faculty->name}\": la tienen {$faculty->userCount} usuario(s). Puedes desactivarla."
            );
        }

        $this->catalog->deleteFaculty($id);
    }

    /** @return list<Career> */
    public function careers(string $facultyId): array
    {
        $this->facultyOrFail($facultyId);

        return $this->catalog->careers($facultyId);
    }

    public function createCareer(string $facultyId, string $name, ?string $code): string
    {
        $faculty = $this->facultyOrFail($facultyId);

        if (! $faculty->active) {
            throw new AcademicCatalogRuleViolation('La facultad está desactivada: actívala antes de registrar carreras.');
        }

        $name = $this->cleanName($name, 'carrera');
        $code = $this->cleanCode($code, 'El código', 20);

        if ($this->catalog->careerNameTaken($facultyId, $name)) {
            throw new AcademicCatalogRuleViolation("La carrera \"{$name}\" ya existe en esta facultad.");
        }

        return $this->catalog->createCareer($facultyId, $name, $code);
    }

    public function updateCareer(string $id, string $name, ?string $code): void
    {
        $career = $this->careerOrFail($id);
        $name = $this->cleanName($name, 'carrera');
        $code = $this->cleanCode($code, 'El código', 20);

        if ($this->catalog->careerNameTaken($career->facultyId, $name, $id)) {
            throw new AcademicCatalogRuleViolation("La carrera \"{$name}\" ya existe en esta facultad.");
        }

        $this->catalog->updateCareer($id, $name, $code);
    }

    public function toggleCareer(string $id): bool
    {
        $career = $this->careerOrFail($id);
        $this->catalog->setCareerActive($id, ! $career->active);

        return ! $career->active;
    }

    public function deleteCareer(string $id): void
    {
        $career = $this->careerOrFail($id);

        if (! $career->canBeDeleted()) {
            throw new AcademicCatalogRuleViolation(
                "No se puede eliminar \"{$career->name}\": la tienen {$career->userCount} usuario(s). Puedes desactivarla."
            );
        }

        $this->catalog->deleteCareer($id);
    }

    private function facultyOrFail(string $id): Faculty
    {
        return (ctype_digit($id) ? $this->catalog->findFaculty($id) : null)
            ?? throw new AcademicCatalogRuleViolation('La facultad no existe.');
    }

    private function careerOrFail(string $id): Career
    {
        return (ctype_digit($id) ? $this->catalog->findCareer($id) : null)
            ?? throw new AcademicCatalogRuleViolation('La carrera no existe.');
    }

    private function cleanName(string $name, string $label): string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));

        if (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
            throw new AcademicCatalogRuleViolation("El nombre de la {$label} debe tener entre 3 y 150 caracteres.");
        }

        return mb_strtoupper(mb_substr($name, 0, 1)).mb_substr($name, 1);
    }

    private function cleanCode(?string $value, string $label, int $max): ?string
    {
        $value = $value === null ? '' : mb_strtoupper(trim($value));

        if ($value === '') {
            return null;
        }

        if (preg_match('/^[A-Z0-9ÁÉÍÓÚÑ.\- ]{1,'.$max.'}$/u', $value) !== 1) {
            throw new AcademicCatalogRuleViolation("{$label} solo admite letras, números, puntos o guiones (máximo {$max}).");
        }

        return $value;
    }
}
