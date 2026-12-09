<?php

namespace App\DataAccess\PostgreSQL\Courses;

use Illuminate\Support\Facades\DB;

/**
 * (+) Utilidades de la búsqueda por texto en PostgreSQL (migración 100033).
 *
 *  - Texto completo: to_tsvector/to_tsquery con la configuración es_unaccent
 *    (raíces en español, sin tildes) y pesos por campo A > B > C.
 *  - Trigramas (pg_trgm): word_similarity() tolera errores de escritura.
 */
final class TextSearch
{
    /** Similitud mínima (0–1) para aceptar una palabra mal escrita. */
    public const UMBRAL_ERRATA = 0.5;

    /** Similitud mínima para proponer "¿Quisiste decir…?". */
    public const UMBRAL_SUGERENCIA = 0.3;

    private const MAX_PALABRAS = 8;

    private static ?bool $available = null;

    /** ¿Están unaccent, pg_trgm, f_unaccent y es_unaccent? Si no, se usa la búsqueda literal. */
    public static function available(): bool
    {
        return self::$available ??= (bool) DB::selectOne(
            "SELECT to_regproc('f_unaccent') IS NOT NULL
                AND to_regproc('word_similarity') IS NOT NULL
                AND EXISTS (SELECT 1 FROM pg_ts_config WHERE cfgname = 'es_unaccent') AS ok"
        )->ok;
    }

    /**
     * Consulta de texto completo: cada palabra como prefijo, unidas con OR
     * ("calc progra" → "calc:* | progra:*"). Solo letras y números, así el texto
     * del usuario nunca se interpreta como sintaxis de tsquery.
     */
    public static function tsQuery(string $text): ?string
    {
        preg_match_all('/[\p{L}\p{N}]+/u', mb_strtolower($text), $m);
        $words = array_values(array_unique(array_filter($m[0], static fn (string $w): bool => mb_strlen($w) >= 2)));

        return $words === []
            ? null
            : implode(' | ', array_map(static fn (string $w): string => $w.':*', array_slice($words, 0, self::MAX_PALABRAS)));
    }

    /** Texto normalizado en SQL: minúsculas y sin tildes. */
    public static function norm(string $sqlExpression): string
    {
        return "f_unaccent(lower(coalesce({$sqlExpression}, '')))";
    }

    /** Escapa % y _ para usar el texto dentro de LIKE. */
    public static function likeEscape(string $text): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $text);
    }
}
