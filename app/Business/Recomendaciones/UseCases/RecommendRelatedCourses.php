<?php

namespace App\Business\Recomendaciones\UseCases;

use App\Business\Busqueda\UseCases\FindSemanticMatches;
use App\Business\Cursos\Contracts\CourseRepository;
use App\Business\Cursos\DTO\CourseCatalogFilters;
use App\Business\Recomendaciones\Contracts\RecommendationSignals;
use App\Business\Recomendaciones\DTO\Recommendation;
use App\Business\Recomendaciones\DTO\RecommendationSource;

/**
 * (+) CU34 Ver tutorías relacionadas (en el detalle de una tutoría).
 *
 *   1. Filtrado colaborativo ítem-ítem: "quienes tomaron esta tutoría también tomaron…"
 *   2. (+) Por significado: tutorías de tema parecido según sus embeddings (Ollama).
 *   3. Si no hay suficientes datos: basado en contenido (misma categoría, título parecido).
 *
 * Excluye la tutoría actual, las finalizadas, las que el usuario ya tomó y las que dicta.
 */
final class RecommendRelatedCourses
{
    public function __construct(
        private readonly RecommendationSignals $signals,
        private readonly CourseRepository $courses,
        private readonly FindSemanticMatches $semantic,
    ) {
    }

    /** @return list<Recommendation> */
    public function execute(string $courseId, string $userId, int $limit = 4, ?string $today = null): array
    {
        $catalog = RecommendForStudent::vigentes(
            $this->courses->searchPublished(new CourseCatalogFilters(sort: 'RECIENTES')),
            $today ?? date('Y-m-d'),
        );
        $excluded = array_flip($this->signals->excludedFor($userId));
        $excluded[$courseId] = true;
        $pool = $limit * 3;

        $picked = [];
        $add = function (string $id, RecommendationSource $source, string $reason, float $score) use (&$picked, $catalog, $excluded, $limit): void {
            if (count($picked) < $limit && ! isset($picked[$id]) && isset($catalog[$id]) && ! isset($excluded[$id])) {
                $picked[$id] = new Recommendation($catalog[$id], $source, $reason, round($score, 3));
            }
        };

        foreach ($this->signals->coEnrolled($courseId, $pool) as $r) {
            $add($r['courseId'], RecommendationSource::COLABORATIVO,
                $r['shared'] === 1 ? '1 estudiante de esta tutoría también la tomó' : "{$r['shared']} estudiantes de esta tutoría también la tomaron",
                $r['score']);
        }
        foreach ($this->semantic->similarTo($courseId, $pool) as $id => $sim) {
            $add((string) $id, RecommendationSource::CONTENIDO, 'Tema parecido', $sim);
        }
        foreach ($this->signals->similarContent($courseId, $pool) as $r) {
            $add($r['courseId'], RecommendationSource::CONTENIDO, $r['sameCategory'] ? 'De la misma categoría' : 'Tema parecido', $r['score']);
        }

        return array_values($picked);
    }
}
