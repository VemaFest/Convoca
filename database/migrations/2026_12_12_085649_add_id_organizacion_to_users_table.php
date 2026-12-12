<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `users.id_organizacion` NULL es el Superadministrador (RN-11).
     *
     * Es un ALTER y no una edición del `create`: la migración de `users` es la de
     * Laravel (fechada 0001_01_01, crea también `password_reset_tokens` y
     * `sessions`) y corre antes de que exista `organizaciones`. La columna es
     * `unsignedInteger`, no `foreignId()`, para coincidir con
     * `organizaciones.id_organizacion` (INT UNSIGNED), aunque `users.id` sea BIGINT.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('id_organizacion')->nullable()->after('username');

            $table->foreign('id_organizacion')->references('id_organizacion')->on('organizaciones');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['id_organizacion']);
            $table->dropColumn('id_organizacion');
        });
    }
};
