<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vitalidad relevada por los censistas de CIHE.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('registros', function (Blueprint $table) {
            $table->unsignedTinyInteger('vitalidad')->nullable()->after('cobertura')->comment('1: Vigoroso, 2: Vigor medio, 3: Poca vitalidad, 4: Seco');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('registros', function (Blueprint $table) {
            $table->dropColumn('vitalidad');
        });
    }
};
