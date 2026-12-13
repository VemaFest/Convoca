<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Inscripciones (RF-M3-01), según `docs/convoca_db_v2.sql`. No lleva `id_organizacion`: su dueño es el del
     * evento, y por él se filtra.
     */
    public function up(): void
    {
        Schema::create('inscripciones', function (Blueprint $table) {
            $table->increments('id_inscripcion');
            $table->unsignedInteger('id_evento');
            $table->unsignedInteger('id_participante');
            $table->unsignedInteger('id_estado_inscripcion')->default(1);
            $table->decimal('monto', 10, 2)->default(0);
            $table->string('codigo_qr', 64)->unique();
            $table->date('fecha_inscripcion')->default(DB::raw('(CURRENT_DATE)'));
            $table->string('observaciones', 255)->nullable();
            $table->integer('created_by');
            $table->integer('updated_by')->nullable();
            $table->integer('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_evento')->references('id_evento')->on('eventos');
            $table->foreign('id_participante')->references('id_participante')->on('participantes');
            $table->foreign('id_estado_inscripcion')->references('id_estado_inscripcion')->on('catalogo_estados_inscripcion');
            $table->unique(['id_evento', 'id_participante'], 'uq_inscripcion_evento_participante');
            $table->index(['id_evento', 'id_estado_inscripcion'], 'idx_inscripciones_filtros');
            $table->index('id_participante', 'idx_inscripciones_participante');
        });

        DB::statement('ALTER TABLE inscripciones ADD CONSTRAINT chk_inscripcion_monto CHECK (monto >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('inscripciones');
    }
};
