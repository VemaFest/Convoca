<?php

use App\Enums\Rol;
use App\Models\ActividadEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    $orgA = Organizacion::factory()->create();
    $orgB = Organizacion::factory()->create();
    $this->adminA = User::factory()->deOrganizacion($orgA)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->registroA = User::factory()->deOrganizacion($orgA)->conRol(Rol::RegistroEntrada)->create();
    $this->evento = Evento::factory()->deOrganizacion($orgA)->create(['fecha_inicio' => '2027-03-10 08:00', 'fecha_fin' => '2027-03-10 18:00']);
    $this->ajeno = Evento::factory()->deOrganizacion($orgB)->create();
    $this->actividad = ActividadEvento::factory()->deEvento($this->evento)->create(['titulo' => 'Apertura']);
    auth()->logout();
    Auth::forgetGuards();
    $this->base = "/api/eventos/{$this->evento->getKey()}/actividades";
});

test('crea, lista, muestra, actualiza, elimina y restaura', function () {
    Sanctum::actingAs($this->adminA);
    $datos = ['titulo' => 'Cena', 'fecha_hora_inicio' => '2027-03-10 19:00', 'fecha_hora_fin' => '2027-03-10 20:00'];

    $id = $this->postJson($this->base, $datos)->assertCreated()->assertJsonPath('data.fuera_del_evento', true)->json('data.id_actividad');
    $this->getJson($this->base)->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.titulo', 'Apertura');
    expect(array_keys($this->getJson("{$this->base}/{$id}")->assertOk()->json('data')))->not->toContain('created_by');
    $this->putJson("{$this->base}/{$id}", ['titulo' => 'Cena final'] + $datos)->assertOk()->assertJsonPath('data.titulo', 'Cena final');
    $this->deleteJson("{$this->base}/{$id}")->assertNoContent();
    $this->getJson("{$this->base}/papelera")->assertOk()->assertJsonCount(1, 'data');
    $this->postJson("{$this->base}/{$id}/restaurar")->assertOk()->assertJsonPath('data.deleted_at', null);
    $this->postJson($this->base, [])->assertUnprocessable()->assertJsonValidationErrors(['titulo', 'fecha_hora_inicio', 'fecha_hora_fin']);
});

test('sin token 401, sin permiso 403 y lo ajeno 404', function () {
    $this->getJson($this->base)->assertUnauthorized();

    Sanctum::actingAs($this->registroA);
    $this->getJson($this->base)->assertForbidden();
    $this->getJson("{$this->base}/{$this->actividad->getKey()}")->assertForbidden();
    $this->deleteJson("{$this->base}/{$this->actividad->getKey()}")->assertForbidden();

    Sanctum::actingAs($this->adminA);
    $this->getJson("/api/eventos/{$this->ajeno->getKey()}/actividades")->assertNotFound();
});

test('la papelera y restaurar son solo del Administrador', function () {
    $organizador = User::factory()->deOrganizacion($this->adminA->organizacion)->conRol(Rol::Organizador)->create();
    $url = "{$this->base}/{$this->actividad->getKey()}";
    Sanctum::actingAs($this->adminA);
    $this->postJson("{$url}/restaurar")->assertNotFound();
    $this->deleteJson($url)->assertNoContent();

    Sanctum::actingAs($organizador);
    $this->getJson("{$this->base}/papelera")->assertForbidden();
    $this->postJson("{$url}/restaurar")->assertForbidden();
});

test('la actividad de otro evento de la organización es 404, y sin organización 409', function () {
    $this->actingAs($this->adminA);
    $otro = Evento::factory()->deOrganizacion($this->adminA->organizacion)->create();
    $deOtro = ActividadEvento::factory()->deEvento($otro)->create();
    auth()->logout();
    Auth::forgetGuards();

    Sanctum::actingAs($this->adminA);
    $this->getJson("{$this->base}/{$deOtro->getKey()}")->assertNotFound();
    $this->deleteJson("{$this->base}/{$deOtro->getKey()}")->assertNotFound();

    Sanctum::actingAs(User::whereNull('id_organizacion')->first());
    $this->getJson($this->base)->assertStatus(409);
});
