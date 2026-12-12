<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tipos de evento de cada organización (retiro, capacitación, convención…).
     * Tiene `id_organizacion` propio: es una de las cuatro tablas de negocio que
     * lo llevan (sedes, tipos de evento, eventos y participantes).
     *
     * LOS DOS UNIQUE SON NECESARIOS, aunque uno parezca redundante:
     *
     * - `uq_tipo_evento_nombre (id_organizacion, nombre_tipo_evento)`: el nombre
     *   es único dentro de cada organización.
     * - `uq_tipo_evento_org (id_organizacion, id_tipo_evento)`: parece un índice
     *   inútil sobre la llave primaria y NO LO ES. MySQL exige un UNIQUE sobre
     *   exactamente las columnas que referencia una llave foránea compuesta, y
     *   `eventos` (módulo 1) referencia este par con
     *   `(id_organizacion, id_tipo_evento)` para que un evento no pueda tomar el
     *   tipo de otra organización (RN-01). Sin este índice, la migración de
     *   `eventos` falla con un error de llaves incompatibles que no dice la causa.
     *   No se borra en una limpieza por redundante. Lo mismo vale para
     *   `uq_sede_org` en `sedes`.
     *
     * Ambos UNIQUE cuentan también las filas borradas (borrado suave).
     */
    public function up(): void
    {
        Schema::create('catalogo_tipos_evento', function (Blueprint $table) {
            $table->increments('id_tipo_evento');
            $table->unsignedInteger('id_organizacion');
            $table->string('nombre_tipo_evento', 80);
            $table->integer('created_by');
            $table->integer('updated_by')->nullable();
            $table->integer('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_organizacion')->references('id_organizacion')->on('organizaciones');
            $table->unique(['id_organizacion', 'id_tipo_evento'], 'uq_tipo_evento_org');
            $table->unique(['id_organizacion', 'nombre_tipo_evento'], 'uq_tipo_evento_nombre');
        });
    }

    public function down(): void
    {
        // dropIfExists no falla si la tabla ya no existe.
        Schema::dropIfExists('catalogo_tipos_evento');
    }
};
