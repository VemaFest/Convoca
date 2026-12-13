<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tareas de un comité (RF-M5-05), según `docs/convoca_db_v2.sql`. `id_miembro` nulo es una tarea sin asignar. La
     * llave compuesta `(id_comite, id_miembro)` obliga a que el responsable sea miembro de ese comité (RN-15).
     */
    public function up(): void
    {
        Schema::create('tareas_comite', function (Blueprint $table) {
            $table->increments('id_tarea');
            $table->unsignedInteger('id_comite');
            $table->unsignedInteger('id_miembro')->nullable();
            $table->unsignedInteger('id_estado_tarea')->default(1);
            $table->string('titulo', 150);
            $table->text('descripcion')->nullable();
            $table->date('fecha_limite')->nullable();
            $table->integer('created_by');
            $table->integer('updated_by')->nullable();
            $table->integer('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_comite')->references('id_comite')->on('comites_evento');
            $table->foreign(['id_comite', 'id_miembro'])->references(['id_comite', 'id_miembro'])->on('comite_miembros');
            $table->foreign('id_estado_tarea')->references('id_estado_tarea')->on('catalogo_estados_tarea');
            $table->index(['id_comite', 'id_estado_tarea'], 'idx_tareas_estado');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tareas_comite');
    }
};
