<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * La entrada de una inscripción al evento (RF-M4-02), según `docs/convoca_db_v2.sql`. Una sola por inscripción
     * (RN-13): anularla es el borrado suave y un reescaneo restaura la misma fila.
     */
    public function up(): void
    {
        Schema::create('asistencias_evento', function (Blueprint $table) {
            $table->increments('id_asistencia');
            $table->unsignedInteger('id_inscripcion');
            $table->dateTime('fecha_hora_entrada')->useCurrent();
            $table->unsignedInteger('id_registrador');
            $table->integer('created_by');
            $table->integer('updated_by')->nullable();
            $table->integer('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_inscripcion')->references('id_inscripcion')->on('inscripciones');
            $table->foreign('id_registrador')->references('id')->on('users');
            $table->unique('id_inscripcion', 'uq_asistencia_inscripcion');
            $table->index('fecha_hora_entrada', 'idx_asistencias_fecha');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asistencias_evento');
    }
};
