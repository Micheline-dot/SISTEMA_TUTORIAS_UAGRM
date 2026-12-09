<?php

namespace App\Business\Recomendaciones\DTO;

use App\Business\Cursos\DTO\PublishedCourseSummary;
use App\Business\Horarios\DTO\CourseFit;

/** (+) Tutoría recomendada con el motivo que se muestra al estudiante. */
final readonly class Recommendation
{
    public function __construct(
        public PublishedCourseSummary $course,
        public RecommendationSource $source,
        public string $reason,
        public float $score = 0.0,
        /** Compatibilidad con su horario académico (CU30), si la tutoría tiene horario. */
        public ?CourseFit $fit = null,
    ) {
    }
}
