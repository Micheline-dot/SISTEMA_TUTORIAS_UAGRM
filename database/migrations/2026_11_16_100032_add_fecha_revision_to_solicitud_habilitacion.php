<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * (+) Reporte "embudo de tutores": fecha en que el administrador aprobó o
 * rechazó la solicitud, para medir el tiempo de respuesta. Las solicitudes
 * revisadas antes de esta migración quedan sin fecha (no se inventa).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solicitud_habilitacion', function (Blueprint $table): void {
            $table->timestamp('fecha_revision')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('solicitud_habilitacion', function (Blueprint $table): void {
            $table->dropColumn('fecha_revision');
        });
    }
};
