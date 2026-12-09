<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * (+) Búsqueda semántica (CU11, etapa 2): vector de significado de cada tutoría.
 *
 * Lo calcula un modelo de embeddings local (Ollama en el mismo servidor) con el comando
 * `php artisan tutorias:indexar`. Es un dato derivado: se puede borrar y regenerar.
 *
 * - huella:  SHA-256 del modelo + texto indexado; si no cambió, no se vuelve a calcular.
 * - vector:  arreglo JSON de floats (no requiere la extensión pgvector; con cientos de
 *            tutorías la similitud coseno se calcula en PHP sin problema).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curso_embedding', function (Blueprint $table): void {
            $table->integer('id_curso')->primary();
            $table->string('modelo', 100);
            $table->char('huella', 64);
            $table->smallInteger('dimension');
            $table->jsonb('vector');
            $table->timestamp('actualizado_en')->useCurrent();

            $table->foreign('id_curso')->references('id_curso')->on('curso')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curso_embedding');
    }
};
