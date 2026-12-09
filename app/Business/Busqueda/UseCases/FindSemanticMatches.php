<?php

namespace App\Business\Busqueda\UseCases;

use App\Business\Busqueda\Contracts\CourseEmbeddingRepository;
use App\Business\Busqueda\Contracts\TextEmbedder;
use App\Business\Busqueda\Support\Ranking;

/**
 * (+) Búsqueda semántica: tutorías publicadas cuyo significado se parece al texto
 * buscado (o a otra tutoría), aunque no compartan palabras.
 *   "aprender a programar" → "Introducción a Python"
 *
 * Devuelve [] si la búsqueda semántica está desactivada, si aún no hay tutorías
 * indexadas o si Ollama no responde; quien la usa sigue con la búsqueda por texto.
 */
final class FindSemanticMatches
{
    public const MAX_RESULTADOS = 30;

    public function __construct(
        private readonly TextEmbedder $embedder,
        private readonly CourseEmbeddingRepository $embeddings,
    ) {
    }

    /** @return array<string, float> courseId => similitud coseno, de mayor a menor */
    public function forQuery(string $text, int $limit = self::MAX_RESULTADOS): array
    {
        $text = trim(mb_substr($text, 0, 200));
        if ($text === '' || ! $this->embedder->enabled()) {
            return [];
        }

        $vectors = $this->embeddings->publishedVectors($this->embedder->model());
        if ($vectors === []) {
            return [];
        }

        $query = $this->embedder->embed([$text], forQuery: true)[0] ?? null;

        return $query === null ? [] : $this->rank($query, $vectors, $limit);
    }

    /** @return array<string, float> tutorías de tema parecido a esta, de mayor a menor */
    public function similarTo(string $courseId, int $limit = 10): array
    {
        if (! $this->embedder->enabled()) {
            return [];
        }

        $vectors = $this->embeddings->publishedVectors($this->embedder->model());
        $own = $vectors[$courseId] ?? null;
        unset($vectors[$courseId]);

        return $own === null ? [] : $this->rank($own, $vectors, $limit);
    }

    /**
     * @param  list<float>  $query
     * @param  array<string, list<float>>  $vectors
     * @return array<string, float>
     */
    private function rank(array $query, array $vectors, int $limit): array
    {
        $min = $this->embedder->minSimilarity();
        $scores = [];
        foreach ($vectors as $courseId => $vector) {
            $sim = Ranking::cosine($query, $vector);
            if ($sim >= $min) {
                $scores[(string) $courseId] = $sim;
            }
        }
        arsort($scores);

        return array_slice($scores, 0, $limit, true);
    }
}
