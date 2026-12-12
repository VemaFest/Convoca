<?php

use App\Models\Organizacion;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

/**
 * La administración de la plataforma (planes, tarifas y organizaciones) es del
 * Superadministrador. Un usuario de organización no puede ni verla ni escribirla,
 * ni por la interfaz ni por la API (CLAUDE.md §3.1). Son las pruebas de
 * denegación que se difirieron desde `planes` hasta que existió
 * `users.id_organizacion`.
 *
 * La rama «el Administrador de organización edita su propia organización»
 * (RF-M0-10) entra con los roles; hasta entonces ningún usuario de organización
 * puede nada de esto.
 */
beforeEach(function () {
    $this->superadmin = User::factory()->superadministrador()->create();
    $this->actingAs($this->superadmin);

    $this->tarifa = PlanTarifa::factory()->modalidad(2)->create();
    $this->plan = $this->tarifa->plan;
    $this->organizacion = Organizacion::factory()->deTarifa($this->tarifa)->create(['slug' => 'central']);
    $this->borrada = Organizacion::factory()->deTarifa($this->tarifa)->create(['slug' => 'borrada']);
    $this->borrada->delete();

    // Un usuario de otra organización, no de la de arriba.
    $this->intruso = User::factory()->deOrganizacion($this->organizacion)->create();
});

/**
 * @return array<string, array{0: string, 1: string}> método y URL de la interfaz web
 */
function rutasWebDeLaPlataforma(Plan $plan, PlanTarifa $tarifa, Organizacion $organizacion, Organizacion $borrada): array
{
    $p = $plan->id_plan;
    $t = $tarifa->id_tarifa;
    $o = $organizacion->id_organizacion;

    return [
        ['GET', '/planes'], ['GET', '/planes/papelera'], ['GET', '/planes/create'], ['POST', '/planes'],
        ['GET', "/planes/$p"], ['GET', "/planes/$p/edit"], ['PUT', "/planes/$p"], ['GET', "/planes/$p/eliminar"],
        ['DELETE', "/planes/$p"], ['POST', "/planes/$p/restaurar"],
        ['GET', "/planes/$p/tarifas"], ['GET', "/planes/$p/tarifas/papelera"], ['GET', "/planes/$p/tarifas/create"],
        ['POST', "/planes/$p/tarifas"], ['GET', "/planes/$p/tarifas/$t/edit"], ['PUT', "/planes/$p/tarifas/$t"],
        ['GET', "/planes/$p/tarifas/$t/eliminar"], ['DELETE', "/planes/$p/tarifas/$t"], ['POST', "/planes/$p/tarifas/$t/restaurar"],
        ['GET', '/organizaciones'], ['GET', '/organizaciones/papelera'], ['GET', '/organizaciones/create'], ['POST', '/organizaciones'],
        ['GET', "/organizaciones/$o/edit"], ['PUT', "/organizaciones/$o"], ['GET', "/organizaciones/$o/eliminar"],
        ['DELETE', "/organizaciones/$o"], ['GET', "/organizaciones/$o/suspender"], ['PATCH', "/organizaciones/$o/estado"],
        ['POST', "/organizaciones/{$borrada->id_organizacion}/restaurar"],
    ];
}

/**
 * @return array<int, array{0: string, 1: string}> método y URL de la API
 */
function rutasApiDeLaPlataforma(Plan $plan, PlanTarifa $tarifa, Organizacion $organizacion, Organizacion $borrada): array
{
    $p = $plan->id_plan;
    $t = $tarifa->id_tarifa;
    $o = $organizacion->id_organizacion;

    return [
        ['GET', '/api/planes'], ['GET', '/api/planes/papelera'], ['GET', "/api/planes/$p"], ['POST', '/api/planes'],
        ['PUT', "/api/planes/$p"], ['DELETE', "/api/planes/$p"], ['POST', "/api/planes/$p/restaurar"],
        ['GET', "/api/planes/$p/tarifas"], ['GET', "/api/planes/$p/tarifas/papelera"], ['GET', "/api/planes/$p/tarifas/$t"],
        ['POST', "/api/planes/$p/tarifas"], ['PUT', "/api/planes/$p/tarifas/$t"], ['DELETE', "/api/planes/$p/tarifas/$t"],
        ['POST', "/api/planes/$p/tarifas/$t/restaurar"],
        ['GET', '/api/organizaciones'], ['GET', '/api/organizaciones/papelera'], ['GET', "/api/organizaciones/$o"],
        ['POST', '/api/organizaciones'], ['PUT', "/api/organizaciones/$o"], ['PATCH', "/api/organizaciones/$o/estado"],
        ['DELETE', "/api/organizaciones/$o"], ['POST', "/api/organizaciones/{$borrada->id_organizacion}/restaurar"],
    ];
}

