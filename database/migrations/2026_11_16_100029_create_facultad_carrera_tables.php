<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * (+) CU31 Gestionar facultades y carreras (administrador).
 *
 * - facultad: catálogo administrable (antes era una lista fija en config).
 * - carrera: pertenece a UNA facultad; no puede existir sin ella.
 * - usuario.id_carrera: carrera elegida en "Mi perfil" (opcional).
 * - usuario.facultad se mantiene como texto (nombre de la facultad) para no
 *   romper datos existentes; al renombrar una facultad se actualiza también.
 */
return new class extends Migration
{
    /** Facultades iniciales de la UAGRM (antes en config/catalogos.php). */
    private const FACULTADES = [
        'Facultad de Ciencias Agrícolas',
        'Facultad de Ciencias Económicas, Administrativas y Financieras',
        'Facultad de Ciencias Contables, Auditoría, Sistemas de Control de Gestión y Finanzas',
        'Facultad de Ciencias del Hábitat, Diseño y Arte',
        'Facultad de Ciencias de la Salud Humana',
        'Facultad de Ciencias Farmacéuticas y Bioquímicas',
        'Facultad de Ciencias Veterinarias',
        'Facultad de Derecho, Ciencias Políticas y Sociales',
        'Facultad de Humanidades',
        'Facultad de Ingeniería en Ciencias de la Computación y Telecomunicaciones',
        'Facultad de Ciencias Exactas y Tecnología',
        'Facultad Politécnica',
    ];

    public function up(): void
    {
        Schema::create('facultad', function (Blueprint $table): void {
            $table->integer('id_facultad')->autoIncrement()->generatedAs()->always()->primary();
            $table->string('nombre', 150)->unique('facultad_nombre_unique');
            $table->string('sigla', 15)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamp('creado_en')->useCurrent();
        });

        Schema::create('carrera', function (Blueprint $table): void {
            $table->integer('id_carrera')->autoIncrement()->generatedAs()->always()->primary();
            $table->integer('id_facultad');
            $table->string('nombre', 150);
            $table->string('codigo', 20)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamp('creado_en')->useCurrent();
            $table->foreign('id_facultad')->references('id_facultad')->on('facultad')->restrictOnDelete();
            $table->unique(['id_facultad', 'nombre'], 'carrera_facultad_nombre_unique');
        });

        Schema::table('usuario', function (Blueprint $table): void {
            $table->integer('id_carrera')->nullable();
            $table->foreign('id_carrera')->references('id_carrera')->on('carrera')->restrictOnDelete();
        });

        // Facultades iniciales + las que ya tengan usuarios registrados.
        $nombres = array_values(array_unique(array_merge(
            self::FACULTADES,
            DB::table('usuario')->whereNotNull('facultad')->distinct()->pluck('facultad')->all(),
        )));

        DB::table('facultad')->insert(array_map(static fn (string $n): array => ['nombre' => $n], $nombres));
    }

    public function down(): void
    {
        Schema::table('usuario', function (Blueprint $table): void {
            $table->dropForeign(['id_carrera']);
            $table->dropColumn('id_carrera');
        });

        Schema::dropIfExists('carrera');
        Schema::dropIfExists('facultad');
    }
};
