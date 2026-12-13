<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Eventos de cada organización.
     *
     * LAS DOS LLAVES FORÁNEAS COMPUESTAS impiden que un evento tome el tipo o la sede de otra organización
     * (RN-01), aunque la validación fallara: apuntan a `uq_tipo_evento_org` y `uq_sede_org`. La sede es
     * opcional (RF-M1-06): con `id_sede` nulo, la llave compuesta no se comprueba.
     *
     * No hay UNIQUE sobre el nombre: un evento que se repite cada año se llama igual, y el `.sql` no lo pide.
     */
    public function up(): void
    {
        Schema::create('eventos', function (Blueprint $table) {
            $table->increments('id_evento');
            $table->unsignedInteger('id_organizacion');
            $table->unsignedInteger('id_tipo_evento');
            $table->unsignedInteger('id_sede')->nullable();
            $table->unsignedInteger('id_estado_evento')->default(1);
            $table->string('nombre_evento', 150);
            $table->text('descripcion')->nullable();
            $table->dateTime('fecha_inicio');
            $table->dateTime('fecha_fin');
            $table->integer('cupo')->nullable();
            $table->decimal('costo', 10, 2)->default(0);
            $table->string('logo_path', 255)->nullable();
            $table->integer('created_by');
            $table->integer('updated_by')->nullable();
            $table->integer('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_organizacion')->references('id_organizacion')->on('organizaciones');
            $table->foreign(['id_organizacion', 'id_tipo_evento'])
                ->references(['id_organizacion', 'id_tipo_evento'])->on('catalogo_tipos_evento');
            $table->foreign(['id_organizacion', 'id_sede'])
                ->references(['id_organizacion', 'id_sede'])->on('sedes');
            $table->foreign('id_estado_evento')->references('id_estado_evento')->on('catalogo_estados_evento');
            $table->index(['id_organizacion', 'id_estado_evento'], 'idx_eventos_estado');
            $table->index(['id_organizacion', 'fecha_inicio', 'fecha_fin'], 'idx_eventos_fechas');
        });

        // Laravel no tiene método fluido para CHECK.
        DB::statement('ALTER TABLE eventos ADD CONSTRAINT chk_evento_fechas CHECK (fecha_fin >= fecha_inicio)');
        DB::statement('ALTER TABLE eventos ADD CONSTRAINT chk_evento_cupo CHECK (cupo IS NULL OR cupo > 0)');
        DB::statement('ALTER TABLE eventos ADD CONSTRAINT chk_evento_costo CHECK (costo >= 0)');
    }

    public function down(): void
    {
        // Los CHECK se van con la tabla. dropIfExists no falla si la tabla ya no existe.
        Schema::dropIfExists('eventos');
    }
};
