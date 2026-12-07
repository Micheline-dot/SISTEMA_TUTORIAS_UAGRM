<?php

namespace App\Business\Calificaciones\DTO;

/** (+) CU32: reporte de un comentario ofensivo hecho por el tutor. */
final readonly class ReviewReport
{
    public function __construct(
        public string $id,
        public string $reviewId,
        public string $status,
        public string $reason,
        public string $createdAt,
        public string $tutorName,
        public string $studentName,
        public string $studentId,
        public string $courseTitle,
        public int $score,
        public ?string $comment,
    ) {
    }

    public function isPending(): bool
    {
        return $this->status === 'PENDIENTE';
    }
}
