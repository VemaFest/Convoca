<?php

namespace Database\Seeders;

use App\Enums\Rol;
use App\Models\User;
use App\Support\EquipoDePermisos;
use App\Support\Inquilino;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Crea el Superadministrador (users.id_organizacion = NULL), que es el actor
 * que firma los datos maestros. Sin contraseña pública: sale de
 * SEED_ADMIN_PASSWORD o, si falta, se genera al azar y se muestra una sola vez.
 */
class SuperadministradorSeeder extends Seeder
{
    /**
     * El Superadministrador recibe su rol en el equipo de la plataforma (0). Requiere RolesSeeder.
     */
    private function asignarRol(User $usuario): void
    {
        Inquilino::como(EquipoDePermisos::PLATAFORMA, fn () => $usuario->assignRole(Rol::Superadministrador->value));
    }

    public function run(): void
    {
        $username = (string) env('SEED_ADMIN_USERNAME', 'superadmin');

        $existente = User::where('username', $username)->first();

        if ($existente !== null) {
            $this->asignarRol($existente);

            return;
        }

        $password = (string) env('SEED_ADMIN_PASSWORD', '');
        $generada = $password === '';

        if ($generada) {
            $password = Str::random(20);
        }

        $this->asignarRol(User::create([
            'name' => 'Superadministrador',
            'username' => $username,
            'password' => $password,
        ]));

        $this->command?->info("Superadministrador creado: {$username}");

        if ($generada) {
            $this->command?->warn("Contraseña generada (guárdala, no se vuelve a mostrar): {$password}");
        }
    }
}
