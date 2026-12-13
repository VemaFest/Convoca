<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agenda del evento (RF-M1-11), según `docs/convoca_db_v2.sql`. No lleva `id_organizacion`: su dueño es el del
     * evento, y por él se filtra.
     */
    public function up(): void
    {
        Schema::create('actividades_evento', function (Blueprint $table) {
            $table->increments('id_actividad');
            $table->unsignedInteger('id_evento');
            $table->string('titulo', 150);
            $table->string('expositor', 150)->nullable();
            $table->string('lugar', 100)->nullable();
            $table->dateTime('fecha_hora_inicio');
            $table->dateTime('fecha_hora_fin');
            $table->integer('created_by');
            $table->integer('updated_by')->nullable();
            $table->integer('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_evento')->references('id_evento')->on('eventos');
            $table->index(['id_evento', 'fecha_hora_inicio'], 'idx_actividades_evento');
        });

        DB::statement('ALTER TABLE actividades_evento ADD CONSTRAINT chk_actividad_horas CHECK (fecha_hora_fin >= fecha_hora_inicio)');
    }

    public function down(): void
    {
        Schema::dropIfExists('actividades_evento');
    }
};
