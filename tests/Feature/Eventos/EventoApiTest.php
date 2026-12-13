<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Sede;
use App\Models\TipoEvento;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/**
 * API de eventos. Se prueba con usuarios de organización (al Superadministrador `Gate::before` le concede
 * todo sin consultar a Spatie). El Superadministrador no tiene inquilino en la API: 409.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->superadmin);
    $this->orgA = Organizacion::factory()->create();
    // Lo que se prueba acá no es el límite del plan: se fija sin límite para no heredar el que sortee la fábrica.
    $this->orgA->plan->update(['max_eventos' => null]);
    $this->orgB = Organizacion::factory()->create();
    $this->adminA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->organizadorA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::Organizador)->create();
    $this->registroA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::RegistroEntrada)->create();
    foreach ([1 => 'Borrador', 2 => 'Abierto', 3 => 'Cerrado', 4 => 'Finalizado', 5 => 'Cancelado'] as $id => $nombre) {
        (new EstadoEvento)->forceFill(['id_estado_evento' => $id, 'nombre_estado_evento' => $nombre])->save();
    }
    $this->tipoA = TipoEvento::factory()->deOrganizacion($this->orgA)->create(['nombre_tipo_evento' => 'Retiro']);
    $this->tipoB = TipoEvento::factory()->deOrganizacion($this->orgB)->create();
    $this->salonA = Sede::factory()->deOrganizacion($this->orgA)->create(['nombre_sede' => 'Salón central']);
    $this->eventoA = Evento::factory()->deOrganizacion($this->orgA)->create([
        'nombre_evento' => 'Retiro anual', 'id_tipo_evento' => $this->tipoA->getKey(), 'id_sede' => $this->salonA->getKey(),
        'fecha_inicio' => '2027-03-10 08:00', 'fecha_fin' => '2027-03-12 17:00', 'costo' => '350.50',
    ]);
    $this->eventoB = Evento::factory()->deOrganizacion($this->orgB)->create(['nombre_evento' => 'Evento de B']);
    auth()->logout();
    Auth::forgetGuards();
});

function urlDeEvento(Evento $evento, string $sufijo = ''): string
{
    return '/api/eventos/'.$evento->getKey().$sufijo;
}

function cuerpoDeEvento(array $cambios = []): array
{
    return array_merge([
        'nombre_evento' => 'Congreso', 'id_tipo_evento' => test()->tipoA->getKey(),
        'fecha_inicio' => '2027-05-01 08:00', 'fecha_fin' => '2027-05-01 18:00', 'costo' => '0',
    ], $cambios);
}

test('sin token todo devuelve 401 y no escribe nada', function () {
    $this->getJson('/api/eventos')->assertUnauthorized();
    $this->postJson('/api/eventos', cuerpoDeEvento())->assertUnauthorized();
    $this->patchJson(urlDeEvento($this->eventoA, '/estado'), ['estado' => 2])->assertUnauthorized();
    $this->deleteJson(urlDeEvento($this->eventoA))->assertUnauthorized();

    expect(DB::table('eventos')->count())->toBe(2)->and(DB::table('eventos')->whereNotNull('deleted_at')->count())->toBe(0);
});

test('el Superadministrador no tiene organización en la API: 409', function () {
    Sanctum::actingAs($this->superadmin);

    $this->getJson('/api/eventos')->assertStatus(409);
    $this->postJson('/api/eventos', cuerpoDeEvento())->assertStatus(409);
});

test('lista y muestra solo los eventos de la organización, con sus nombres y sin auditoría', function () {
    Sanctum::actingAs($this->organizadorA);

    $this->getJson('/api/eventos')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.sede', 'Salón central');
    $datos = $this->getJson(urlDeEvento($this->eventoA))->assertOk()->json('data');

    expect(array_keys($datos))->toBe([
        'id_evento', 'id_organizacion', 'id_tipo_evento', 'tipo', 'tipo_eliminado', 'id_sede', 'sede', 'sede_eliminada', 'id_estado_evento', 'estado', 'nombre_evento',
        'descripcion', 'fecha_inicio', 'fecha_fin', 'cupo', 'costo', 'logo_url', 'created_at', 'updated_at', 'deleted_at',
    ])->and($datos)->toMatchArray(['tipo' => 'Retiro', 'estado' => 'Borrador', 'fecha_inicio' => '2027-03-10 08:00', 'costo' => '350.50', 'logo_url' => null]);
});

test('el listado no consulta la sede evento por evento', function () {
    $this->actingAs($this->superadmin);
    Evento::factory()->deOrganizacion($this->orgA)->count(3)->conSede()->create();
    auth()->logout();
    Sanctum::actingAs($this->adminA);
    DB::enableQueryLog();

    $this->getJson('/api/eventos')->assertOk()->assertJsonCount(4, 'data');

    expect(collect(DB::getQueryLog())->pluck('query')->filter(fn ($sql) => str_contains($sql, 'from `sedes`'))->count())->toBe(1);
});

test('filtra, pagina y los enlaces conservan los filtros', function () {
    Sanctum::actingAs($this->adminA);

    $this->getJson('/api/eventos?q=retiro&estado=1&tipo='.$this->tipoA->getKey().'&desde=2027-03-01&hasta=2027-03-31&per_page=10')
        ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('meta.total', 1)
        ->assertJsonPath('links.first', fn (string $enlace) => str_contains($enlace, 'q=retiro') && str_contains($enlace, 'per_page=10'));
    $this->getJson('/api/eventos?estado=2')->assertOk()->assertJsonCount(0, 'data');
    $this->getJson('/api/eventos?estado=9')->assertUnprocessable();
});

test('crea en la organización del token y en Borrador', function () {
    Sanctum::actingAs($this->organizadorA);

    $this->postJson('/api/eventos', cuerpoDeEvento(['id_organizacion' => $this->orgB->id_organizacion, 'id_estado_evento' => 2]))
        ->assertCreated()->assertJsonPath('data.id_organizacion', $this->orgA->id_organizacion)->assertJsonPath('data.estado', 'Borrador')
        ->assertJsonPath('data.costo', '0.00')->assertJsonPath('data.sede', null);
});

test('valida igual que la web', function () {
    Sanctum::actingAs($this->adminA);

    $this->postJson('/api/eventos', cuerpoDeEvento(['id_tipo_evento' => $this->tipoB->getKey(), 'fecha_fin' => '2027-04-30 08:00', 'cupo' => 0, 'costo' => -1]))
        ->assertUnprocessable()->assertJsonValidationErrors(['id_tipo_evento', 'fecha_fin', 'cupo', 'costo']);
});

test('el límite del plan responde 422', function () {
    $this->actingAs($this->superadmin);
    $this->orgA->plan->update(['max_eventos' => 1]);
    auth()->logout();
    Sanctum::actingAs($this->adminA);

    $this->postJson('/api/eventos', cuerpoDeEvento())->assertUnprocessable()->assertJsonValidationErrors('plan');
});

test('actualiza, y vaciar la sede con null la quita', function () {
    Sanctum::actingAs($this->adminA);

    $this->putJson(urlDeEvento($this->eventoA), cuerpoDeEvento(['id_sede' => null]))
        ->assertOk()->assertJsonPath('data.nombre_evento', 'Congreso')->assertJsonPath('data.sede', null);
});

test('cambia de estado siguiendo el ciclo, y lo que no se puede responde 422 con el motivo', function () {
    Sanctum::actingAs($this->organizadorA);

    $this->patchJson(urlDeEvento($this->eventoA, '/estado'), ['estado' => 4])->assertUnprocessable()->assertJsonPath('message', 'Un evento Borrador no puede pasar a Finalizado.');
    $this->patchJson(urlDeEvento($this->eventoA, '/estado'), ['estado' => 5])->assertOk()->assertJsonPath('data.estado', 'Cancelado');
    $this->putJson(urlDeEvento($this->eventoA), cuerpoDeEvento())->assertUnprocessable()->assertJsonPath('message', 'No se puede editar un evento Cancelado.');
});

test('eliminar, papelera y restaurar', function () {
    Sanctum::actingAs($this->adminA);

    $this->deleteJson(urlDeEvento($this->eventoA))->assertNoContent();
    $this->getJson('/api/eventos')->assertJsonCount(0, 'data');
    $this->getJson('/api/eventos/papelera')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.sede', 'Salón central');
    $this->postJson(urlDeEvento($this->eventoA, '/restaurar'))->assertOk()->assertJsonPath('data.deleted_at', null);
    $this->postJson(urlDeEvento($this->eventoA, '/restaurar'))->assertNotFound();
});

test('la sede en uso no se elimina: 422 con el motivo', function () {
    Sanctum::actingAs($this->adminA);

    $this->deleteJson('/api/sedes/'.$this->salonA->getKey())->assertUnprocessable()->assertJsonPath('message', fn (string $mensaje) => str_contains($mensaje, 'la usan 1 evento(s) sin terminar'));
});

test('los permisos por rol se aplican', function () {
    Sanctum::actingAs($this->registroA);
    $this->getJson('/api/eventos')->assertForbidden();
    $this->getJson(urlDeEvento($this->eventoA))->assertForbidden();
    $this->postJson('/api/eventos', cuerpoDeEvento())->assertForbidden();
    $this->putJson(urlDeEvento($this->eventoA), cuerpoDeEvento())->assertForbidden();
    $this->patchJson(urlDeEvento($this->eventoA, '/estado'), ['estado' => 2])->assertForbidden();
    $this->deleteJson(urlDeEvento($this->eventoA))->assertForbidden();

    Sanctum::actingAs($this->organizadorA);
    $this->getJson('/api/eventos/papelera')->assertForbidden();

    // Restaurar solo tiene sentido sobre algo borrado: el Organizador puede borrarlo, no recuperarlo.
    $this->deleteJson(urlDeEvento($this->eventoA))->assertNoContent();
    $this->postJson(urlDeEvento($this->eventoA, '/restaurar'))->assertForbidden();

    expect(DB::table('eventos')->where('id_evento', $this->eventoA->getKey())->value('deleted_at'))->not->toBeNull();
});

test('lo de otra organización es 404 en todo', function () {
    Sanctum::actingAs($this->adminA);

    $this->getJson(urlDeEvento($this->eventoB))->assertNotFound();
    $this->putJson(urlDeEvento($this->eventoB), cuerpoDeEvento())->assertNotFound();
    $this->patchJson(urlDeEvento($this->eventoB, '/estado'), ['estado' => 2])->assertNotFound();
    $this->deleteJson(urlDeEvento($this->eventoB))->assertNotFound();
    $this->postJson(urlDeEvento($this->eventoB, '/restaurar'))->assertNotFound();

    expect(DB::table('eventos')->where('id_evento', $this->eventoB->getKey())->value('nombre_evento'))->toBe('Evento de B');
});

test('un evento terminado sigue nombrando su sede y su tipo eliminados, y lo marca', function () {
    Sanctum::actingAs($this->adminA);
    $this->patchJson(urlDeEvento($this->eventoA, '/estado'), ['estado' => 5])->assertOk();
    $this->deleteJson('/api/sedes/'.$this->salonA->getKey())->assertNoContent();
    $this->deleteJson('/api/tipos-evento/'.$this->tipoA->getKey())->assertNoContent();

    $this->getJson(urlDeEvento($this->eventoA))->assertOk()
        ->assertJsonPath('data.sede', 'Salón central')->assertJsonPath('data.sede_eliminada', true)
        ->assertJsonPath('data.tipo', 'Retiro')->assertJsonPath('data.tipo_eliminado', true);
});
