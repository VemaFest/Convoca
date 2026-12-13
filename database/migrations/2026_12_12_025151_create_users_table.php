<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Usuarios del sistema. Sigue `docs/convoca_db_v2.sql`:
     *
     * - Sin auditoría ni borrado suave, a propósito: el esquema dice «no hereda de
     *   ModelBase» y deja fuera las tablas de Laravel. Un usuario no se elimina:
     *   se le quita el rol (ERS RF-MT-07, RN-19).
     * - `id` es INT UNSIGNED (`increments`), como toda llave del proyecto, para que
     *   las tablas de negocio que lo referencien (`asistencias.id_registrador`)
     *   compilen: una llave foránea entre INT y BIGINT no se puede crear.
     *   `sessions.user_id`, el `tokenable_id` de Sanctum y el `model_id` de Spatie
     *   son BIGINT sin llave foránea y comparan bien contra él.
     * - `id_organizacion` NULL es el Superadministrador (RN-11). Es `unsignedInteger`,
     *   nunca `foreignId()`, para coincidir con `organizaciones.id_organizacion`.
     * - `id_participante` NO está todavía: llega con el módulo 2, editando este
     *   mismo archivo para agregar la COLUMNA (UNIQUE). Su LLAVE FORÁNEA a
     *   `participantes` NO va acá: se declara dentro del `create` de
     *   `participantes`, donde ambas tablas ya existen (CLAUDE.md §2). Quien lea este
     *   archivo y no vea la restricción, que la busque allá.
     * - `password_changed_at` NO está en el `.sql` (desvío anotado en RD-15 y CLAUDE.md): nula = el usuario nunca
     *   cambió su contraseña él mismo y tiene que hacerlo antes de usar el sistema (RN-33).
     * - `username` es único en toda la plataforma, no por organización (decisión
     *   conocida, CLAUDE.md §4).
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('id_organizacion')->nullable();
            $table->string('name', 150);
            $table->string('username', 50)->unique();
            $table->string('password');
            $table->timestamp('password_changed_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->foreign('id_organizacion')->references('id_organizacion')->on('organizaciones');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
