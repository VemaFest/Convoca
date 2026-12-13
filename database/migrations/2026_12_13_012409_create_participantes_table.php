<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Participantes (RF-M2-01), según `docs/convoca_db_v2.sql`. Pertenecen a una organización; la identidad y el
     * correo son únicos dentro de cada una, también contra los de la papelera.
     */
    public function up(): void
    {
        Schema::create('participantes', function (Blueprint $table) {
            $table->increments('id_participante');
            $table->unsignedInteger('id_organizacion');
            $table->string('nombres', 100);
            $table->string('apellidos', 100);
            $table->string('identidad', 20)->nullable();
            $table->string('correo_electronico', 100)->nullable();
            $table->string('telefono', 20)->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->unsignedInteger('id_sexo');
            $table->integer('created_by');
            $table->integer('updated_by')->nullable();
            $table->integer('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_organizacion')->references('id_organizacion')->on('organizaciones');
            $table->foreign('id_sexo')->references('id_sexo')->on('catalogo_sexo');
            $table->unique(['id_organizacion', 'identidad'], 'uq_participante_identidad');
            $table->unique(['id_organizacion', 'correo_electronico'], 'uq_participante_correo');
            $table->index(['id_organizacion', 'apellidos', 'nombres'], 'idx_participantes_nombre');
        });

        // La columna `users.id_participante` la crea el `create` de users; la llave va acá, donde ambas tablas existen.
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('id_participante')->references('id_participante')->on('participantes');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['id_participante']);
        });
        Schema::dropIfExists('participantes');
    }
};
