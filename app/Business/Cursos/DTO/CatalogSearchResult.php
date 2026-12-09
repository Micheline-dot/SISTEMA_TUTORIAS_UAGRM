<?php

namespace App\Business\Cursos\DTO;

/** (+) Resultado de la búsqueda híbrida del catálogo. */
final readonly class CatalogSearchResult
{
    /**
     * @param  list<PublishedCourseSummary>  $courses
     * @param  array<string, true>  $bySemantics  tutorías que aparecen solo por significado (sin coincidir las palabras)
     */
    public function __construct(
        public array $courses,
        public array $bySemantics = [],
    ) {
    }
}
