<?php

namespace App\Business\Calificaciones\DTO;

/** CU16/CU18: una calificación con su reseña. */
final readonly class Review
{
    /** @param array<string, mixed>|null $answers respuestas de la encuesta (CU17) */
    public function __construct(
        public string $id,
        public string $courseId,
        public string $courseTitle,
        public int $score,
        public ?string $comment,
        public string $date,
        public string $studentName,
        public ?array $answers = null,
        /** (+) CU32: el tutor silenció el comentario (no se muestra en público). */
        public bool $hidden = false,
        /** (+) CU32: estado del reporte (PENDIENTE, ELIMINADO, DESESTIMADO) o null. */
        public ?string $reportStatus = null,
    ) {
    }

    /** (+) CU32: el administrador retiró el comentario; el tutor ya no puede volver a mostrarlo. */
    public function removedByAdmin(): bool
    {
        return $this->reportStatus === 'ELIMINADO';
    }
}
