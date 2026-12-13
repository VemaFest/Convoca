<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Comités del evento (RF-M5-01), según `docs/convoca_db_v2.sql`. No lleva `id_organizacion`: su dueño es el del
     * evento, y por él se filtra. El nombre es único en el evento, papelera incluida.
     */
    public function up(): void
    {
        Schema::create('comites_evento', function (Blueprint $table) {
            $table->increments('id_comite');
            $table->unsignedInteger('id_evento');
            $table->string('nombre_comite', 100);
            $table->string('descripcion', 255)->nullable();
            $table->integer('created_by');
            $table->integer('updated_by')->nullable();
            $table->integer('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_evento')->references('id_evento')->on('eventos');
            $table->unique(['id_evento', 'nombre_comite'], 'uq_comite_evento_nombre');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comites_evento');
    }
};
