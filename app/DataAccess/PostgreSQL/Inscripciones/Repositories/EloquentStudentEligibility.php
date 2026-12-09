<?php

namespace App\DataAccess\PostgreSQL\Inscripciones\Repositories;

use App\Business\Inscripciones\Contracts\StudentEligibility;
use App\DataAccess\PostgreSQL\Users\Models\User;
use App\DataAccess\PostgreSQL\Users\Repositories\PostgreSqlIntegerId;
use Illuminate\Support\Facades\DB;

final class EloquentStudentEligibility implements StudentEligibility
{
    public function isEnabledStudent(string $studentId): bool
    {
        return User::query()
            ->where('id_usuario', PostgreSqlIntegerId::toInteger($studentId))
            ->where('activo', true)
            ->whereHas('estudiante')
            ->exists();
    }

    public function missingProfileData(string $studentId): array
    {
        $user = DB::table('usuario')
            ->where('id_usuario', PostgreSqlIntegerId::toInteger($studentId))
            ->first(['facultad', 'id_carrera']);

        if ($user === null || $user->facultad === null || trim((string) $user->facultad) === '') {
            return ['facultad', 'carrera'];
        }

        $facultyHasCareers = DB::table('carrera as c')
            ->join('facultad as f', 'f.id_facultad', '=', 'c.id_facultad')
            ->where('f.nombre', $user->facultad)
            ->where('c.activo', true)
            ->exists();

        return $user->id_carrera === null && $facultyHasCareers ? ['carrera'] : [];
    }
}
