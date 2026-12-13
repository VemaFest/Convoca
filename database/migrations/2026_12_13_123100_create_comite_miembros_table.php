<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Miembros de un comité (RF-M5-02), según `docs/convoca_db_v2.sql`. El dueño es el del comité, por su evento.
     * `(id_comite, id_participante)` es único, papelera incluida (RF-M5-03); `(id_comite, id_miembro)` existe para
     * que una tarea solo pueda tener de responsable a un miembro de su comité.
     */
    public function up(): void
    {
        Schema::create('comite_miembros', function (Blueprint $table) {
            $table->increments('id_miembro');
            $table->unsignedInteger('id_comite');
            $table->unsignedInteger('id_participante');
            $table->unsignedInteger('id_rol_comite')->default(2);
            $table->integer('created_by');
            $table->integer('updated_by')->nullable();
            $table->integer('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_comite')->references('id_comite')->on('comites_evento');
            $table->foreign('id_participante')->references('id_participante')->on('participantes');
            $table->foreign('id_rol_comite')->references('id_rol_comite')->on('catalogo_roles_comite');
            $table->unique(['id_comite', 'id_participante'], 'uq_miembro_comite_participante');
            $table->unique(['id_comite', 'id_miembro'], 'uq_miembro_comite');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comite_miembros');
    }
};
