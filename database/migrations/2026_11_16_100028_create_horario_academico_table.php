<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (+) CU29 Horario académico: bloques semanales fijos (clases, trabajo,
 * laboratorio…) del estudiante o tutor, cargados a mano o importados de la
 * boleta de inscripción. Se usan para recomendar tutorías en horas libres.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('horario_academico', function (Blueprint $table): void {
            $table->integer('id_horario')->autoIncrement()->generatedAs()->always()->primary();
            $table->integer('id_usuario');
            $table->smallInteger('dia_semana');
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->string('tipo', 15)->default('CLASE');
            $table->string('descripcion', 100)->nullable();
            $table->string('origen', 10)->default('MANUAL');
            $table->timestamp('creado_en')->useCurrent();
            $table->foreign('id_usuario')->references('id_usuario')->on('usuario')->cascadeOnDelete();
            $table->index(['id_usuario', 'dia_semana']);
        });

        DB::statement("ALTER TABLE horario_academico ADD CONSTRAINT horario_academico_dia_check CHECK (dia_semana BETWEEN 1 AND 6)");
        DB::statement('ALTER TABLE horario_academico ADD CONSTRAINT horario_academico_horas_check CHECK (hora_fin > hora_inicio)');
        DB::statement("ALTER TABLE horario_academico ADD CONSTRAINT horario_academico_tipo_check CHECK (tipo IN ('CLASE', 'TRABAJO', 'LABORATORIO', 'OTRO'))");
        DB::statement("ALTER TABLE horario_academico ADD CONSTRAINT horario_academico_origen_check CHECK (origen IN ('MANUAL', 'BOLETA'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('horario_academico');
    }
};
