<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Crea el Superadministrador (users.id_organizacion = NULL), que es el actor
 * que firma los datos maestros. Sin contraseña pública: sale de
 * SEED_ADMIN_PASSWORD o, si falta, se genera al azar y se muestra una sola vez.
 */
class SuperadministradorSeeder extends Seeder
{
    public function run(): void
    {
        $username = (string) env('SEED_ADMIN_USERNAME', 'superadmin');

        if (User::where('username', $username)->exists()) {
            return;
        }

        $password = (string) env('SEED_ADMIN_PASSWORD', '');
        $generada = $password === '';

        if ($generada) {
            $password = Str::random(20);
        }

        User::create([
            'name' => 'Superadministrador',
            'username' => $username,
            'password' => $password,
        ]);

        $this->command?->info("Superadministrador creado: {$username}");

        if ($generada) {
            $this->command?->warn("Contraseña generada (guárdala, no se vuelve a mostrar): {$password}");
        }
    }
}
