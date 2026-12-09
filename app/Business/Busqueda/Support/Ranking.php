<?php

namespace App\Business\Busqueda\Support;

/** (+) Cálculos de la búsqueda híbrida. */
final class Ranking
{
    /** Constante de la fusión RRF (valor estándar de Cormack et al., 2009). */
    public const RRF_K = 60;

    /**
     * Similitud coseno entre dos vectores (1 = mismo significado, 0 = sin relación).
     *
     * @param  list<float>  $a
     * @param  list<float>  $b
     */
    public static function cosine(array $a, array $b): float
    {
        $n = min(count($a), count($b));
        $dot = $na = $nb = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $dot += $a[$i] * $b[$i];
            $na += $a[$i] * $a[$i];
            $nb += $b[$i] * $b[$i];
        }

        return $na > 0 && $nb > 0 ? $dot / (sqrt($na) * sqrt($nb)) : 0.0;
    }

    /**
     * Reciprocal Rank Fusion: une varios rankings sin tener que comparar sus puntajes.
     *   puntaje(d) = Σ 1 / (k + posición de d en cada ranking)
     *
     * @param  list<list<string>>  $rankings  cada uno ordenado del mejor al peor
     * @return array<string, float>  id => puntaje, de mayor a menor
     */
    public static function rrf(array $rankings, int $k = self::RRF_K): array
    {
        $scores = [];
        foreach ($rankings as $ranking) {
            foreach (array_values($ranking) as $pos => $id) {
                $scores[$id] = ($scores[$id] ?? 0.0) + 1 / ($k + $pos + 1);
            }
        }
        arsort($scores);

        return $scores;
    }
}
