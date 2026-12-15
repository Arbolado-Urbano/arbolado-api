<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * En producción estas columnas se crearon como `text`/`mediumtext`. Guardan valores cortos (el más largo en producción
 * tiene 106 caracteres y la mayoría son categorías fijas), por lo que pasan a `varchar(255)` como en las migraciones.
 *
 * En una base creada con las migraciones no cambia nada.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Cambiar el tipo reescribe la tabla, y el modo estricto rechaza fechas en cero (había una en `registros`).
        // Ambas columnas se asignan en la misma sentencia para que `ON UPDATE` no pise `updated_at` con la fecha actual.
        foreach (['aportes', 'registros', 'fuentes'] as $tabla) {
            $respaldo = $tabla === 'registros' ? '`fecha_creacion`' : 'CURRENT_TIMESTAMP';
            $creadoEnCero = "CAST(`created_at` AS CHAR) LIKE '0000-00-00%'";
            $actualizadoEnCero = "CAST(`updated_at` AS CHAR) LIKE '0000-00-00%'";
            DB::statement("UPDATE `$tabla` SET
                `created_at` = IF($creadoEnCero, $respaldo, `created_at`),
                `updated_at` = IF($actualizadoEnCero, `created_at`, `updated_at`)
                WHERE $creadoEnCero OR $actualizadoEnCero");
        }

        Schema::table('aportes', function (Blueprint $table) {
            $table->string('especie')->nullable()->change();
            $table->string('estado_fitosanitario')->nullable()->change();
            $table->string('etapa_desarrollo')->nullable()->change();
        });

        Schema::table('registros', function (Blueprint $table) {
            $table->string('lugar')->nullable()->comment('plantera, cinta verde, plaza-parque')->change();
            $table->string('cobertura')->nullable()->comment('Porcentaje de cobertura: 1-25, 26-50, 51-75, 76-100')->change();
        });

        Schema::table('fuentes', function (Blueprint $table) {
            $table->string('localidad')->nullable()->comment('Localidad asignada a los árboles cargados por censistas de esta fuente')->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * Vuelve a los tipos que tenían las columnas en producción.
     */
    public function down(): void
    {
        Schema::table('aportes', function (Blueprint $table) {
            $table->mediumText('especie')->nullable()->change();
            $table->text('estado_fitosanitario')->nullable()->change();
            $table->text('etapa_desarrollo')->nullable()->change();
        });

        Schema::table('registros', function (Blueprint $table) {
            $table->text('lugar')->nullable()->comment('plantera, cinta verde, plaza-parque')->change();
            $table->text('cobertura')->nullable()->comment('Porcentaje de cobertura: 1-25, 26-50, 51-75, 76-100')->change();
        });

        Schema::table('fuentes', function (Blueprint $table) {
            $table->text('localidad')->nullable()->comment('Localidad asignada a los árboles cargados por censistas de esta fuente')->change();
        });
    }
};
