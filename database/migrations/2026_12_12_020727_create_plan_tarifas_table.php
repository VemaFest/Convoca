<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Precio de un plan en una modalidad de cobro. Catálogo global, sin
     * id_organizacion. precio NULL = «por definir» (decisión de negocio pendiente),
     * que no es lo mismo que 0.
     *
     * Las dos llaves foráneas son simples. El UNIQUE (id_plan, id_modalidad) no es
     * decoración: es lo que permite que `organizaciones` apunte a este par con una
     * llave foránea compuesta. Tiene que ser UNIQUE y no un índice cualquiera.
     */
    public function up(): void
    {
        Schema::create('plan_tarifas', function (Blueprint $table) {
            $table->increments('id_tarifa');
            $table->unsignedInteger('id_plan');
            $table->unsignedInteger('id_modalidad');
            $table->decimal('precio', 10, 2)->nullable();
            $table->integer('created_by');
            $table->integer('updated_by')->nullable();
            $table->integer('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('id_plan')->references('id_plan')->on('planes');
            $table->foreign('id_modalidad')->references('id_modalidad')->on('catalogo_modalidades_cobro');
            $table->unique(['id_plan', 'id_modalidad'], 'uq_tarifa_plan_modalidad');
        });

        // Laravel no tiene método fluido para CHECK.
        DB::statement('ALTER TABLE plan_tarifas ADD CONSTRAINT chk_tarifa_precio CHECK (precio IS NULL OR precio >= 0)');
    }

    public function down(): void
    {
        // MySQL elimina el CHECK junto con la tabla, así que no hace falta quitarlo antes.
        Schema::dropIfExists('plan_tarifas');
    }
};
