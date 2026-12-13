<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\Sede;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/**
 * API de sedes. Se prueba con usuarios de organización (al Superadministrador `Gate::before` le concede
 * todo sin consultar a Spatie). El Superadministrador no tiene inquilino en la API: 409.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->superadmin);
    $this->orgA = Organizacion::factory()->create();
    $this->orgB = Organizacion::factory()->create();
    $this->adminA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->organizadorA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::Organizador)->create();
    $this->registroA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::RegistroEntrada)->create();
    $this->salonA = Sede::factory()->deOrganizacion($this->orgA)->conCoordenadas()->create(['nombre_sede' => 'Salón central']);
    $this->salonB = Sede::factory()->deOrganizacion($this->orgB)->create(['nombre_sede' => 'Salón de B']);
    auth()->logout();
    Auth::forgetGuards();
});

function urlDeSede(Sede $sede, string $sufijo = ''): string
{
    return '/api/sedes/'.$sede->getKey().$sufijo;
}

test('sin token todo devuelve 401 y no escribe nada', function () {
    $this->getJson('/api/sedes')->assertUnauthorized();
    $this->postJson('/api/sedes', ['nombre_sede' => 'X'])->assertUnauthorized();
    $this->putJson(urlDeSede($this->salonA), ['nombre_sede' => 'X'])->assertUnauthorized();
    $this->deleteJson(urlDeSede($this->salonA))->assertUnauthorized();

    expect(DB::table('sedes')->count())->toBe(2)->and(DB::table('sedes')->whereNotNull('deleted_at')->count())->toBe(0);
});

test('el Superadministrador no tiene organización en la API: 409', function () {
    Sanctum::actingAs($this->superadmin);

    $this->getJson('/api/sedes')->assertStatus(409);
    $this->postJson('/api/sedes', ['nombre_sede' => 'X'])->assertStatus(409);
});

test('lista y muestra solo las sedes de la organización, sin campos de auditoría', function () {
    Sanctum::actingAs($this->organizadorA);

    $this->getJson('/api/sedes')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nombre_sede', 'Salón central');

    $datos = $this->getJson(urlDeSede($this->salonA))->assertOk()->json('data');
    expect(array_keys($datos))->toBe(['id_sede', 'id_organizacion', 'nombre_sede', 'direccion', 'latitud', 'longitud', 'created_at', 'updated_at', 'deleted_at'])
        ->and($datos['latitud'])->toBe('14.081700')
        ->and($datos['longitud'])->toBe('-87.206800');
});

test('crea en la organización del token, aunque el cuerpo mande otra', function () {
    Sanctum::actingAs($this->adminA);

    $this->postJson('/api/sedes', ['nombre_sede' => 'Auditorio', 'latitud' => 14.0723, 'longitud' => -87.1921, 'id_organizacion' => $this->orgB->id_organizacion])
        ->assertCreated()->assertJsonPath('data.id_organizacion', $this->orgA->id_organizacion)->assertJsonPath('data.latitud', '14.072300');
});

/*
 * El caso que `required_with` solo no cubre: una clave en null y la otra ausente. Sin `present_with`,
 * la validación pasaría y el UPDATE chocaría con el CHECK (un 500 en vez de un 422).
 */
test('un PUT no puede dejar una sola coordenada', function (array $cambio, string $campo) {
    Sanctum::actingAs($this->adminA);

    $this->putJson(urlDeSede($this->salonA), ['nombre_sede' => 'Salón central'] + $cambio)->assertUnprocessable()->assertJsonValidationErrors($campo);

    $fila = DB::table('sedes')->where('id_sede', $this->salonA->getKey())->first();
    expect($fila->latitud)->toBe('14.081700')->and($fila->longitud)->toBe('-87.206800');
})->with([
    'solo latitud en null' => [['latitud' => null], 'longitud'],
    'solo longitud en null' => [['longitud' => null], 'latitud'],
    'solo latitud con valor' => [['latitud' => '15'], 'longitud'],
    'solo longitud con valor' => [['longitud' => '-88'], 'latitud'],
    'latitud en null y longitud con valor' => [['latitud' => null, 'longitud' => '-88'], 'latitud'],
]);

test('un PUT sin coordenadas las conserva y uno con las dos en null las quita', function () {
    Sanctum::actingAs($this->adminA);

    $this->putJson(urlDeSede($this->salonA), ['nombre_sede' => 'Renombrado'])->assertOk()->assertJsonPath('data.latitud', '14.081700');
    $this->putJson(urlDeSede($this->salonA), ['nombre_sede' => 'Renombrado', 'latitud' => null, 'longitud' => null])
        ->assertOk()->assertJsonPath('data.latitud', null)->assertJsonPath('data.longitud', null);
});

test('elimina, lista la papelera y restaura; restaurar una activa es 404', function () {
    Sanctum::actingAs($this->adminA);

    $this->deleteJson(urlDeSede($this->salonA))->assertNoContent();
    $this->getJson(urlDeSede($this->salonA))->assertNotFound();
    $this->getJson('/api/sedes/papelera')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id_sede', $this->salonA->getKey());

    $this->postJson(urlDeSede($this->salonA, '/restaurar'))->assertOk()->assertJsonPath('data.deleted_at', null);
    $this->postJson(urlDeSede($this->salonA, '/restaurar'))->assertNotFound();
});

test('el Organizador no elimina ni ve la papelera; Registro de entrada no puede nada', function () {
    Sanctum::actingAs($this->organizadorA);
    $this->deleteJson(urlDeSede($this->salonA))->assertForbidden();
    $this->getJson('/api/sedes/papelera')->assertForbidden();

    Sanctum::actingAs($this->registroA);
    $this->getJson('/api/sedes')->assertForbidden();
    $this->getJson(urlDeSede($this->salonA))->assertForbidden();
    $this->postJson('/api/sedes', ['nombre_sede' => 'X'])->assertForbidden();
    $this->putJson(urlDeSede($this->salonA), ['nombre_sede' => 'X'])->assertForbidden();
});

test('la sede de otra organización es 404 en todas las rutas', function () {
    Sanctum::actingAs($this->adminA);

    $this->getJson(urlDeSede($this->salonB))->assertNotFound();
    $this->putJson(urlDeSede($this->salonB), ['nombre_sede' => 'X'])->assertNotFound();
    $this->deleteJson(urlDeSede($this->salonB))->assertNotFound();
    $this->postJson(urlDeSede($this->salonB, '/restaurar'))->assertNotFound();

    expect(DB::table('sedes')->where('id_sede', $this->salonB->getKey())->value('nombre_sede'))->toBe('Salón de B');
});
