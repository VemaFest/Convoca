<?php

use App\Enums\Rol;
use App\Models\ComiteEvento;
use App\Models\EstadoEvento;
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
    $this->organizadorA = User::factory()->deOrganizacion($orgA)->conRol(Rol::Organizador)->create();
    $this->registroA = User::factory()->deOrganizacion($orgA)->conRol(Rol::RegistroEntrada)->create();
    $this->evento = Evento::factory()->deOrganizacion($orgA)->create();
    $cancelado = Evento::factory()->deOrganizacion($orgA)->enEstado(EstadoEvento::CANCELADO)->create();
    $this->comite = ComiteEvento::factory()->deEvento($this->evento)->create(['nombre_comite' => 'Logística']);
    $this->viejo = ComiteEvento::factory()->deEvento($cancelado)->create();
    $this->ajeno = ComiteEvento::factory()->deEvento(Evento::factory()->deOrganizacion($orgB)->create())->create();
    auth()->logout();
    Auth::forgetGuards();
    $this->base = "/api/eventos/{$this->evento->getKey()}/comites";
});

test('crea, lista, muestra, actualiza, elimina y restaura', function () {
    Sanctum::actingAs($this->adminA);

    $id = $this->postJson($this->base, ['nombre_comite' => 'Alabanza'])->assertCreated()->assertJsonPath('data.id_evento', $this->evento->getKey())->json('data.id_comite');
    $this->getJson($this->base)->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.nombre_comite', 'Logística');
    expect(array_keys($this->getJson("/api/comites/{$id}")->assertOk()->json('data')))->not->toContain('created_by');
    $this->putJson("/api/comites/{$id}", ['nombre_comite' => 'Música'])->assertOk()->assertJsonPath('data.nombre_comite', 'Música');
    $this->deleteJson("/api/comites/{$id}")->assertNoContent();
    $this->getJson("{$this->base}/papelera")->assertOk()->assertJsonCount(1, 'data');
    $this->postJson("/api/comites/{$id}/restaurar")->assertOk()->assertJsonPath('data.deleted_at', null);
    $this->postJson("/api/comites/{$id}/restaurar")->assertNotFound();
    $this->postJson($this->base, ['nombre_comite' => 'Logística'])->assertUnprocessable()->assertJsonValidationErrors(['nombre_comite']);
});

test('sin token 401, sin permiso 403, lo ajeno 404 y lo terminado 422', function () {
    $url = "/api/comites/{$this->comite->getKey()}";
    $this->getJson($this->base)->assertUnauthorized();
    $this->getJson($url)->assertUnauthorized();

    Sanctum::actingAs($this->registroA);
    $this->getJson($this->base)->assertForbidden();
    $this->getJson($url)->assertForbidden();
    $this->deleteJson($url)->assertForbidden();

    Sanctum::actingAs($this->adminA);
    $ajeno = "/api/comites/{$this->ajeno->getKey()}";
    $this->getJson($ajeno)->assertNotFound();
    $this->putJson($ajeno, ['nombre_comite' => 'X'])->assertNotFound();
    $this->deleteJson($ajeno)->assertNotFound();
    $this->putJson("/api/comites/{$this->viejo->getKey()}", ['nombre_comite' => 'X'])->assertUnprocessable();
});

test('la papelera y restaurar son solo del Administrador', function () {
    $url = "/api/comites/{$this->comite->getKey()}";
    Sanctum::actingAs($this->organizadorA);
    $this->deleteJson($url)->assertNoContent();
    $this->getJson("{$this->base}/papelera")->assertForbidden();
    $this->postJson("{$url}/restaurar")->assertForbidden();
});
