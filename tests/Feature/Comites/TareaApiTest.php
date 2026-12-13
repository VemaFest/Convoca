<?php

use App\Enums\Rol;
use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\RolComite;
use App\Models\TareaComite;
use App\Models\User;
use Database\Factories\ComiteMiembroFactory;
use Database\Factories\TareaComiteFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    ComiteMiembroFactory::asegurarRol(RolComite::MIEMBRO);
    foreach ([1, 2, 3, 4] as $estado) {
        TareaComiteFactory::asegurarEstado($estado);
    }
    $org = Organizacion::factory()->create();
    $this->adminA = User::factory()->deOrganizacion($org)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->organizadorA = User::factory()->deOrganizacion($org)->conRol(Rol::Organizador)->create();
    $this->registroA = User::factory()->deOrganizacion($org)->conRol(Rol::RegistroEntrada)->create();
    $this->comite = ComiteEvento::factory()->deEvento(Evento::factory()->deOrganizacion($org)->create())->create(['nombre_comite' => 'Logística']);
    $persona = Participante::factory()->deOrganizacion($org)->create(['nombres' => 'Ana', 'apellidos' => 'Paz']);
    $this->miembro = ComiteMiembro::factory()->deComite($this->comite)->deParticipante($persona)->create();
    $this->ana = User::factory()->deOrganizacion($org)->conRol(Rol::Participante)->create();
    $this->ana->id_participante = $persona->getKey();
    $this->ana->save();
    $this->ajeno = ComiteEvento::factory()->deEvento(Evento::factory()->deOrganizacion(Organizacion::factory()->create())->create())->create();
    $this->deAjeno = TareaComite::factory()->deComite($this->ajeno)->create();
    auth()->logout();
    Auth::forgetGuards();
    $this->base = "/api/comites/{$this->comite->getKey()}/tareas";
});

test('crea, lista, ve, edita, cambia el estado, elimina y restaura', function () {
    Sanctum::actingAs($this->adminA);
    $datos = ['titulo' => 'Sillas', 'fecha_limite' => '2027-03-01', 'id_miembro' => $this->miembro->getKey()];

    $id = $this->postJson($this->base, $datos)->assertCreated()->assertJsonPath('data.responsable', 'Ana Paz')->assertJsonPath('data.estado', 'Pendiente')->json('data.id_tarea');
    $claves = array_keys($this->getJson($this->base)->assertOk()->assertJsonCount(1, 'data')->json('data.0'));
    expect($claves)->not->toContain('created_by')->not->toContain('deleted_by');
    $this->getJson("/api/tareas/{$id}")->assertOk()->assertJsonPath('data.comite', 'Logística')->assertJsonPath('data.vencida', false);
    $this->putJson("/api/tareas/{$id}", ['titulo' => 'Sonido', 'id_miembro' => null])->assertOk()->assertJsonPath('data.titulo', 'Sonido')->assertJsonPath('data.responsable', null);
    $this->patchJson("/api/tareas/{$id}/estado", ['id_estado_tarea' => 2])->assertOk()->assertJsonPath('data.estado', 'En proceso');
    $this->patchJson("/api/tareas/{$id}/estado", ['id_estado_tarea' => 1])->assertUnprocessable();
    $this->patchJson("/api/tareas/{$id}/estado", [])->assertUnprocessable()->assertJsonValidationErrors(['id_estado_tarea']);
    $this->deleteJson("/api/tareas/{$id}")->assertNoContent();
    $this->getJson("{$this->base}/papelera")->assertOk()->assertJsonCount(1, 'data');
    $this->postJson("/api/tareas/{$id}/restaurar")->assertOk()->assertJsonPath('data.deleted_at', null);
    $this->postJson("/api/tareas/{$id}/restaurar")->assertNotFound();
    $this->postJson($this->base, [])->assertUnprocessable()->assertJsonValidationErrors(['titulo']);
});

test('el responsable ve sus tareas y solo les cambia el estado', function () {
    Sanctum::actingAs($this->adminA);
    $propia = $this->postJson($this->base, ['titulo' => 'Mía', 'id_miembro' => $this->miembro->getKey()])->json('data.id_tarea');
    $otra = $this->postJson($this->base, ['titulo' => 'De nadie'])->json('data.id_tarea');

    Sanctum::actingAs($this->ana);
    $this->getJson('/api/mis-tareas')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.titulo', 'Mía');
    $this->patchJson("/api/tareas/{$propia}/estado", ['id_estado_tarea' => 2])->assertOk();
    $this->patchJson("/api/tareas/{$otra}/estado", ['id_estado_tarea' => 2])->assertForbidden();
    $this->getJson("/api/tareas/{$propia}")->assertForbidden();
    $this->getJson($this->base)->assertForbidden();
    $this->deleteJson("/api/tareas/{$propia}")->assertForbidden();
});

test('sin token 401, sin permiso 403 y lo ajeno 404', function () {
    $this->getJson($this->base)->assertUnauthorized();
    $this->getJson('/api/mis-tareas')->assertUnauthorized();

    Sanctum::actingAs($this->registroA);
    $this->getJson($this->base)->assertForbidden();
    $this->getJson('/api/mis-tareas')->assertForbidden();
    $this->postJson($this->base, ['titulo' => 'X'])->assertForbidden();

    Sanctum::actingAs($this->adminA);
    $id = $this->deAjeno->getKey();
    $this->getJson("/api/comites/{$this->ajeno->getKey()}/tareas")->assertNotFound();
    $this->getJson("/api/tareas/{$id}")->assertNotFound();
    $this->putJson("/api/tareas/{$id}", ['titulo' => 'X'])->assertNotFound();
    $this->patchJson("/api/tareas/{$id}/estado", ['id_estado_tarea' => 2])->assertNotFound();
    $this->deleteJson("/api/tareas/{$id}")->assertNotFound();
});

test('la papelera y restaurar son solo del Administrador', function () {
    Sanctum::actingAs($this->organizadorA);
    $id = $this->postJson($this->base, ['titulo' => 'X'])->assertCreated()->json('data.id_tarea');
    $this->deleteJson("/api/tareas/{$id}")->assertNoContent();
    $this->getJson("{$this->base}/papelera")->assertForbidden();
    $this->postJson("/api/tareas/{$id}/restaurar")->assertForbidden();
});
