<?php

namespace App\Business\Horarios\Contracts;

use App\Business\Horarios\Exceptions\InvalidAcademicSchedule;

/**
 * (+) CU29: lee la boleta de inscripción (PDF del sistema de inscripción web
 * de la UAGRM) y devuelve sus periodos tal como aparecen en la tabla.
 * No guarda el archivo ni los datos personales que contiene.
 */
interface EnrollmentSlipReader
{
    /**
     * @return list<array{day: int, startTime: string, endTime: string, subject: string}>
     *   day: 1 = lunes … 6 = sábado; un elemento por celda ocupada de la tabla
     *
     * @throws InvalidAcademicSchedule si el archivo no es una boleta legible
     */
    public function read(string $path): array;
}
