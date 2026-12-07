<?php

namespace App\DataAccess\PostgreSQL\Calificaciones\Repositories;

use App\Business\Calificaciones\Contracts\ReviewModerationRepository;
use App\Business\Calificaciones\DTO\ReviewReport;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class DbReviewModerationRepository implements ReviewModerationRepository
{
    public function findReview(string $reviewId): ?array
    {
        $r = DB::table('calificacion_resena as cr')
            ->join('curso as c', 'c.id_curso', '=', 'cr.id_curso')
            ->join('inscripcion as i', 'i.id_inscripcion', '=', 'cr.id_inscripcion')
            ->leftJoin('reporte_resena as rr', 'rr.id_calificacion', '=', 'cr.id_calificacion')
            ->where('cr.id_calificacion', (int) $reviewId)
            ->first(['c.id_tutor', 'i.id_usuario', 'c.titulo', 'cr.comentario', 'cr.comentario_oculto', 'rr.estado']);

        return $r === null ? null : [
            'tutorId' => (string) $r->id_tutor,
            'studentId' => (string) $r->id_usuario,
            'courseTitle' => (string) ($r->titulo ?? 'Tutoría'),
            'hasComment' => trim((string) $r->comentario) !== '',
            'hidden' => (bool) $r->comentario_oculto,
            'reportStatus' => $r->estado,
        ];
    }

    public function setHidden(string $reviewId, bool $hidden): void
    {
        DB::table('calificacion_resena')->where('id_calificacion', (int) $reviewId)->update(['comentario_oculto' => $hidden]);
    }

    public function createReport(string $reviewId, string $tutorId, string $reason): string
    {
        return (string) DB::table('reporte_resena')->insertGetId([
            'id_calificacion' => (int) $reviewId,
            'id_tutor' => (int) $tutorId,
            'motivo' => $reason,
        ], 'id_reporte');
    }

    public function reports(?string $status = null): array
    {
        return $this->query()
            ->when($status !== null, fn (Builder $q) => $q->where('rr.estado', $status))
            ->orderByRaw("rr.estado = 'PENDIENTE' DESC")
            ->orderByDesc('rr.creado_en')
            ->get()
            ->map(fn (object $r): ReviewReport => $this->toReport($r))
            ->all();
    }

    public function findReport(string $reportId): ?ReviewReport
    {
        $r = $this->query()->where('rr.id_reporte', (int) $reportId)->first();

        return $r === null ? null : $this->toReport($r);
    }

    public function resolveReport(string $reportId, string $status, string $adminId): void
    {
        DB::table('reporte_resena')->where('id_reporte', (int) $reportId)->update([
            'estado' => $status,
            'revisado_por' => (int) $adminId,
            'revisado_en' => now(),
        ]);
    }

    public function administratorIds(): array
    {
        return DB::table('administrador as a')
            ->join('usuario as u', 'u.id_usuario', '=', 'a.id_administrador')
            ->where('u.activo', true)
            ->pluck('a.id_administrador')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    private function query(): Builder
    {
        return DB::table('reporte_resena as rr')
            ->join('calificacion_resena as cr', 'cr.id_calificacion', '=', 'rr.id_calificacion')
            ->join('curso as c', 'c.id_curso', '=', 'cr.id_curso')
            ->join('inscripcion as i', 'i.id_inscripcion', '=', 'cr.id_inscripcion')
            ->join('usuario as e', 'e.id_usuario', '=', 'i.id_usuario')
            ->join('usuario as t', 't.id_usuario', '=', 'rr.id_tutor')
            ->select([
                'rr.id_reporte', 'rr.id_calificacion', 'rr.estado', 'rr.motivo', 'rr.creado_en',
                't.nombres as t_nombres', 't.apellidos as t_apellidos',
                'e.nombres as e_nombres', 'e.apellidos as e_apellidos', 'i.id_usuario as id_estudiante',
                'c.titulo', 'cr.puntuacion', 'cr.comentario',
            ]);
    }

    private function toReport(object $r): ReviewReport
    {
        return new ReviewReport(
            (string) $r->id_reporte,
            (string) $r->id_calificacion,
            $r->estado,
            $r->motivo,
            date('d/m/Y H:i', strtotime((string) $r->creado_en)),
            trim($r->t_nombres.' '.$r->t_apellidos),
            trim($r->e_nombres.' '.$r->e_apellidos),
            (string) $r->id_estudiante,
            (string) ($r->titulo ?? 'Tutoría'),
            (int) $r->puntuacion,
            $r->comentario,
        );
    }
}
