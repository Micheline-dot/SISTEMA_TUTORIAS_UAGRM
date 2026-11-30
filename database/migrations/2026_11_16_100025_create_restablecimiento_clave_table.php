<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * (+) CU24 Recuperar contraseña: un token vigente por correo.
 * Se guarda el hash SHA-256 del token, nunca el token en claro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restablecimiento_clave', function (Blueprint $table): void {
            $table->string('correo', 150)->primary();
            $table->string('token_hash', 64);
            $table->timestamp('creado_en')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restablecimiento_clave');
    }
};
