<?php

namespace Database\Seeders;

use App\Models\Organizacion;
use App\Models\User;
use App\Services\OrganizacionService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use LogicException;

/**
 * Dos organizaciones de demostración, para ver la aplicación con algo dentro sin tocar la base a mano.
 *
 * NO forma parte de `DatabaseSeeder` y no corre sola: se pide por su nombre,
 * `php artisan db:seed --class=OrganizacionesDemoSeeder`, y exige que ya se haya sembrado lo demás
 * (roles, Superadministrador, catálogos, planes y tarifas). Se niega a correr fuera de local: una
 * organización con una contraseña conocida no tiene lugar en producción.
 *
 * Cada una sirve para ver algo distinto:
 *  - `demo-gratuita`: plan Gratuito, sin vencimiento.
 *  - `demo-estandar`: plan Estándar mensual, que vence en pocos días, para ver el distintivo «Plan por vencer».
 * Las dos quedan activas: una suspendida solo serviría para que su administrador no pudiera entrar.
 *
 * Siembra por `OrganizacionService::crear`, el mismo camino que usa la aplicación: cada organización nace con su
 * primer Administrador de organización (RN-29), y si ese camino se rompe, este seeder lo avisa. Es idempotente como
 * los demás: busca por slug (la papelera cuenta, porque el slug sigue reservado, RN-24) y, si existe, sigue; nunca
 * actualiza ni revive una organización de la papelera.
 *
 * Las contraseñas de los administradores salen de `SEED_DEMO_PASSWORD`; si va vacía, se genera una por organización y
 * se muestra una sola vez en la consola.
 */
class OrganizacionesDemoSeeder extends Seeder
{
    /** Días que faltan para el vencimiento de la organización «por vencer» (la mensual avisa desde 7, config/convoca.php). */
    private const DIAS_PARA_VENCER = 3;

    public function run(OrganizacionService $organizaciones): void
    {
        if (app()->environment('production')) {
            throw new LogicException('OrganizacionesDemoSeeder crea organizaciones de demostración y no corre en producción.');
        }

        $actor = User::whereNull('id_organizacion')->orderBy('id')->first()
            ?? throw new LogicException('Falta el Superadministrador: ejecutá `php artisan db:seed` primero.');

        Auth::setUser($actor);

        try {
            foreach ($this->organizaciones() as $datos) {
                if (Organizacion::withTrashed()->where('slug', $datos['slug'])->exists()) {
                    $this->command?->line("«{$datos['slug']}» ya existe: no se toca.");

                    continue;
                }

                $this->sembrar($organizaciones, $datos);
            }
        } finally {
            Auth::forgetGuards();
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function organizaciones(): array
    {
        return [
            [
                'nombre_organizacion' => 'Demo Gratuita', 'slug' => 'demo-gratuita',
                'correo_contacto' => 'gratuita@demo.test', 'telefono' => '2222-0001',
                'id_plan' => 1, 'id_modalidad' => 1, 'activa' => true, 'fecha_vencimiento' => null,
                'admin_name' => 'Administrador Demo Gratuita', 'admin_username' => 'demo-gratuita-admin',
            ],
            [
                'nombre_organizacion' => 'Demo Estándar', 'slug' => 'demo-estandar',
                'correo_contacto' => 'estandar@demo.test', 'telefono' => '2222-0002',
                'id_plan' => 2, 'id_modalidad' => 2, 'activa' => true,
                'fecha_vencimiento' => now()->addDays(self::DIAS_PARA_VENCER)->toDateString(),
                'admin_name' => 'Administrador Demo Estándar', 'admin_username' => 'demo-estandar-admin',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function sembrar(OrganizacionService $organizaciones, array $datos): void
    {
        $password = (string) env('SEED_DEMO_PASSWORD', '');
        $generada = $password === '';

        if ($generada) {
            $password = Str::random(20);
        }

        $organizaciones->crear($datos + ['admin_password' => $password]);

        $this->command?->info("Organización «{$datos['nombre_organizacion']}» creada. Administrador: {$datos['admin_username']}");

        if ($generada) {
            $this->command?->warn("Contraseña generada (guardala, no se vuelve a mostrar): {$password}");
        }
    }
}
