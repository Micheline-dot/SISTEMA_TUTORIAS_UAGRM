<?php

namespace App\Business\Inicio\Contracts;

interface DashboardRepository
{
    /** @return array{vigentes: int, porConfirmar: int, porCalificar: int} */
    public function studentStats(string $studentId): array;

    /** @return array{publicadas: int, borradores: int, inscritos: int, porVerificar: int} */
    public function tutorStats(string $tutorId): array;

    /** @return array{solicitudesPendientes: int, usuariosActivos: int, tutoriasPublicadas: int, inscripcionesMes: int} */
    public function adminStats(string $monthStart): array;
}
