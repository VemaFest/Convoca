<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * El inquilino: cada organización es un cliente de la plataforma. No lleva
     * id_organizacion ni Global Scope; quién ve cuál lo decide la policy.
     *
     * La llave foránea (id_plan, id_modalidad) es COMPUESTA y apunta a
     * plan_tarifas: no se puede cobrar un plan en una modalidad que no ofrece
     * (RN-09). Funciona porque plan_tarifas tiene el UNIQUE del mismo par, y
     * porque las cuatro columnas son unsignedInteger (nunca foreignId()).
     *
     * El slug es la URL pública de la organización y su UNIQUE cuenta también
     * las filas borradas, a propósito: si una organización borrada liberara su
     * slug, otra podría tomarlo y los enlaces viejos llevarían a una
     * organización distinta.
     */
    public function up(): void
    {
        Schema::create('organizaciones', function (Blueprint $table) {
            $table->increments('id_organizacion');
            $table->string('nombre_organizacion', 150);
            $table->string('slug', 80)->unique();
            $table->string('correo_contacto', 100)->nullable();
            $table->string('telefono', 20)->nullable();
            $table->string('logo_path', 255)->nullable();
            $table->unsignedInteger('id_plan');
            $table->unsignedInteger('id_modalidad');
            $table->boolean('activa')->default(true);
            $table->date('fecha_vencimiento')->nullable();
            $table->integer('created_by');
            $table->integer('updated_by')->nullable();
            $table->integer('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign(['id_plan', 'id_modalidad'])
                ->references(['id_plan', 'id_modalidad'])->on('plan_tarifas');
            $table->index('activa', 'idx_organizaciones_activa');
        });
    }

    public function down(): void
    {
        // dropIfExists no falla si la tabla ya no existe.
        Schema::dropIfExists('organizaciones');
    }
};
