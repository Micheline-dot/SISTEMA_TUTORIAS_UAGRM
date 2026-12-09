<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * (+) Búsqueda por texto mejorada (CU11) y tutorías similares por contenido (CU34).
 *
 * - unaccent: "calculo" encuentra "Cálculo".
 * - pg_trgm:  tolera errores de escritura ("calclo" → "Cálculo") y sugiere "¿Quisiste decir…?".
 * - f_unaccent(text): envoltorio IMMUTABLE de unaccent (unaccent no lo es) para usarlo en índices.
 * - es_unaccent: configuración de búsqueda de texto completo en español que además quita
 *   tildes, para que "derivadas", "derivada" y "Derivación" compartan la raíz.
 *
 * Ambas extensiones vienen con PostgreSQL y son "trusted" (PG 13+): las puede crear el
 * dueño de la base sin superusuario. Si el servidor no las tiene, la migración no falla:
 * el buscador sigue usando la búsqueda literal (ILIKE) de antes.
 */
return new class extends Migration
{
    public function up(): void
    {
        try {
            // Punto de guardado: si falla, no aborta la transacción de la migración.
            DB::transaction(function (): void {
                DB::statement('CREATE EXTENSION IF NOT EXISTS unaccent');
                DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
            });
        } catch (QueryException $e) {
            Log::warning('Búsqueda avanzada desactivada: no se pudieron crear unaccent/pg_trgm. '.$e->getMessage());

            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION f_unaccent(text) RETURNS text
                LANGUAGE sql IMMUTABLE PARALLEL SAFE STRICT
                AS $func$ SELECT unaccent('unaccent'::regdictionary, $1) $func$;

            DO $do$
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_ts_config WHERE cfgname = 'es_unaccent') THEN
                    CREATE TEXT SEARCH CONFIGURATION es_unaccent (COPY = spanish);
                    ALTER TEXT SEARCH CONFIGURATION es_unaccent
                        ALTER MAPPING FOR hword, hword_part, word WITH unaccent, spanish_stem;
                END IF;
            END
            $do$;
            SQL);
    }

    public function down(): void
    {
        // Las extensiones se dejan instaladas: no guardan datos y otras bases podrían usarlas.
        DB::unprepared('DROP TEXT SEARCH CONFIGURATION IF EXISTS es_unaccent; DROP FUNCTION IF EXISTS f_unaccent(text);');
    }
};
