<?php

namespace App\DataAccess\PostgreSQL\Inicio\Repositories;

use App\Business\Inicio\Contracts\DashboardRepository;
use Illuminate\Support\Facades\DB;

final class DbDashboardRepository implements DashboardRepository
{
    public function studentStats(string $studentId): array
    {
        $row = DB::table('curso_inscripcion as ci')
            ->join('inscripcion as i', 'i.id_inscripcion', '=', 'ci.id_inscripcion')
            ->leftJoin('calificacion_resena as cr', function ($j): void {
                $j->on('cr.id_inscripcion', '=', 'ci.id_inscripcion')->on('cr.id_curso', '=', 'ci.id_curso');
            })
            ->where('i.id_usuario', (int) $studentId)
            ->where('i.estado', true)
            ->selectRaw(
                "COUNT(*) FILTER (WHERE ci.estado IN ('activa','asistio','confirmada')) AS vigentes,
                 COUNT(*) FILTER (WHERE ci.estado = 'asistio') AS por_confirmar,
                 COUNT(*) FILTER (WHERE ci.estado = 'confirmada' AND cr.id_calificacion IS NULL) AS por_calificar"
            )
            ->first();

        return [
            'vigentes' => (int) $row->vigentes,
            'porConfirmar' => (int) $row->por_confirmar,
            'porCalificar' => (int) $row->por_calificar,
        ];
    }

    public function tutorStats(string $tutorId): array
    {
        $courses = DB::table('curso')->where('id_tutor', (int) $tutorId)
            ->selectRaw("COUNT(*) FILTER (WHERE estado = 'PUBLICADO') AS publicadas, COUNT(*) FILTER (WHERE estado = 'BORRADOR') AS borradores")
            ->first();

        $enrolled = DB::table('curso_inscripcion as ci')
            ->join('inscripcion as i', 'i.id_inscripcion', '=', 'ci.id_inscripcion')
            ->join('curso as c', 'c.id_curso', '=', 'ci.id_curso')
            ->where('c.id_tutor', (int) $tutorId)
            ->where('c.estado', 'PUBLICADO')
            ->where('i.estado', true)
            ->selectRaw(
                "COUNT(*) FILTER (WHERE ci.estado IN ('activa','asistio','confirmada')) AS inscritos,
                 COUNT(*) FILTER (WHERE ci.estado = 'activa' AND c.fecha_inicio <= CURRENT_DATE) AS por_verificar"
            )
            ->first();

        return [
            'publicadas' => (int) $courses->publicadas,
            'borradores' => (int) $courses->borradores,
            'inscritos' => (int) $enrolled->inscritos,
            'porVerificar' => (int) $enrolled->por_verificar,
        ];
    }

    public function adminStats(string $monthStart): array
    {
        return [
            'solicitudesPendientes' => DB::table('solicitud_habilitacion')->where('estado', 'pendiente')->count(),
            'usuariosActivos' => DB::table('usuario')->where('activo', true)->count(),
            'tutoriasPublicadas' => DB::table('curso')->where('estado', 'PUBLICADO')->count(),
            'inscripcionesMes' => DB::table('inscripcion')->whereDate('fecha', '>=', $monthStart)->count(),
        ];
    }
}
