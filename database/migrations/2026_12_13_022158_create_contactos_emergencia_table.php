<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Contactos de emergencia (RF-M2-04), según `docs/convoca_db_v2.sql`. No lleva `id_organizacion`: su dueño es el
     * del participante, y por él se filtra.
     */
    public function up(): void
    {
        Schema::create('contactos_emergencia', function (Blueprint $table) {
            $table->increments('id_contacto');
            $table->unsignedInteger('id_participante');
            $table->string('nombre_contacto', 150);
            $table->string('parentesco', 50)->nullable();
            $table->string('telefono', 20);
            $table->integer('created_by');
            $table->integer('updated_by')->nullable();
            $table->integer('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_participante')->references('id_participante')->on('participantes');
            $table->index('id_participante', 'idx_contactos_participante');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contactos_emergencia');
    }
};
