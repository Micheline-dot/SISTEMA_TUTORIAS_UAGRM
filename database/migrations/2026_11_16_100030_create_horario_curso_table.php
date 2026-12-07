<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (+) Horario de la tutoría a nivel de CURSO (reemplaza el horario por tema).
 *
 * - horario_curso: días de la semana y horas en que se dicta la tutoría.
 * - curso.lugar: aula o enlace (Meet/Zoom) de todas las sesiones.
 * - sesion_curso (vista): cada fecha entre fecha_inicio y fecha_finalizacion
 *   cuyo día coincide con un bloque de horario_curso = una sesión.
 * - recordatorio_sesion: sesiones (curso + fecha) ya recordadas (CU26).
 *
 * Migra los horarios que tenían los temas. Las columnas antiguas de temario
 * (hora_inicio, hora_fin, lugar, recordatorio_enviado) se conservan sin uso
 * para no perder datos; el sistema ya no las lee ni las escribe.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('horario_curso', function (Blueprint $table): void {
            $table->integer('id_horario_curso')->autoIncrement()->generatedAs()->always()->primary();
            $table->integer('id_curso');
            $table->smallInteger('dia_semana');
            $table->time('hora_inicio');
            $table->time('hora_fin');
            $table->foreign('id_curso')->references('id_curso')->on('curso')->cascadeOnDelete();
            $table->unique(['id_curso', 'dia_semana', 'hora_inicio'], 'horario_curso_unique');
        });

        DB::statement('ALTER TABLE horario_curso ADD CONSTRAINT horario_curso_dia_check CHECK (dia_semana BETWEEN 1 AND 7)');
        DB::statement('ALTER TABLE horario_curso ADD CONSTRAINT horario_curso_horas_check CHECK (hora_fin > hora_inicio)');

        Schema::table('curso', function (Blueprint $table): void {
            $table->string('lugar', 255)->nullable();
        });

        Schema::create('recordatorio_sesion', function (Blueprint $table): void {
            $table->integer('id_curso');
            $table->date('fecha');
            $table->timestamp('enviado_en')->useCurrent();
            $table->primary(['id_curso', 'fecha']);
            $table->foreign('id_curso')->references('id_curso')->on('curso')->cascadeOnDelete();
        });

        DB::statement(<<<'SQL'
            CREATE VIEW sesion_curso AS
            SELECT h.id_curso, d::date AS fecha, h.dia_semana, h.hora_inicio, h.hora_fin
            FROM horario_curso h
            JOIN curso c ON c.id_curso = h.id_curso
            CROSS JOIN LATERAL generate_series(c.fecha_inicio, c.fecha_finalizacion, interval '1 day') AS d
            WHERE c.fecha_inicio IS NOT NULL
              AND c.fecha_finalizacion IS NOT NULL
              AND EXTRACT(ISODOW FROM d) = h.dia_semana
            SQL);

        // Migrar horarios de los temas: día de la semana de su fecha + horas.
        DB::statement(<<<'SQL'
            INSERT INTO horario_curso (id_curso, dia_semana, hora_inicio, hora_fin)
            SELECT DISTINCT t.id_curso, EXTRACT(ISODOW FROM t.fecha)::smallint, t.hora_inicio, t.hora_fin
            FROM temario t
            WHERE t.fecha IS NOT NULL AND t.hora_inicio IS NOT NULL AND t.hora_fin IS NOT NULL
              AND t.hora_fin > t.hora_inicio
            ON CONFLICT (id_curso, dia_semana, hora_inicio) DO NOTHING
            SQL);

        DB::statement(<<<'SQL'
            UPDATE curso c SET lugar = (
                SELECT t.lugar FROM temario t
                WHERE t.id_curso = c.id_curso AND t.lugar IS NOT NULL
                ORDER BY t.fecha NULLS LAST, t.id_temario LIMIT 1
            )
            WHERE c.lugar IS NULL
            SQL);

        DB::statement(<<<'SQL'
            INSERT INTO recordatorio_sesion (id_curso, fecha)
            SELECT DISTINCT id_curso, fecha FROM temario
            WHERE recordatorio_enviado = true AND fecha IS NOT NULL
            ON CONFLICT DO NOTHING
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS sesion_curso');
        Schema::dropIfExists('recordatorio_sesion');
        Schema::table('curso', function (Blueprint $table): void {
            $table->dropColumn('lugar');
        });
        Schema::dropIfExists('horario_curso');
    }
};
