<?php

namespace App\DataAccess\Ollama;

use App\Business\Busqueda\Contracts\TextEmbedder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * (+) Embeddings con un modelo local servido por Ollama (POST /api/embed).
 * Nada sale del servidor: Ollama escucha solo en 127.0.0.1.
 *
 * Respaldo: si Ollama falla, devuelve null y deja de intentarlo durante
 * PAUSA_TRAS_FALLO segundos, para que el buscador no se vuelva lento.
 * Los vectores de lo que escriben los usuarios se guardan en caché un día.
 */
final class OllamaEmbedder implements TextEmbedder
{
    private const PAUSA_TRAS_FALLO = 60;

    private const CLAVE_FALLO = 'ollama:fuera-de-servicio';

    public function model(): string
    {
        return (string) config('services.ollama.model', 'bge-m3');
    }

    public function enabled(): bool
    {
        return (bool) config('services.ollama.enabled', false);
    }

    public function minSimilarity(): float
    {
        return (float) config('services.ollama.min_similarity', 0.55);
    }

    public function embed(array $texts, bool $forQuery = false): ?array
    {
        if ($texts === [] || ! $this->enabled() || Cache::has(self::CLAVE_FALLO)) {
            return null;
        }

        if ($forQuery && count($texts) === 1) {
            $key = 'ollama:q:'.sha1($this->model()."\n".mb_strtolower(trim($texts[0])));
            $cached = Cache::get($key);
            if (is_array($cached)) {
                return [$cached];
            }
            $vectors = $this->request($texts, (float) config('services.ollama.query_timeout', 4));
            if ($vectors !== null) {
                Cache::put($key, $vectors[0], now()->addDay());
            }

            return $vectors;
        }

        return $this->request($texts, (float) config('services.ollama.index_timeout', 120));
    }

    /**
     * @param  list<string>  $texts
     * @return list<list<float>>|null
     */
    private function request(array $texts, float $timeout): ?array
    {
        try {
            $response = Http::baseUrl(rtrim((string) config('services.ollama.url'), '/'))
                ->connectTimeout(2)
                ->timeout($timeout)
                ->acceptJson()
                ->post('/api/embed', [
                    'model' => $this->model(),
                    'input' => array_values($texts),
                    'keep_alive' => (string) config('services.ollama.keep_alive', '30m'),
                ]);

            $vectors = $response->successful() ? $response->json('embeddings') : null;
            if (! is_array($vectors) || count($vectors) !== count($texts)) {
                throw new \RuntimeException('Respuesta inesperada de Ollama (HTTP '.$response->status().').');
            }

            return array_map(static fn (array $v): array => array_map('floatval', $v), $vectors);
        } catch (Throwable $e) {
            Cache::put(self::CLAVE_FALLO, true, self::PAUSA_TRAS_FALLO);
            Log::warning('Búsqueda semántica no disponible; se usa solo la búsqueda por texto. '.$e->getMessage());

            return null;
        }
    }
}
