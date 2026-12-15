<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Aportes extends Migration
{
  /**
   * Run the migrations.
   *
   * @return void
   */
  public function up()
  {
    Schema::create('aportes', function (Blueprint $table) {
      $table->increments('id');
      $table->decimal('lat', 12, 10);
      $table->decimal('lng', 12, 10);
      $table->string('especie')->nullable();
      $table->decimal('altura', 6, 2)->nullable();
      $table->decimal('diametro_a_p', 6, 2)->nullable();
      $table->decimal('diametro_copa', 6, 2)->nullable();
      $table->integer('inclinacion')->nullable();
      $table->string('estado_fitosanitario')->nullable();
      $table->string('etapa_desarrollo')->nullable();
      $table->text('notas')->nullable();
      $table->unsignedInteger('fuente_id');
      $table->unsignedInteger('especie_id')->nullable();
      // boolean() solo para obtener tinyint(1) como en producción: guarda el estado de moderación (-2, -1, 1, 2)
      $table->boolean('cargado')->nullable();
      $table->timestamps();
    });

    Schema::table('aportes', function (Blueprint $table) {
      $table->index('fuente_id', 'fuente_id');
      $table->index('especie_id', 'especie_id');
      $table->foreign('especie_id', 'aportes_especies_id_foreign')->references('id')->on('especies')->onDelete('cascade');
      $table->foreign('fuente_id', 'aportes_fuentes_id_foreign')->references('id')->on('fuentes')->onDelete('cascade');
    });
  }

  /**
   * Reverse the migrations.
   *
   * @return void
   */
  public function down()
  {
    Schema::dropIfExists('aportes');
  }
}
