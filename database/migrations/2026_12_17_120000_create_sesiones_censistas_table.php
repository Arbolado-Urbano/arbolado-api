<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sesiones de los censistas, abiertas al validar su código en `POST /usuarios`.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sesiones_censistas', function (Blueprint $table) {
            $table->increments('id');
            $table->char('token_hash', 64)->unique()->comment('SHA-256 del token de la cookie');
            $table->unsignedInteger('usuario_id');
            $table->timestamp('ultimo_uso')->nullable();
            $table->timestamp('expira_en')->nullable()->index()->comment('Límite absoluto');
            $table->timestamp('created_at')->nullable();

            $table->foreign('usuario_id')->references('id')->on('usuarios')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sesiones_censistas');
    }
};
