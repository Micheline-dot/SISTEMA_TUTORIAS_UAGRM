<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * (+) CU25 Certificado de participación: uno por inscripción con participación
 * confirmada en una tutoría finalizada. El código permite verificarlo públicamente.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificado', function (Blueprint $table): void {
            $table->integer('id_certificado')->autoIncrement()->generatedAs()->always()->primary();
            $table->string('codigo', 20)->unique();
            $table->timestamp('fecha_emision')->useCurrent();
            $table->integer('id_inscripcion');
            $table->integer('id_curso');
            $table->unique(['id_inscripcion', 'id_curso'], 'certificado_inscripcion_unique');
            $table->foreign(['id_inscripcion', 'id_curso'], 'certificado_curso_inscripcion_foreign')
                ->references(['id_inscripcion', 'id_curso'])->on('curso_inscripcion')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificado');
    }
};
