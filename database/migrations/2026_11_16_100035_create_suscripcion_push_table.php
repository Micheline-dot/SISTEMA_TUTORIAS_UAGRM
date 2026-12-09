<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * (+) CU19 Avisos push (Web Push): navegadores/dispositivos donde el usuario activó
 * los avisos del sistema. Un usuario puede tener varios (PC, celular...).
 *
 * - endpoint: URL única del servicio push del navegador para ese dispositivo.
 * - p256dh / auth: claves públicas del navegador para cifrar el mensaje.
 * El aviso no lleva datos personales: solo "hay algo nuevo"; el navegador consulta
 * al sistema (con la sesión del usuario) qué notificación mostrar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suscripcion_push', function (Blueprint $table): void {
            $table->integer('id_suscripcion')->autoIncrement()->generatedAs()->always()->primary();
            $table->integer('id_usuario');
            $table->string('endpoint', 1000)->unique();
            $table->string('p256dh', 255);
            $table->string('auth', 100);
            $table->string('agente', 255)->nullable();
            $table->timestamp('creado_en')->useCurrent();
            $table->timestamp('ultimo_envio')->nullable();

            $table->foreign('id_usuario')->references('id_usuario')->on('usuario')->cascadeOnDelete();
            $table->index('id_usuario');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suscripcion_push');
    }
};
