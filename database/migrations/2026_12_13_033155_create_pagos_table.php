<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pagos manuales (RF-M3-14), según `docs/convoca_db_v2.sql`. Anular uno es el borrado suave (RN-44).
     */
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $table) {
            $table->increments('id_pago');
            $table->unsignedInteger('id_inscripcion');
            $table->unsignedInteger('id_metodo_pago')->default(1);
            $table->decimal('monto', 10, 2);
            $table->date('fecha_pago');
            $table->string('referencia', 80)->nullable();
            $table->string('comprobante_path', 255)->nullable();
            $table->integer('created_by');
            $table->integer('updated_by')->nullable();
            $table->integer('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_inscripcion')->references('id_inscripcion')->on('inscripciones');
            $table->foreign('id_metodo_pago')->references('id_metodo_pago')->on('catalogo_metodos_pago');
            $table->index('id_inscripcion', 'idx_pagos_inscripcion');
        });

        DB::statement('ALTER TABLE pagos ADD CONSTRAINT chk_pago_monto CHECK (monto > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};
