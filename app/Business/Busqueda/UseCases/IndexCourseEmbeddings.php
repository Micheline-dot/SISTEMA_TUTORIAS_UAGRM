<?php

namespace App\Business\Busqueda\UseCases;

use App\Business\Busqueda\Contracts\CourseEmbeddingRepository;
use App\Business\Busqueda\Contracts\TextEmbedder;

/**
 * (+) Calcula el vector de significado de cada tutoría publicada.
 * Solo recalcula las que cambiaron (huella = SHA-256 del modelo + texto indexado).
 * Se ejecuta con `php artisan tutorias:indexar` (programado cada 10 minutos).
 */
final class IndexCourseEmbeddings
{
    /** Textos por petición a Ollama. */
    public const LOTE = 16;

    public function __construct(
        private readonly TextEmbedder $embedder,
        private readonly CourseEmbeddingRepository $embeddings,
    ) {
    }

    /** @return array{enabled: bool, indexed: int, unchanged: int, failed: int, pruned: int} */
    public function execute(bool $force = false): array
    {
        $report = ['enabled' => $this->embedder->enabled(), 'indexed' => 0, 'unchanged' => 0, 'failed' => 0, 'pruned' => 0];
        if (! $report['enabled']) {
            return $report;
        }

        $model = $this->embedder->model();
        $report['pruned'] = $this->embeddings->pruneOtherModels($model);
        $saved = $force ? [] : $this->embeddings->fingerprints($model);

        $pending = [];
        foreach ($this->embeddings->documents() as $doc) {
            $fingerprint = hash('sha256', $model."\n".$doc['text']);
            if (($saved[$doc['courseId']] ?? null) === $fingerprint) {
                $report['unchanged']++;
            } else {
                $pending[] = $doc + ['fingerprint' => $fingerprint];
            }
        }

        foreach (array_chunk($pending, self::LOTE) as $i => $batch) {
            $vectors = $this->embedder->embed(array_column($batch, 'text'));
            if ($vectors === null || count($vectors) !== count($batch)) {
                // Ollama no responde: se reintenta en la próxima ejecución.
                $report['failed'] = count($pending) - $i * self::LOTE;
                break;
            }
            foreach ($batch as $j => $doc) {
                $this->embeddings->save($doc['courseId'], $model, $doc['fingerprint'], $vectors[$j]);
                $report['indexed']++;
            }
        }

        return $report;
    }
}
