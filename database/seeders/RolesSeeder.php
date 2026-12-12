<?php

namespace Database\Seeders;

use App\Enums\Rol;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/**
 * Los cinco roles del sistema. Son globales (sin equipo): cada usuario los recibe
 * dentro de su organización. Se puede correr las veces que haga falta.
 */
class RolesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Rol::cases() as $rol) {
            Role::firstOrCreate(['name' => $rol->value, 'guard_name' => 'web', 'id_organizacion' => null]);
        }
    }
}
