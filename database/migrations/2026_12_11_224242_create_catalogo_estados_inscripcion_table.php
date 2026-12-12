<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catálogo global de estado de inscripción. La llave es INT sin signo, como en
     * docs/convoca_db_v2.sql, para que las llaves foráneas coincidan.
     */
    public function up(): void
    {
        Schema::create('catalogo_estados_inscripcion', function (Blueprint $table) {
            $table->increments('id_estado_inscripcion');
            $table->string('nombre_estado_inscripcion', 30)->unique();
            $table->integer('created_by');
            $table->integer('updated_by')->nullable();
            $table->integer('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catalogo_estados_inscripcion');
    }
};
