<?php

namespace App\Business\Inscripciones\Contracts;

interface StudentEligibility
{
    public function isEnabledStudent(string $studentId): bool;

    /**
     * (+) Datos del perfil que faltan para inscribirse: 'facultad' si no la registró;
     * 'carrera' si su facultad tiene carreras activas y no eligió ninguna.
     *
     * @return list<string>
     */
    public function missingProfileData(string $studentId): array;
}
