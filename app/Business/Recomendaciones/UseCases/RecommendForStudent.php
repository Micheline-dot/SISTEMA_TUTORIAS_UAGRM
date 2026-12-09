<?php

namespace App\Business\Recomendaciones\UseCases;

use App\Business\Cursos\Contracts\CourseRepository;
use App\Business\Cursos\DTO\CourseCatalogFilters;
use App\Business\Cursos\DTO\PublishedCourseSummary;
use App\Business\Horarios\DTO\CourseFit;
use App\Business\Horarios\UseCases\RecommendCourses;
use App\Business\Recomendaciones\Contracts\RecommendationSignals;
use App\Business\Recomendaciones\DTO\Recommendation;
use App\Business\Recomendaciones\DTO\RecommendationSource;

/**
 * (+) CU35 Recibir recomendaciones personalizadas.
 *
 * Recomendador híbrido por cambio de estrategia (switching): se llena la lista
 * con la primera estrategia que tenga datos y se completa con las siguientes.
 *
 *   1. Colaborativo ítem-ítem  "quienes tomaron X también tomaron Y"  (necesita historial)
 *   2. Popular en su carrera   (arranque en frío: sin historial, pero con carrera)
 *   3. Popular en su facultad
 *   4. Popular en la UAGRM
 *   5. Compatibles con su horario académico (CU30)
 *   6. Tutorías nuevas (arranque en frío de la tutoría: aún sin inscritos)
 *
 * Restricciones (para todas): publicada, vigente, con cupos, sin inscripción del
 * estudiante, que no la dicte él mismo y que no choque con su horario académico.
 */
final class RecommendForStudent
{
    public function __construct(
        private readonly RecommendationSignals $signals,
        private readonly CourseRepository $courses,
        private readonly RecommendCourses $schedule,
    ) {
    }

    /** @return list<Recommendation> */
    public function execute(string $userId, int $limit = 6, ?string $today = null): array
    {
        $today ??= date('Y-m-d');
        $catalog = self::vigentes($this->courses->searchPublished(new CourseCatalogFilters(onlyAvailable: true, sort: 'RECIENTES')), $today);
        $excluded = array_flip($this->signals->excludedFor($userId));
        $fits = $this->schedule->fits($userId, $today);
        $pool = $limit * 3;

        /** @var array<string, Recommendation> $picked */
        $picked = [];
        $add = function (string $id, RecommendationSource $source, string $reason, float $score = 0.0) use (&$picked, $catalog, $excluded, $fits, $limit): void {
            if (count($picked) >= $limit || isset($picked[$id]) || ! isset($catalog[$id]) || isset($excluded[$id])) {
                return;
            }
            $fit = $fits[$id] ?? null;
            if ($fit instanceof CourseFit && ! $fit->fitsCompletely()) {
                return; // choca con sus clases
            }
            $picked[$id] = new Recommendation($catalog[$id], $source, $reason, round($score, 3), $fit);
        };

        foreach ($this->signals->collaborativeFor($userId, $pool) as $r) {
            $add($r['courseId'], RecommendationSource::COLABORATIVO, "Quienes tomaron «{$r['becauseOf']}» también se inscribieron", $r['score']);
        }

        $profile = $this->signals->profileOf($userId);
        if ($profile['careerId'] !== null) {
            foreach ($this->signals->popular($pool, $profile['careerId']) as $r) {
                $add($r['courseId'], RecommendationSource::CARRERA, "Popular en {$profile['careerName']}", $r['enrollments']);
            }
        }
        if ($profile['faculty'] !== null) {
            foreach ($this->signals->popular($pool, null, $profile['faculty']) as $r) {
                $add($r['courseId'], RecommendationSource::FACULTAD, 'Popular en tu facultad', $r['enrollments']);
            }
        }
        foreach ($this->signals->popular($pool) as $r) {
            $add($r['courseId'], RecommendationSource::POPULAR, 'Popular entre los estudiantes', $r['enrollments']);
        }

        foreach ($fits as $id => $fit) {
            if ($fit->fitsCompletely() && ! $fit->weekly) {
                $add((string) $id, RecommendationSource::HORARIO, 'Encaja en tu horario');
            }
        }

        foreach (array_keys($catalog) as $id) {
            $add((string) $id, RecommendationSource::NUEVA, 'Tutoría nueva');
        }

        return array_values($picked);
    }

    /**
     * @param  list<PublishedCourseSummary>  $courses
     * @return array<string, PublishedCourseSummary> por id, sin las ya finalizadas
     */
    public static function vigentes(array $courses, string $today): array
    {
        $result = [];
        foreach ($courses as $c) {
            if ($c->endDate === null || $c->endDate >= $today) {
                $result[$c->id] = $c;
            }
        }

        return $result;
    }
}
