<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sedes de cada organización: un lugar que varios eventos pueden reutilizar.
     * Tiene `id_organizacion` propio, así que es de las entidades con dueño.
     *
     * LOS DOS UNIQUE SON NECESARIOS, aunque uno parezca redundante:
     *
     * - `uq_sede_nombre (id_organizacion, nombre_sede)`: el nombre es único dentro
     *   de cada organización.
     * - `uq_sede_org (id_organizacion, id_sede)`: parece un índice inútil sobre la
     *   llave primaria y NO LO ES. `eventos` referencia este par con una llave
     *   foránea compuesta, para que un evento no pueda tomar la sede de otra
     *   organización (RN-01), y MySQL exige un índice sobre exactamente esas
     *   columnas. No se borra en una limpieza.
     *
     * Ambos UNIQUE cuentan también las filas borradas (borrado suave).
     *
     * Las coordenadas van las dos o ninguna (RN-17). El CHECK exige IS NOT NULL en
     * la segunda rama: sin eso, con una sola coordenada la expresión da NULL y
     * MySQL acepta la fila.
     */
    public function up(): void
    {
        Schema::create('sedes', function (Blueprint $table) {
            $table->increments('id_sede');
            $table->unsignedInteger('id_organizacion');
            $table->string('nombre_sede', 150);
            $table->string('direccion', 255)->nullable();
            $table->decimal('latitud', 9, 6)->nullable();
            $table->decimal('longitud', 9, 6)->nullable();
            $table->integer('created_by');
            $table->integer('updated_by')->nullable();
            $table->integer('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_organizacion')->references('id_organizacion')->on('organizaciones');
            $table->unique(['id_organizacion', 'id_sede'], 'uq_sede_org');
            $table->unique(['id_organizacion', 'nombre_sede'], 'uq_sede_nombre');
        });

        // Laravel no tiene método fluido para CHECK.
        DB::statement(
            'ALTER TABLE sedes ADD CONSTRAINT chk_sede_coordenadas CHECK ('
            .'(latitud IS NULL AND longitud IS NULL) '
            .'OR (latitud IS NOT NULL AND longitud IS NOT NULL '
            .'AND latitud BETWEEN -90 AND 90 AND longitud BETWEEN -180 AND 180))'
        );
    }

    public function down(): void
    {
        // MySQL elimina el CHECK junto con la tabla. dropIfExists no falla si la tabla ya no existe.
        Schema::dropIfExists('sedes');
    }
};
