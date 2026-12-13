<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use Database\Factories\ParticipanteFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    $orgA = Organizacion::factory()->create();
    // Lo que se prueba acá no es el límite del plan: se fija sin límite para no heredar el que sortee la fábrica.
    $orgA->plan->update(['max_participantes' => null]);
    $orgB = Organizacion::factory()->create();
    ParticipanteFactory::asegurarSexo(1);
    $this->adminA = User::factory()->deOrganizacion($orgA)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->registroA = User::factory()->deOrganizacion($orgA)->conRol(Rol::RegistroEntrada)->create();
    $this->ana = Participante::factory()->deOrganizacion($orgA)->create(['nombres' => 'Ana', 'apellidos' => 'Paz']);
    $this->ajeno = Participante::factory()->deOrganizacion($orgB)->create(['apellidos' => 'Paz']);
    auth()->logout();
    Auth::forgetGuards();
    $this->url = '/api/participantes/'.$this->ana->getKey();
});

test('crea, lista, muestra, actualiza, elimina y restaura', function () {
    Sanctum::actingAs($this->adminA);
    $datos = ['nombres' => 'Luis', 'apellidos' => 'Mejía', 'id_sexo' => 1];

    $this->postJson('/api/participantes', $datos)->assertCreated()->assertJsonPath('data.sexo', 'Masculino')->assertJsonPath('data.edad', null);
    $this->getJson('/api/participantes')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.apellidos', 'Mejía');
    expect(array_keys($this->getJson($this->url)->assertOk()->json('data')))->not->toContain('created_by');
    $this->putJson($this->url, ['apellidos' => 'Paz López', 'nombres' => 'Ana', 'id_sexo' => 1])->assertOk()->assertJsonPath('data.apellidos', 'Paz López');
    $this->deleteJson($this->url)->assertNoContent();
    $this->getJson('/api/participantes/papelera')->assertOk()->assertJsonCount(1, 'data');
    $this->postJson($this->url.'/restaurar')->assertOk()->assertJsonPath('data.deleted_at', null);
    $this->postJson('/api/participantes', [])->assertUnprocessable()->assertJsonValidationErrors(['nombres', 'apellidos', 'id_sexo']);
});

test('Registro de entrada solo busca; sin token 401 y lo ajeno 404', function () {
    $this->getJson('/api/participantes')->assertUnauthorized();

    Sanctum::actingAs($this->registroA);
    $this->getJson('/api/participantes/buscar?q=paz')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.nombres', 'Ana');
    $this->getJson($this->url)->assertForbidden();
    $this->deleteJson($this->url)->assertForbidden();

    Sanctum::actingAs($this->adminA);
    $this->getJson('/api/participantes/'.$this->ajeno->getKey())->assertNotFound();
});

test('la papelera y restaurar son solo del Administrador, y restaurar lo activo es 404', function () {
    $organizador = User::factory()->deOrganizacion($this->adminA->organizacion)->conRol(Rol::Organizador)->create();
    Sanctum::actingAs($organizador);
    $this->deleteJson($this->url)->assertForbidden();
    Sanctum::actingAs($this->adminA);
    $this->postJson($this->url.'/restaurar')->assertNotFound();
    $this->deleteJson($this->url)->assertNoContent();

    foreach ([$organizador, $this->registroA] as $usuario) {
        Sanctum::actingAs($usuario);
        $this->getJson('/api/participantes/papelera')->assertForbidden();
        $this->postJson($this->url.'/restaurar')->assertForbidden();
    }

    expect(Participante::withTrashed()->withoutGlobalScopes()->find($this->ana->getKey())->trashed())->toBeTrue();
});

test('el Superadministrador no tiene organización en la API: 409', function () {
    Sanctum::actingAs(User::whereNull('id_organizacion')->first());

    $this->getJson('/api/participantes')->assertStatus(409);
    $this->postJson('/api/participantes', ['nombres' => 'X'])->assertStatus(409);
});
