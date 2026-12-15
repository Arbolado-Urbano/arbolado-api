<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Registros extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
      Schema::create('registros', function (Blueprint $table) {
        $table->increments('id');
        $table->unsignedInteger('arbol_id');
        $table->decimal('altura', 6, 2)->nullable();
        $table->decimal('diametro_a_p', 6, 2)->nullable();
        $table->decimal('diametro_copa', 6, 2)->nullable();
        $table->integer('inclinacion')->nullable();
        $table->string('estado_fitosanitario')->nullable()->default('Se lo ve sano');
        $table->string('etapa_desarrollo')->nullable();
        $table->text('notas')->nullable();
        $table->timestamp('fecha_creacion')->useCurrent();
        $table->unsignedInteger('fuente_id');
        $table->unsignedInteger('usuario_id')->nullable();
        $table->timestamps();
      });

      // Ancho de visualización igual al de producción (Laravel no permite indicarlo)
      DB::statement('ALTER TABLE `registros` MODIFY `usuario_id` INT(11) UNSIGNED NULL');

      Schema::table('registros', function ($table) {
        $table->index('arbol_id', 'registros_arbol_id_foreign');
        $table->foreign('usuario_id')->references('id')->on('usuarios')->onDelete('cascade');
        $table->foreign('arbol_id')->references('id')->on('arboles')->onDelete('cascade');
        $table->foreign('fuente_id')->references('id')->on('fuentes')->onDelete('cascade');
        $table->index(['arbol_id', 'fuente_id']);
      });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
      Schema::dropIfExists('registros');
    }
}
