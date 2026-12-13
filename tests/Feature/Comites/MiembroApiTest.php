<?php

use App\Enums\Rol;
use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\RolComite;
use App\Models\User;
use Database\Factories\ComiteMiembroFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    ComiteMiembroFactory::asegurarRol(RolComite::COORDINADOR);
    ComiteMiembroFactory::asegurarRol(RolComite::MIEMBRO);
    $orgA = Organizacion::factory()->create();
    $orgB = Organizacion::factory()->create();
    $this->adminA = User::factory()->deOrganizacion($orgA)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->organizadorA = User::factory()->deOrganizacion($orgA)->conRol(Rol::Organizador)->create();
    $this->registroA = User::factory()->deOrganizacion($orgA)->conRol(Rol::RegistroEntrada)->create();
    $evento = Evento::factory()->deOrganizacion($orgA)->create();
    $cancelado = Evento::factory()->deOrganizacion($orgA)->enEstado(EstadoEvento::CANCELADO)->create();
    $this->comite = ComiteEvento::factory()->deEvento($evento)->create();
    $this->persona = Participante::factory()->deOrganizacion($orgA)->create(['nombres' => 'Ana', 'apellidos' => 'Paz']);
    $this->viejo = ComiteMiembro::factory()->deComite(ComiteEvento::factory()->deEvento($cancelado)->create())->create();
    $this->ajeno = ComiteEvento::factory()->deEvento(Evento::factory()->deOrganizacion($orgB)->create())->create();
    $this->deAjeno = ComiteMiembro::factory()->deComite($this->ajeno)->create();
    auth()->logout();
    Auth::forgetGuards();
    $this->base = "/api/comites/{$this->comite->getKey()}/miembros";
});

test('suma, lista, cambia el rol, quita y restaura', function () {
    Sanctum::actingAs($this->adminA);
    $datos = ['id_participante' => $this->persona->getKey(), 'id_rol_comite' => RolComite::MIEMBRO];

    $id = $this->postJson($this->base, $datos)->assertCreated()->assertJsonPath('data.nombre', 'Ana Paz')->assertJsonPath('data.rol', 'Miembro')->json('data.id_miembro');
    $claves = array_keys($this->getJson($this->base)->assertOk()->assertJsonCount(1, 'data')->json('data.0'));
    expect($claves)->not->toContain('created_by')->not->toContain('correo_electronico');
    $this->putJson("/api/miembros/{$id}", ['id_rol_comite' => RolComite::COORDINADOR])->assertOk()->assertJsonPath('data.rol', 'Coordinador');
    $this->deleteJson("/api/miembros/{$id}")->assertNoContent();
    $this->getJson("{$this->base}/papelera")->assertOk()->assertJsonCount(1, 'data');
    $this->postJson("/api/miembros/{$id}/restaurar")->assertOk()->assertJsonPath('data.deleted_at', null);
    $this->postJson("/api/miembros/{$id}/restaurar")->assertNotFound();
    $this->postJson($this->base, $datos)->assertUnprocessable()->assertJsonValidationErrors(['id_participante']);
    $this->postJson($this->base, [])->assertUnprocessable()->assertJsonValidationErrors(['id_participante', 'id_rol_comite']);
});

test('sin token 401, sin permiso 403, lo ajeno 404 y lo terminado 422', function () {
    $datos = ['id_participante' => $this->persona->getKey(), 'id_rol_comite' => RolComite::MIEMBRO];
    $this->getJson($this->base)->assertUnauthorized();

    Sanctum::actingAs($this->registroA);
    $this->getJson($this->base)->assertForbidden();
    $this->postJson($this->base, $datos)->assertForbidden();
    $this->deleteJson("/api/miembros/{$this->viejo->getKey()}")->assertForbidden();

    Sanctum::actingAs($this->adminA);
    $this->getJson("/api/comites/{$this->ajeno->getKey()}/miembros")->assertNotFound();
    $this->postJson("/api/comites/{$this->ajeno->getKey()}/miembros", $datos)->assertNotFound();
    $this->putJson("/api/miembros/{$this->deAjeno->getKey()}", ['id_rol_comite' => 1])->assertNotFound();
    $this->deleteJson("/api/miembros/{$this->deAjeno->getKey()}")->assertNotFound();
    $this->deleteJson("/api/miembros/{$this->viejo->getKey()}")->assertUnprocessable();
});

test('la papelera y restaurar son solo del Administrador', function () {
    Sanctum::actingAs($this->organizadorA);
    $id = $this->postJson($this->base, ['id_participante' => $this->persona->getKey(), 'id_rol_comite' => RolComite::MIEMBRO])->assertCreated()->json('data.id_miembro');
    $this->deleteJson("/api/miembros/{$id}")->assertNoContent();
    $this->getJson("{$this->base}/papelera")->assertForbidden();
    $this->postJson("/api/miembros/{$id}/restaurar")->assertForbidden();
});
