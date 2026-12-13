<?php

use App\Enums\Rol;
use App\Models\ContactoEmergencia;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    $orgA = Organizacion::factory()->create();
    $orgB = Organizacion::factory()->create();
    $this->adminA = User::factory()->deOrganizacion($orgA)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->organizadorA = User::factory()->deOrganizacion($orgA)->conRol(Rol::Organizador)->create();
    $this->registroA = User::factory()->deOrganizacion($orgA)->conRol(Rol::RegistroEntrada)->create();
    $this->ana = Participante::factory()->deOrganizacion($orgA)->create();
    $this->ajeno = Participante::factory()->deOrganizacion($orgB)->create();
    $this->rosa = ContactoEmergencia::factory()->deParticipante($this->ana)->create(['nombre_contacto' => 'Rosa']);
    $this->deB = ContactoEmergencia::factory()->deParticipante($this->ajeno)->create(['nombre_contacto' => 'Ajeno']);
    auth()->logout();
    Auth::forgetGuards();
    $this->url = "/api/participantes/{$this->ana->getKey()}/contactos";
    $this->uno = '/api/contactos/'.$this->rosa->getKey();
});

test('crea, lista, muestra, actualiza, elimina y restaura', function () {
    Sanctum::actingAs($this->adminA);
    $datos = ['nombre_contacto' => 'Pedro', 'telefono' => '9000-2222', 'id_participante' => $this->ajeno->getKey()];

    $id = $this->postJson($this->url, $datos)->assertCreated()->assertJsonPath('data.id_participante', $this->ana->getKey())->json('data.id_contacto');
    $respuesta = $this->getJson($this->url)->assertOk()->assertJsonCount(2, 'data');
    expect(array_keys($respuesta->json('data.0')))->toBe(['id_contacto', 'id_participante', 'nombre_contacto', 'parentesco', 'telefono', 'created_at', 'updated_at', 'deleted_at']);
    $this->getJson("/api/contactos/{$id}")->assertOk()->assertJsonPath('data.nombre_contacto', 'Pedro');
    $this->putJson("/api/contactos/{$id}", ['nombre_contacto' => 'Pedro Paz', 'telefono' => '1'])->assertOk()->assertJsonPath('data.nombre_contacto', 'Pedro Paz');
    $this->putJson("/api/contactos/{$id}", ['nombre_contacto' => 'Sin teléfono'])->assertUnprocessable()->assertJsonValidationErrors('telefono');
    $this->postJson("/api/contactos/{$id}/restaurar")->assertNotFound();
    $this->deleteJson("/api/contactos/{$id}")->assertNoContent();
    $this->getJson($this->url.'/papelera')->assertOk()->assertJsonCount(1, 'data');
    $this->postJson("/api/contactos/{$id}/restaurar")->assertOk()->assertJsonPath('data.deleted_at', null);
});

test('la papelera y restaurar son solo del Administrador', function () {
    Sanctum::actingAs($this->organizadorA);
    $this->deleteJson($this->uno)->assertNoContent();

    $this->getJson($this->url.'/papelera')->assertForbidden();
    $this->postJson($this->uno.'/restaurar')->assertForbidden();
});

test('Registro de entrada no ve ni toca contactos', function () {
    Sanctum::actingAs($this->registroA);
    $datos = ['nombre_contacto' => 'X', 'telefono' => '1'];

    $this->getJson($this->url)->assertForbidden();
    $this->postJson($this->url, $datos)->assertForbidden();
    $this->getJson($this->uno)->assertForbidden();
    $this->putJson($this->uno, $datos)->assertForbidden();
    $this->deleteJson($this->uno)->assertForbidden();
});

test('lo de otra organización es 404 por cualquier ruta', function () {
    Sanctum::actingAs($this->adminA);
    $deB = '/api/contactos/'.$this->deB->getKey();
    $datos = ['nombre_contacto' => 'X', 'telefono' => '1'];

    $this->getJson("/api/participantes/{$this->ajeno->getKey()}/contactos")->assertNotFound();
    $this->postJson("/api/participantes/{$this->ajeno->getKey()}/contactos", $datos)->assertNotFound();
    $this->getJson($deB)->assertNotFound();
    $this->putJson($deB, $datos)->assertNotFound();
    $this->deleteJson($deB)->assertNotFound();
    $this->postJson($deB.'/restaurar')->assertNotFound();
});

test('sin token 401 y sin organización 409', function () {
    $this->getJson($this->url)->assertUnauthorized();

    Sanctum::actingAs(User::whereNull('id_organizacion')->first());
    $this->getJson($this->url)->assertStatus(409);
    $this->getJson($this->uno)->assertStatus(409);
});
