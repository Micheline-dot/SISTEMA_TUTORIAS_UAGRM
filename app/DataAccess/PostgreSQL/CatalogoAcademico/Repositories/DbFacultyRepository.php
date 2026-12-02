<?php

namespace App\DataAccess\PostgreSQL\CatalogoAcademico\Repositories;

use App\Business\Usuarios\Contracts\FacultyRepository;
use App\Business\Usuarios\DTO\CareerOption;
use App\Business\Usuarios\DTO\FacultyOption;
use Illuminate\Support\Facades\DB;

/**
 * Opciones para "Mi perfil" desde las tablas facultad/carrera (CU31).
 * usuario.facultad guarda el NOMBRE de la facultad, por eso el id de la
 * opción es el nombre.
 */
final class DbFacultyRepository implements FacultyRepository
{
    public function exists(string $facultyId): bool
    {
        return DB::table('facultad')->where('nombre', $facultyId)->where('activo', true)->exists();
    }

    public function listAll(): array
    {
        return DB::table('facultad')->where('activo', true)->orderBy('nombre')->pluck('nombre')
            ->map(static fn (string $name): FacultyOption => new FacultyOption($name, $name))
            ->all();
    }

    public function careers(string $facultyId): array
    {
        return DB::table('carrera as c')
            ->join('facultad as f', 'f.id_facultad', '=', 'c.id_facultad')
            ->where('f.nombre', $facultyId)
            ->where('c.activo', true)
            ->orderBy('c.nombre')
            ->get(['c.id_carrera', 'c.nombre'])
            ->map(static fn (object $r): CareerOption => new CareerOption((string) $r->id_carrera, $r->nombre))
            ->all();
    }

    public function careerBelongsTo(string $careerId, string $facultyId): bool
    {
        return ctype_digit($careerId) && DB::table('carrera as c')
            ->join('facultad as f', 'f.id_facultad', '=', 'c.id_facultad')
            ->where('c.id_carrera', (int) $careerId)
            ->where('f.nombre', $facultyId)
            ->where('c.activo', true)
            ->exists();
    }
}
