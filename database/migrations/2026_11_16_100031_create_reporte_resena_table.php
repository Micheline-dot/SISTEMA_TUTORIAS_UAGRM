<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (+) CU32 Moderar comentarios de reseñas.
 *
 * - calificacion_resena.comentario_oculto: el tutor silencia el comentario;
 *   la puntuación sigue contando, pero el texto no se muestra en público.
 * - reporte_resena: el tutor reporta un comentario ofensivo; el administrador
 *   lo revisa y lo retira (ELIMINADO) o lo desestima (DESESTIMADO).
 *   El texto nunca se borra de la base: queda como evidencia.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calificacion_resena', function (Blueprint $table): void {
            $table->boolean('comentario_oculto')->default(false);
        });

        Schema::create('reporte_resena', function (Blueprint $table): void {
            $table->integer('id_reporte')->autoIncrement()->generatedAs()->always()->primary();
            $table->integer('id_calificacion');
            $table->integer('id_tutor');
            $table->string('motivo', 300);
            $table->string('estado', 15)->default('PENDIENTE');
            $table->timestamp('creado_en')->useCurrent();
            $table->integer('revisado_por')->nullable();
            $table->timestamp('revisado_en')->nullable();
            $table->foreign('id_calificacion')->references('id_calificacion')->on('calificacion_resena')->cascadeOnDelete();
            $table->foreign('id_tutor')->references('id_usuario')->on('usuario');
            $table->foreign('revisado_por')->references('id_usuario')->on('usuario');
            $table->unique('id_calificacion', 'reporte_resena_calificacion_unique');
            $table->index('estado');
        });

        DB::statement("ALTER TABLE reporte_resena ADD CONSTRAINT reporte_resena_estado_check CHECK (estado IN ('PENDIENTE', 'ELIMINADO', 'DESESTIMADO'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('reporte_resena');
        Schema::table('calificacion_resena', function (Blueprint $table): void {
            $table->dropColumn('comentario_oculto');
        });
    }
};
