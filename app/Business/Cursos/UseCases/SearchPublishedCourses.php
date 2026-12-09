<?php

namespace App\Business\Cursos\UseCases;

use App\Business\Busqueda\Support\Ranking;
use App\Business\Busqueda\UseCases\FindSemanticMatches;
use App\Business\Cursos\Contracts\CourseRepository;
use App\Business\Cursos\DTO\CatalogSearchResult;
use App\Business\Cursos\DTO\CourseCatalogFilters;
use App\Business\Cursos\DTO\PublishedCourseSummary;

/**
 * CU11 Realizar búsqueda · CU12 Filtrar resultados.
 *
 * (+) Búsqueda híbrida:
 *   1. Por texto (EloquentCourseRepository): sin tildes, por raíces en español,
 *      tolerante a errores de escritura y ordenada por relevancia.
 *   2. Por significado (FindSemanticMatches, modelo local en Ollama): encuentra
 *      tutorías del mismo tema aunque no compartan palabras.
 *   Ambas listas se unen con Reciprocal Rank Fusion. Los filtros (CU12) se aplican
 *   igual a las dos. Si Ollama no está disponible, queda solo la búsqueda por texto.
 */
final class SearchPublishedCourses
{
    public function __construct(
        private readonly CourseRepository $courses,
        private readonly FindSemanticMatches $semantic,
    ) {
    }

    /** @return list<PublishedCourseSummary> */
    public function execute(CourseCatalogFilters $filters): array
    {
        return $this->search($filters)->courses;
    }

    public function search(CourseCatalogFilters $filters): CatalogSearchResult
    {
        $lexical = $this->courses->searchPublished($filters);
        $term = trim((string) $filters->search);
        if ($term === '') {
            return new CatalogSearchResult($lexical);
        }

        $semantic = array_map('strval', array_keys($this->semantic->forQuery($term)));
        $lexicalIds = array_map(static fn (PublishedCourseSummary $c): string => $c->id, $lexical);
        $extraIds = array_values(array_diff($semantic, $lexicalIds));
        if ($extraIds === []) {
            return new CatalogSearchResult($this->fuse($lexical, $lexicalIds, $semantic, $filters->sort));
        }

        // Las tutorías halladas solo por significado también deben cumplir los filtros.
        $extra = $this->courses->searchPublished(new CourseCatalogFilters(
            modality: $filters->modality, isFree: $filters->isFree, categoryId: $filters->categoryId,
            minRating: $filters->minRating, onlyAvailable: $filters->onlyAvailable, sort: $filters->sort,
            tutorId: $filters->tutorId, courseIds: $filters->courseIds === null ? $extraIds : array_values(array_intersect($extraIds, $filters->courseIds)),
        ));

        return new CatalogSearchResult(
            $this->fuse([...$lexical, ...$extra], $lexicalIds, $semantic, $filters->sort),
            array_fill_keys(array_map(static fn (PublishedCourseSummary $c): string => $c->id, $extra), true),
        );
    }

    /**
     * @param  list<PublishedCourseSummary>  $courses
     * @param  list<string>  $lexicalIds  orden de la búsqueda por texto
     * @param  list<string>  $semanticIds  orden por similitud de significado
     * @return list<PublishedCourseSummary>
     */
    private function fuse(array $courses, array $lexicalIds, array $semanticIds, string $sort): array
    {
        $byId = [];
        foreach ($courses as $c) {
            $byId[$c->id] = $c;
        }

        if ($sort === 'RELEVANCIA') {
            $order = array_map('strval', array_keys(Ranking::rrf([$lexicalIds, $semanticIds])));

            return array_values(array_filter(array_map(static fn (string $id) => $byId[$id] ?? null, $order)));
        }

        // Otros órdenes (próximas, valoración, recientes): se respeta el criterio elegido.
        $list = array_values($byId);
        usort($list, static fn (PublishedCourseSummary $a, PublishedCourseSummary $b): int => match ($sort) {
            'PROXIMOS' => [$a->startDate === null, $a->startDate, -(int) $a->id] <=> [$b->startDate === null, $b->startDate, -(int) $b->id],
            'VALORACION' => [$b->tutorRating ?? -1, (int) $b->id] <=> [$a->tutorRating ?? -1, (int) $a->id],
            default => (int) $b->id <=> (int) $a->id,
        });

        return $list;
    }

    /**
     * (+) "¿Quisiste decir…?" cuando la búsqueda no devuelve resultados.
     * No sugiere el mismo texto que ya se buscó.
     */
    public function suggestion(string $search): ?string
    {
        $suggestion = $this->courses->suggestSearchTerm(mb_substr(trim($search), 0, 100));

        return $suggestion !== null && mb_strtolower($suggestion) !== mb_strtolower(trim($search)) ? $suggestion : null;
    }
}
