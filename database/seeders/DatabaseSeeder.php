<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Siembra solo datos maestros. No hay datos de prueba.
     */
    public function run(): void
    {
        $this->call([
            RolesSeeder::class,
            SuperadministradorSeeder::class,
            CatalogosSeeder::class,
            PlanesSeeder::class,
            PlanTarifasSeeder::class,
        ]);
    }
}