function instantaneaDeLaPlataforma(): array
{
    return [
        'planes' => Plan::withTrashed()->orderBy('id_plan')->get(['id_plan', 'nombre_plan', 'deleted_at', 'updated_by'])->toArray(),
        'tarifas' => PlanTarifa::withTrashed()->orderBy('id_tarifa')->get(['id_tarifa', 'precio', 'deleted_at', 'updated_by'])->toArray(),
        'organizaciones' => Organizacion::withTrashed()->orderBy('id_organizacion')->get(['id_organizacion', 'nombre_organizacion', 'activa', 'deleted_at', 'updated_by'])->toArray(),
    ];
}

test('un usuario de organización recibe 403 en cada pantalla y acción web de la plataforma', function () {
    $antes = instantaneaDeLaPlataforma();
    $this->actingAs($this->intruso);

    foreach (rutasWebDeLaPlataforma($this->plan, $this->tarifa, $this->organizacion, $this->borrada) as [$metodo, $url]) {
        $respuesta = $this->call($metodo, $url, ['nombre_plan' => 'X', 'nombre_organizacion' => 'X', 'activa' => 0, 'precio' => 1]);

        $this->assertSame(403, $respuesta->getStatusCode(), "$metodo $url debería dar 403");
    }

    expect(instantaneaDeLaPlataforma())->toBe($antes);
});

test('un usuario de organización recibe 403 en cada ruta de la API de la plataforma', function () {
    $antes = instantaneaDeLaPlataforma();
    Sanctum::actingAs($this->intruso);

    foreach (rutasApiDeLaPlataforma($this->plan, $this->tarifa, $this->organizacion, $this->borrada) as [$metodo, $url]) {
        $respuesta = $this->json($metodo, $url, ['nombre_plan' => 'X', 'nombre_organizacion' => 'X', 'activa' => false, 'precio' => 1]);

        $this->assertSame(403, $respuesta->getStatusCode(), "$metodo $url debería dar 403");
    }

    expect(instantaneaDeLaPlataforma())->toBe($antes);
});

test('con el token real de un usuario de organización, la API también da 403', function () {
    $this->intruso->forceFill(['password' => 'secreto-123'])->save();
    auth()->logout();
    $token = $this->postJson('/api/login', ['username' => $this->intruso->username, 'password' => 'secreto-123'])->assertOk()->json('token');

    foreach (['/api/planes', '/api/organizaciones', "/api/planes/{$this->plan->id_plan}/tarifas"] as $url) {
        $this->withToken($token)->getJson($url)->assertForbidden();
    }
});

test('el Superadministrador sigue entrando a todo', function () {
    foreach (['/planes', '/organizaciones', "/planes/{$this->plan->id_plan}/tarifas"] as $url) {
        $this->actingAs($this->superadmin)->get($url)->assertOk();
    }

    Sanctum::actingAs($this->superadmin);
    $this->getJson('/api/organizaciones')->assertOk();
});

test('el riel de un usuario de organización no ofrece Planes ni Organizaciones', function () {
    $this->actingAs($this->intruso)->get(route('inicio'))
        ->assertOk()
        ->assertDontSee('data-tip="Planes"', false)
        ->assertDontSee('data-tip="Organizaciones"', false);

    $this->actingAs($this->superadmin)->get(route('inicio'))
        ->assertSee('data-tip="Planes"', false)
        ->assertSee('data-tip="Organizaciones"', false);
});

test('un usuario sin organización es Superadministrador y uno con organización no', function () {
    expect($this->superadmin->esSuperadministrador())->toBeTrue()
        ->and($this->intruso->esSuperadministrador())->toBeFalse()
        ->and($this->intruso->organizacion->id_organizacion)->toBe($this->organizacion->id_organizacion);
});

test('la factory crea usuarios de organización por omisión, con su propia organización', function () {
    $usuario = User::factory()->create();

    expect($usuario->id_organizacion)->not->toBeNull()->and($usuario->esSuperadministrador())->toBeFalse();
});

test('la columna id_organizacion no se asigna en masa', function () {
    $usuario = new User(['name' => 'X', 'username' => 'x', 'password' => 'p', 'id_organizacion' => 5]);

    expect($usuario->id_organizacion)->toBeNull();
});
