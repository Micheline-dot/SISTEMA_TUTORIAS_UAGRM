<?php

namespace App\Business\Inicio\UseCases;

use App\Business\Calendario\UseCases\GetCalendar;
use App\Business\Certificados\UseCases\ManageCertificates;
use App\Business\Cursos\Contracts\TutorRatingRepository;
use App\Business\Inicio\Contracts\DashboardRepository;
use App\Business\Usuarios\Contracts\RoleAssignmentRepository;

/**
 * (+) CU27 Panel de inicio por rol: resumen de lo que cada usuario tiene pendiente
 * (estudiante: próximas sesiones, confirmar, calificar, certificados; tutor: tutorías,
 * inscritos, asistencia por registrar, valoración; administrador: indicadores del sistema).
 */
final class GetDashboard
{
    public function __construct(
        private readonly DashboardRepository $stats,
        private readonly RoleAssignmentRepository $roles,
        private readonly GetCalendar $calendar,
        private readonly ManageCertificates $certificates,
        private readonly TutorRatingRepository $ratings,
    ) {
    }

    /**
     * @return array{
     *   estudiante: ?array{vigentes: int, porConfirmar: int, porCalificar: int, certificados: int},
     *   tutor: ?array{publicadas: int, borradores: int, inscritos: int, porVerificar: int, valoracion: ?float, calificaciones: int},
     *   admin: ?array{solicitudesPendientes: int, usuariosActivos: int, tutoriasPublicadas: int, inscripcionesMes: int},
     *   proximas: list<\App\Business\Calendario\DTO\Session>
     * }
     */
    public function execute(string $userId): array
    {
        $isStudent = $this->roles->hasRole($userId, 'ESTUDIANTE');
        $isTutor = $this->roles->hasRole($userId, 'TUTOR');
        $isAdmin = $this->roles->hasRole($userId, 'ADMINISTRADOR');

        $tutor = null;
        if ($isTutor) {
            $rating = $this->ratings->summaryForTutor($userId);
            $tutor = $this->stats->tutorStats($userId) + ['valoracion' => $rating['average'], 'calificaciones' => $rating['count']];
        }

        return [
            'estudiante' => $isStudent
                ? $this->stats->studentStats($userId) + ['certificados' => count($this->certificates->eligibleCourseIds($userId))]
                : null,
            'tutor' => $tutor,
            'admin' => $isAdmin ? $this->stats->adminStats(date('Y-m-01')) : null,
            'proximas' => $isStudent || $isTutor ? $this->calendar->upcoming($userId, 5, 14) : [],
        ];
    }
}
