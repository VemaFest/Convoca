<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catálogo global de planes de servicio (sin id_organizacion; solo lo
     * administra el Superadministrador). NULL en un límite = sin límite.
     * La llave es INT sin signo, igual que en el resto de las tablas de negocio.
     */
    public function up(): void
    {
        Schema::create('planes', function (Blueprint $table) {
            $table->increments('id_plan');
            $table->string('nombre_plan', 60)->unique();
            $table->integer('max_eventos')->nullable();
            $table->integer('max_participantes')->nullable();
            $table->boolean('incluye_gafetes')->default(false);
            $table->boolean('incluye_informes')->default(false);
            $table->integer('created_by');
            $table->integer('updated_by')->nullable();
            $table->integer('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Laravel no tiene método fluido para CHECK.
        DB::statement(
            'ALTER TABLE planes ADD CONSTRAINT chk_plan_limites CHECK ('
            .'(max_eventos IS NULL OR max_eventos > 0) '
            .'AND (max_participantes IS NULL OR max_participantes > 0))'
        );
    }

    public function down(): void
    {
        // MySQL elimina el CHECK junto con la tabla, así que no hace falta quitarlo antes.
        // dropIfExists no falla si la tabla ya no existe.
        Schema::dropIfExists('planes');
    }
};
