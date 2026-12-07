<?php

namespace App\Business\Calificaciones\Contracts;

use App\Business\Calificaciones\DTO\ReviewReport;

/** (+) CU32: calificacion_resena.comentario_oculto y tabla reporte_resena. */
interface ReviewModerationRepository
{
    /** @return array{tutorId: string, studentId: string, courseTitle: string, hasComment: bool, hidden: bool, reportStatus: ?string}|null */
    public function findReview(string $reviewId): ?array;

    public function setHidden(string $reviewId, bool $hidden): void;

    public function createReport(string $reviewId, string $tutorId, string $reason): string;

    /** @return list<ReviewReport> pendientes primero, luego los más recientes */
    public function reports(?string $status = null): array;

    public function findReport(string $reportId): ?ReviewReport;

    public function resolveReport(string $reportId, string $status, string $adminId): void;

    /** @return list<string> administradores activos */
    public function administratorIds(): array;
}
