<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * El email identifica a la fuente de un aporte (`POST /aportes` hace un upsert por email), por lo que debe ser único.
 *
 * Producción ya tiene este índice (creado a mano con el nombre `email`), por lo que solo se crea si falta.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if ($this->tieneIndiceUnicoDeEmail()) {
            return;
        }

        $duplicados = DB::table('fuentes')
            ->select('email')
            ->whereNotNull('email')
            ->groupBy('email')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('email');
        if ($duplicados->isNotEmpty()) {
            throw new RuntimeException(
                'Hay fuentes con el email repetido; unificarlas antes de migrar: '.$duplicados->implode(', ')
            );
        }

        Schema::table('fuentes', function (Blueprint $table) {
            $table->unique('email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Solo se elimina el índice creado por esta migración, no el que ya existía en producción.
        if (collect(Schema::getIndexes('fuentes'))->contains('name', 'fuentes_email_unique')) {
            Schema::table('fuentes', function (Blueprint $table) {
                $table->dropUnique('fuentes_email_unique');
            });
        }
    }

    /**
     * Determinar si `fuentes.email` ya tiene un índice único, cualquiera sea su nombre.
     *
     * @return bool
     */
    private function tieneIndiceUnicoDeEmail(): bool
    {
        return collect(Schema::getIndexes('fuentes'))
            ->contains(fn (array $indice) => $indice['unique'] && $indice['columns'] === ['email']);
    }
};
