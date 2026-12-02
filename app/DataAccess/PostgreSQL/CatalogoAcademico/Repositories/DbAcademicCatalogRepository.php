<?php

namespace App\DataAccess\PostgreSQL\CatalogoAcademico\Repositories;

use App\Business\CatalogoAcademico\Contracts\AcademicCatalogRepository;
use App\Business\CatalogoAcademico\DTO\Career;
use App\Business\CatalogoAcademico\DTO\Faculty;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** (+) CU31: tablas facultad y carrera. */
final class DbAcademicCatalogRepository implements AcademicCatalogRepository
{
    public function faculties(bool $onlyActive = false): array
    {
        return $this->facultyQuery()
            ->when($onlyActive, fn (Builder $q) => $q->where('f.activo', true))
            ->orderBy('f.nombre')
            ->get()
            ->map(fn (object $r): Faculty => $this->toFaculty($r))
            ->all();
    }

    public function findFaculty(string $id): ?Faculty
    {
        $row = $this->facultyQuery()->where('f.id_facultad', (int) $id)->first();

        return $row === null ? null : $this->toFaculty($row);
    }

    public function facultyNameTaken(string $name, ?string $exceptId = null): bool
    {
        return DB::table('facultad')
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($name)])
            ->when($exceptId !== null, fn (Builder $q) => $q->where('id_facultad', '<>', (int) $exceptId))
            ->exists();
    }

    public function createFaculty(string $name, ?string $acronym): string
    {
        return (string) DB::table('facultad')->insertGetId(['nombre' => $name, 'sigla' => $acronym], 'id_facultad');
    }

    public function updateFaculty(string $id, string $oldName, string $name, ?string $acronym): void
    {
        DB::table('facultad')->where('id_facultad', (int) $id)->update(['nombre' => $name, 'sigla' => $acronym]);

        if ($oldName !== $name) {
            DB::table('usuario')->where('facultad', $oldName)->update(['facultad' => $name]);
        }
    }

    public function setFacultyActive(string $id, bool $active): void
    {
        DB::table('facultad')->where('id_facultad', (int) $id)->update(['activo' => $active]);
    }

    public function deleteFaculty(string $id): void
    {
        DB::table('facultad')->where('id_facultad', (int) $id)->delete();
    }

    public function careers(string $facultyId, bool $onlyActive = false): array
    {
        return $this->careerQuery()
            ->where('c.id_facultad', (int) $facultyId)
            ->when($onlyActive, fn (Builder $q) => $q->where('c.activo', true))
            ->orderBy('c.nombre')
            ->get()
            ->map(fn (object $r): Career => $this->toCareer($r))
            ->all();
    }

    public function findCareer(string $id): ?Career
    {
        $row = $this->careerQuery()->where('c.id_carrera', (int) $id)->first();

        return $row === null ? null : $this->toCareer($row);
    }

    public function careerNameTaken(string $facultyId, string $name, ?string $exceptId = null): bool
    {
        return DB::table('carrera')
            ->where('id_facultad', (int) $facultyId)
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($name)])
            ->when($exceptId !== null, fn (Builder $q) => $q->where('id_carrera', '<>', (int) $exceptId))
            ->exists();
    }

    public function createCareer(string $facultyId, string $name, ?string $code): string
    {
        return (string) DB::table('carrera')->insertGetId([
            'id_facultad' => (int) $facultyId,
            'nombre' => $name,
            'codigo' => $code,
        ], 'id_carrera');
    }

    public function updateCareer(string $id, string $name, ?string $code): void
    {
        DB::table('carrera')->where('id_carrera', (int) $id)->update(['nombre' => $name, 'codigo' => $code]);
    }

    public function setCareerActive(string $id, bool $active): void
    {
        DB::table('carrera')->where('id_carrera', (int) $id)->update(['activo' => $active]);
    }

    public function deleteCareer(string $id): void
    {
        DB::table('carrera')->where('id_carrera', (int) $id)->delete();
    }

    private function facultyQuery(): Builder
    {
        return DB::table('facultad as f')->select(
            'f.id_facultad', 'f.nombre', 'f.sigla', 'f.activo',
            DB::raw('(SELECT COUNT(*) FROM carrera c WHERE c.id_facultad = f.id_facultad) AS carreras'),
            DB::raw('(SELECT COUNT(*) FROM usuario u WHERE u.facultad = f.nombre) AS usuarios'),
        );
    }

    private function careerQuery(): Builder
    {
        return DB::table('carrera as c')->select(
            'c.id_carrera', 'c.id_facultad', 'c.nombre', 'c.codigo', 'c.activo',
            DB::raw('(SELECT COUNT(*) FROM usuario u WHERE u.id_carrera = c.id_carrera) AS usuarios'),
        );
    }

    private function toFaculty(object $r): Faculty
    {
        return new Faculty(
            (string) $r->id_facultad, $r->nombre, $r->sigla, (bool) $r->activo,
            (int) $r->carreras, (int) $r->usuarios,
        );
    }

    private function toCareer(object $r): Career
    {
        return new Career(
            (string) $r->id_carrera, (string) $r->id_facultad, $r->nombre, $r->codigo, (bool) $r->activo,
            (int) $r->usuarios,
        );
    }
}
