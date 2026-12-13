<?php

use App\Models\User;
use Database\Seeders\RolesSeeder;
use Database\Seeders\SuperadministradorSeeder;
use Illuminate\Support\Facades\Hash;

/**
 * RN-33 en el Superadministrador sembrado: la contraseña que eligió quien opera (SEED_ADMIN_PASSWORD) no se obliga a
 * cambiar; la que generó el seeder, sí.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->anterior = [$_SERVER['SEED_ADMIN_PASSWORD'] ?? null, $_ENV['SEED_ADMIN_PASSWORD'] ?? null];
});

afterEach(function () {
    [$server, $env] = $this->anterior;
    unset($_SERVER['SEED_ADMIN_PASSWORD'], $_ENV['SEED_ADMIN_PASSWORD']);
    putenv('SEED_ADMIN_PASSWORD');

    if ($server !== null) {
        $_SERVER['SEED_ADMIN_PASSWORD'] = $server;
    }
    if ($env !== null) {
        $_ENV['SEED_ADMIN_PASSWORD'] = $env;
    }
});

function conSeedAdminPassword(string $valor): void
{
    $_SERVER['SEED_ADMIN_PASSWORD'] = $_ENV['SEED_ADMIN_PASSWORD'] = $valor;
    putenv("SEED_ADMIN_PASSWORD={$valor}");
}

it('definida en la variable: entra con ella y no se le pide cambiarla', function () {
    conSeedAdminPassword('elegida-por-quien-opera');

    $this->seed(SuperadministradorSeeder::class);

    $superadmin = User::where('username', 'superadmin')->firstOrFail();
    expect(Hash::check('elegida-por-quien-opera', $superadmin->password))->toBeTrue()
        ->and($superadmin->debeCambiarPassword())->toBeFalse();
    $this->actingAs($superadmin)->get(route('inicio'))->assertOk();
});

it('generada por el seeder: tiene que cambiarla al entrar', function () {
    conSeedAdminPassword('');

    $this->seed(SuperadministradorSeeder::class);

    $superadmin = User::where('username', 'superadmin')->firstOrFail();
    expect($superadmin->debeCambiarPassword())->toBeTrue();
    $this->actingAs($superadmin)->get(route('inicio'))->assertRedirect(route('perfil.password'));
});

it('a uno que ya existía no le toca la columna', function () {
    conSeedAdminPassword('elegida-por-quien-opera');
    User::factory()->superadministrador()->sinCambiarPassword()->create(['username' => 'superadmin']);

    $this->seed(SuperadministradorSeeder::class);

    expect(User::where('username', 'superadmin')->firstOrFail()->debeCambiarPassword())->toBeTrue();
});
