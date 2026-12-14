<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Todos los datos de demostración de una vez, en el orden en que dependen entre sí:
 * `php artisan db:seed --class=DemoSeeder`, después de la siembra normal.
 *
 * Cada seeder es idempotente y se niega a correr en producción, así que repetirlo no duplica nada.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            OrganizacionesDemoSeeder::class,
            InscripcionesDemoSeeder::class,
            ModulosDemoSeeder::class,
        ]);
    }
}
