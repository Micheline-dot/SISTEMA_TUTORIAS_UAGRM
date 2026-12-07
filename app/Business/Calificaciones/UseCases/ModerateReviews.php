<?php

namespace App\Business\Calificaciones\UseCases;

use App\Business\Calificaciones\Contracts\ReviewModerationRepository;
use App\Business\Calificaciones\DTO\ReviewReport;
use App\Business\Calificaciones\Exceptions\RatingRuleViolation;
use App\Business\Notificaciones\UseCases\EnviarNotificacion;
use App\Business\Shared\Contracts\TransactionManager;

/**
 * (+) CU32 Moderar comentarios de reseñas.
 *
 * Tutor (solo sobre reseñas de SUS tutorías):
 *  - silenciar / volver a mostrar un comentario: la puntuación sigue contando
 *    en el promedio, pero el texto no aparece en el perfil ni en el detalle.
 *  - reportar un comentario ofensivo: queda silenciado y se avisa a los
 *    administradores. Un comentario se reporta una sola vez.
 *
 * Administrador:
 *  - ELIMINADO: retira el comentario (queda oculto para siempre; el tutor no
 *    puede volver a mostrarlo) y avisa al estudiante.
 *  - DESESTIMADO: no infringe las normas; el tutor decide si lo vuelve a mostrar.
 */
final class ModerateReviews
{
    public const REASON_MIN = 5;

    public const REASON_MAX = 300;

    public function __construct(
        private readonly ReviewModerationRepository $moderation,
        private readonly EnviarNotificacion $notificar,
        private readonly TransactionManager $transactions,
    ) {
    }

    public function hide(string $tutorId, string $reviewId): void
    {
        $this->ownedReview($tutorId, $reviewId);
        $this->moderation->setHidden($reviewId, true);
    }

    public function show(string $tutorId, string $reviewId): void
    {
        $review = $this->ownedReview($tutorId, $reviewId);

        if ($review['reportStatus'] === 'ELIMINADO') {
            throw new RatingRuleViolation('El administrador retiró este comentario: ya no se puede volver a mostrar.');
        }
        if ($review['reportStatus'] === 'PENDIENTE') {
            throw new RatingRuleViolation('El comentario está reportado: espera la revisión del administrador.');
        }

        $this->moderation->setHidden($reviewId, false);
    }

    public function report(string $tutorId, string $reviewId, string $reason): void
    {
        $review = $this->ownedReview($tutorId, $reviewId);

        if (! $review['hasComment']) {
            throw new RatingRuleViolation('Esta reseña no tiene comentario que reportar.');
        }
        if ($review['reportStatus'] !== null) {
            throw new RatingRuleViolation('Este comentario ya fue reportado.');
        }

        $reason = trim((string) preg_replace('/\s+/u', ' ', $reason));
        if (mb_strlen($reason) < self::REASON_MIN || mb_strlen($reason) > self::REASON_MAX) {
            throw new RatingRuleViolation('Explica el motivo del reporte en '.self::REASON_MIN.' a '.self::REASON_MAX.' caracteres.');
        }

        $this->transactions->run(function () use ($reviewId, $tutorId, $reason): void {
            $this->moderation->setHidden($reviewId, true);
            $this->moderation->createReport($reviewId, $tutorId, $reason);
        });

        $this->notificar->aUsuarios(
            $this->moderation->administratorIds(),
            'Comentario reportado',
            mb_substr("Un tutor reportó un comentario de la tutoría \"{$review['courseTitle']}\". Motivo: {$reason}", 0, 500),
            '/administracion/comentarios-reportados',
        );
    }

    /** @return list<ReviewReport> */
    public function reports(?string $status = null): array
    {
        return $this->moderation->reports($status);
    }

    /** @param string $decision ELIMINADO | DESESTIMADO */
    public function resolve(string $adminId, string $reportId, string $decision): void
    {
        if (! in_array($decision, ['ELIMINADO', 'DESESTIMADO'], true)) {
            throw new RatingRuleViolation('Decisión no válida.');
        }

        $report = (ctype_digit($reportId) ? $this->moderation->findReport($reportId) : null)
            ?? throw new RatingRuleViolation('El reporte no existe.');

        if (! $report->isPending()) {
            throw new RatingRuleViolation('Este reporte ya fue revisado.');
        }

        $this->moderation->resolveReport($reportId, $decision, $adminId);

        if ($decision === 'ELIMINADO') {
            $this->notificar->aUsuario(
                $report->studentId,
                'Tu comentario fue retirado',
                mb_substr("Tu comentario en la tutoría \"{$report->courseTitle}\" fue retirado por no cumplir las normas de convivencia. Tu calificación se mantiene.", 0, 500),
            );
        }
    }

    /** @return array{tutorId: string, studentId: string, courseTitle: string, hasComment: bool, hidden: bool, reportStatus: ?string} */
    private function ownedReview(string $tutorId, string $reviewId): array
    {
        $review = ctype_digit($reviewId) ? $this->moderation->findReview($reviewId) : null;

        if ($review === null || $review['tutorId'] !== $tutorId) {
            throw new RatingRuleViolation('La reseña no existe o no pertenece a tus tutorías.');
        }

        return $review;
    }
}
