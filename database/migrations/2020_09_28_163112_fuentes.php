<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Fuentes extends Migration
{
  /**
   * Run the migrations.
   *
   * @return void
   */
  public function up()
  {
    Schema::create('fuentes', function (Blueprint $table) {
      $table->increments('id');
      $table->string('nombre');
      $table->text('descripcion')->nullable();
      $table->string('email')->nullable()->unique('email');
      $table->boolean('censo_org')->nullable()->comment("1: carga de censo realizado por profesional u organización\r\nnull: dato aportado por usuario/a");
      $table->string('facebook')->nullable();
      $table->string('twitter')->nullable();
      $table->string('instagram')->nullable();
      $table->string('url')->nullable();
      $table->string('slug')->nullable()->unique('slug_index');
      $table->decimal('lat', 12, 10)->nullable();
      $table->decimal('lng', 12, 10)->nullable();
      $table->timestamps();
    });
  }

  /**
   * Reverse the migrations.
   *
   * @return void
   */
  public function down()
  {
    Schema::dropIfExists('fuentes');
  }
}
