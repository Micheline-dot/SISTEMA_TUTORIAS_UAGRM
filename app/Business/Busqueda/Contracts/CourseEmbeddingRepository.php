<?php

namespace App\Business\Busqueda\Contracts;

/** (+) Vectores de significado de las tutorías (tabla curso_embedding). */
interface CourseEmbeddingRepository
{
    /**
     * Texto a indexar de cada tutoría publicada: título, categoría, descripción y temas.
     *
     * @return list<array{courseId: string, text: string}>
     */
    public function documents(): array;

    /** @return array<string, string> courseId => huella guardada para ese modelo */
    public function fingerprints(string $model): array;

    /** @param  list<float>  $vector */
    public function save(string $courseId, string $model, string $fingerprint, array $vector): void;

    /** Quita vectores de otro modelo (si se cambió OLLAMA_EMBED_MODEL). */
    public function pruneOtherModels(string $model): int;

    /**
     * Vectores de las tutorías publicadas calculados con ese modelo.
     *
     * @return array<string, list<float>> courseId => vector
     */
    public function publishedVectors(string $model): array;
}
