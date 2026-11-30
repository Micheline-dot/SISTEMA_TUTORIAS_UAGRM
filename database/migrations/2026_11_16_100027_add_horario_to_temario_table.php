<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * (+) CU26 Calendario y recordatorios: cada tema del temario es una sesión
 * con fecha, hora de inicio/fin y lugar (aula o enlace de Meet/Zoom).
 * recordatorio_enviado evita avisar dos veces por la misma sesión.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('temario', function (Blueprint $table): void {
            $table->time('hora_inicio')->nullable();
            $table->time('hora_fin')->nullable();
            $table->string('lugar', 255)->nullable();
            $table->boolean('recordatorio_enviado')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('temario', function (Blueprint $table): void {
            $table->dropColumn(['hora_inicio', 'hora_fin', 'lugar', 'recordatorio_enviado']);
        });
    }
};
