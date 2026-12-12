<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\TipoEvento;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/**
 * API de tipos de evento. Se prueba con usuarios de organización (al Superadministrador `Gate::before`
 * le concede todo sin consultar a Spatie). El Superadministrador no tiene inquilino en la API: 409.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->superadmin);
    $this->orgA = Organizacion::factory()->create(['nombre_organizacion' => 'Org A']);
    $this->orgB = Organizacion::factory()->create(['nombre_organizacion' => 'Org B']);
    $this->adminA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::AdministradorOrganizacion)->create(['username' => 'ana.a', 'password' => 'secreto-123']);
    $this->organizadorA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::Organizador)->create();
    $this->registroA = User::factory()->deOrganizacion($this->orgA)->conRol(Rol::RegistroEntrada)->create();
    $this->adminB = User::factory()->deOrganizacion($this->orgB)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->retiroA = TipoEvento::factory()->deOrganizacion($this->orgA)->create(['nombre_tipo_evento' => 'Retiro']);
    $this->retiroB = TipoEvento::factory()->deOrganizacion($this->orgB)->create(['nombre_tipo_evento' => 'Retiro de B']);
    auth()->logout();
    Auth::forgetGuards();
});

test('sin token todo devuelve 401 y no escribe nada', function () {
    $this->getJson('/api/tipos-evento')->assertUnauthorized();
    $this->postJson('/api/tipos-evento', ['nombre_tipo_evento' => 'X'])->assertUnauthorized();
    $this->deleteJson('/api/tipos-evento/'.$this->retiroA->getKey())->assertUnauthorized();
    expect(DB::table('catalogo_tipos_evento')->count())->toBe(2);
});

test('con el token real de POST /api/login el Administrador usa el recurso', function () {
    $token = $this->postJson('/api/login', ['username' => 'ana.a', 'password' => 'secreto-123'])->assertOk()->json('token');

    $this->withToken($token)->getJson('/api/tipos-evento')->assertOk()->assertJsonPath('data.0.nombre_tipo_evento', 'Retiro');
    $this->withToken($token)->postJson('/api/tipos-evento', ['nombre_tipo_evento' => 'Convención'])->assertCreated();
});

test('el Superadministrador no tiene organización en la API: 409 en todo', function () {
    Sanctum::actingAs($this->superadmin);

    $this->getJson('/api/tipos-evento')->assertStatus(409);
    $this->postJson('/api/tipos-evento', ['nombre_tipo_evento' => 'X'])->assertStatus(409);
    $this->getJson('/api/tipos-evento/papelera')->assertStatus(409);
    expect(DB::table('catalogo_tipos_evento')->count())->toBe(2);
});

test('el listado trae la forma del recurso, sin datos de auditoría y sin lo de otra organización', function () {
    Sanctum::actingAs($this->adminA);

    $this->getJson('/api/tipos-evento')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonStructure(['data' => [['id_tipo_evento', 'id_organizacion', 'nombre_tipo_evento', 'created_at', 'updated_at', 'deleted_at']], 'links', 'meta'])
        ->assertJsonMissingPath('data.0.created_by')->assertJsonMissingPath('data.0.updated_by')->assertJsonMissingPath('data.0.deleted_by')
        ->assertJsonPath('data.0.id_organizacion', $this->orgA->id_organizacion)
        ->assertJsonPath('meta.total', 1);
});

test('el listado acepta q, rango de fechas y per_page, y rechaza lo inválido con 422', function () {
    Sanctum::actingAs($this->adminA);
    $this->postJson('/api/tipos-evento', ['nombre_tipo_evento' => 'Capacitación'])->assertCreated();

    $this->getJson('/api/tipos-evento?q=capacit')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.nombre_tipo_evento', 'Capacitación');
    $this->getJson('/api/tipos-evento?q=0')->assertOk()->assertJsonPath('meta.total', 0);
    $this->getJson('/api/tipos-evento?desde=2999-01-01')->assertOk()->assertJsonPath('meta.total', 0);
    $this->getJson('/api/tipos-evento?per_page=10')->assertOk()->assertJsonPath('meta.per_page', 10);
    $this->getJson('/api/tipos-evento?per_page=7')->assertStatus(422)->assertJsonValidationErrors('per_page');
    $this->getJson('/api/tipos-evento?desde=2026-03-01&hasta=2026-02-01')->assertStatus(422)->assertJsonValidationErrors('hasta');
});

test('crear responde 201, fija la organización y al actor, y no acepta lo que no le toca', function () {
    Sanctum::actingAs($this->organizadorA);

    $this->postJson('/api/tipos-evento', [
        'nombre_tipo_evento' => 'Convención', 'id_organizacion' => $this->orgB->id_organizacion, 'created_by' => 999,
    ])->assertCreated()->assertJsonPath('data.nombre_tipo_evento', 'Convención')->assertJsonPath('data.id_organizacion', $this->orgA->id_organizacion);

    $fila = DB::table('catalogo_tipos_evento')->where('nombre_tipo_evento', 'Convención')->first();
    expect($fila->id_organizacion)->toBe($this->orgA->id_organizacion)->and($fila->created_by)->toBe($this->organizadorA->id);
});

test('crear valida: obligatorio, largo y unicidad con el mensaje de la papelera', function () {
    Sanctum::actingAs($this->adminA);

    $this->postJson('/api/tipos-evento', [])->assertStatus(422)->assertJsonValidationErrors('nombre_tipo_evento');
    $this->postJson('/api/tipos-evento', ['nombre_tipo_evento' => str_repeat('a', 81)])->assertStatus(422);
    $this->postJson('/api/tipos-evento', ['nombre_tipo_evento' => 'Retiro'])->assertStatus(422)
        ->assertJsonPath('errors.nombre_tipo_evento.0', 'Ya existe un tipo de evento con ese nombre en tu organización.');

    $this->deleteJson('/api/tipos-evento/'.$this->retiroA->getKey())->assertNoContent();
    $this->postJson('/api/tipos-evento', ['nombre_tipo_evento' => 'Retiro'])->assertStatus(422)
        ->assertJsonPath('errors.nombre_tipo_evento.0', 'Ya existe un tipo de evento con ese nombre en la papelera; restauralo en vez de crear otro.');
});

test('mostrar y editar devuelven el recurso; editar atribuye updated_by', function () {
    Sanctum::actingAs($this->organizadorA);

    $this->getJson('/api/tipos-evento/'.$this->retiroA->getKey())->assertOk()->assertJsonPath('data.nombre_tipo_evento', 'Retiro');
    $this->putJson('/api/tipos-evento/'.$this->retiroA->getKey(), ['nombre_tipo_evento' => 'Retiro espiritual'])
        ->assertOk()->assertJsonPath('data.nombre_tipo_evento', 'Retiro espiritual');
    $this->putJson('/api/tipos-evento/'.$this->retiroA->getKey(), ['nombre_tipo_evento' => 'Retiro espiritual'])->assertOk();

    expect(DB::table('catalogo_tipos_evento')->where('id_tipo_evento', $this->retiroA->getKey())->value('updated_by'))->toBe($this->organizadorA->id);
});

test('editar con id_organizacion en el cuerpo no mueve el registro a otra organización', function () {
    Sanctum::actingAs($this->organizadorA);

    $this->putJson('/api/tipos-evento/'.$this->retiroA->getKey(), ['nombre_tipo_evento' => 'Retiro renombrado', 'id_organizacion' => $this->orgB->id_organizacion])
        ->assertOk()->assertJsonPath('data.id_organizacion', $this->orgA->id_organizacion);

    $fila = DB::table('catalogo_tipos_evento')->where('id_tipo_evento', $this->retiroA->getKey())->first();
    expect($fila->id_organizacion)->toBe($this->orgA->id_organizacion)->and($fila->nombre_tipo_evento)->toBe('Retiro renombrado');
});

test('eliminar manda a la papelera con 204; solo el Administrador', function () {
    Sanctum::actingAs($this->organizadorA);
    $this->deleteJson('/api/tipos-evento/'.$this->retiroA->getKey())->assertForbidden();
    expect($this->retiroA->fresh()->trashed())->toBeFalse();

    Sanctum::actingAs($this->adminA);
    $this->deleteJson('/api/tipos-evento/'.$this->retiroA->getKey())->assertNoContent();

    expect(DB::table('catalogo_tipos_evento')->where('id_tipo_evento', $this->retiroA->getKey())->value('deleted_by'))->toBe($this->adminA->id);
    $this->getJson('/api/tipos-evento')->assertJsonPath('meta.total', 0);
    $this->getJson('/api/tipos-evento/papelera')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.nombre_tipo_evento', 'Retiro');
});

test('la papelera filtra por q y por fecha de eliminación; restaurar devuelve el tipo', function () {
    Sanctum::actingAs($this->adminA);
    $this->deleteJson('/api/tipos-evento/'.$this->retiroA->getKey())->assertNoContent();

    $this->getJson('/api/tipos-evento/papelera?q=zzz')->assertOk()->assertJsonPath('meta.total', 0);
    $this->getJson('/api/tipos-evento/papelera?desde=2999-01-01')->assertOk()->assertJsonPath('meta.total', 0);
    $this->getJson('/api/tipos-evento/papelera?desde='.now()->toDateString().'&hasta='.now()->toDateString())->assertOk()->assertJsonPath('meta.total', 1);

    $this->postJson('/api/tipos-evento/'.$this->retiroA->getKey().'/restaurar')->assertOk()->assertJsonPath('data.deleted_at', null);
    $this->getJson('/api/tipos-evento')->assertJsonPath('meta.total', 1);
});

test('restaurar uno que no está en la papelera es 404', function () {
    Sanctum::actingAs($this->adminA);

    $this->postJson('/api/tipos-evento/'.$this->retiroA->getKey().'/restaurar')->assertNotFound();
});

test('Registro de entrada: 403 en todo; el Organizador no ve la papelera ni restaura', function () {
    Sanctum::actingAs($this->registroA);
    $this->getJson('/api/tipos-evento')->assertForbidden();
    $this->getJson('/api/tipos-evento/'.$this->retiroA->getKey())->assertForbidden();
    $this->postJson('/api/tipos-evento', ['nombre_tipo_evento' => 'X'])->assertForbidden();
    $this->putJson('/api/tipos-evento/'.$this->retiroA->getKey(), ['nombre_tipo_evento' => 'X'])->assertForbidden();

    Sanctum::actingAs($this->organizadorA);
    $this->getJson('/api/tipos-evento/papelera')->assertForbidden();
    $this->postJson('/api/tipos-evento/'.$this->retiroA->getKey().'/restaurar')->assertForbidden();
});

test('lo de otra organización es 404 por la API, no 403, y no se modifica', function () {
    Sanctum::actingAs($this->adminA);
    $id = $this->retiroB->getKey();

    $this->getJson("/api/tipos-evento/$id")->assertNotFound();
    $this->putJson("/api/tipos-evento/$id", ['nombre_tipo_evento' => 'Robado'])->assertNotFound();
    $this->deleteJson("/api/tipos-evento/$id")->assertNotFound();
    $this->postJson("/api/tipos-evento/$id/restaurar")->assertNotFound();

    $fila = DB::table('catalogo_tipos_evento')->where('id_tipo_evento', $id)->first();
    expect($fila->nombre_tipo_evento)->toBe('Retiro de B')->and($fila->deleted_at)->toBeNull();
});

test('la papelera de A no muestra la de B, y B no restaura lo borrado de A', function () {
    Sanctum::actingAs($this->adminB);
    $this->deleteJson('/api/tipos-evento/'.$this->retiroB->getKey())->assertNoContent();

    Sanctum::actingAs($this->adminA);
    $this->getJson('/api/tipos-evento/papelera')->assertOk()->assertJsonPath('meta.total', 0);
    $this->postJson('/api/tipos-evento/'.$this->retiroB->getKey().'/restaurar')->assertNotFound();
});

test('ni un header ni un parámetro cambian la organización del token', function () {
    Sanctum::actingAs($this->adminA);

    $this->withHeaders(['X-Organizacion' => $this->orgB->id_organizacion])
        ->getJson('/api/tipos-evento?id_organizacion='.$this->orgB->id_organizacion)
        ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id_organizacion', $this->orgA->id_organizacion);
});

test('con la organización suspendida el token recibe 403 (la reactivación se prueba en OrganizacionActivaTest)', function () {
    $token = $this->postJson('/api/login', ['username' => 'ana.a', 'password' => 'secreto-123'])->assertOk()->json('token');
    DB::table('organizaciones')->where('id_organizacion', $this->orgA->id_organizacion)->update(['activa' => false]);

    $this->withToken($token)->getJson('/api/tipos-evento')->assertForbidden();
    $this->withToken($token)->postJson('/api/tipos-evento', ['nombre_tipo_evento' => 'X'])->assertForbidden();
    expect(DB::table('catalogo_tipos_evento')->count())->toBe(2);
});
