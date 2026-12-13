<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use Database\Factories\InscripcionFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    foreach ([1, 2, 3, 4] as $estado) {
        InscripcionFactory::asegurarEstado($estado);
    }
    $orgA = Organizacion::factory()->create();
    $orgB = Organizacion::factory()->create();
    $this->admin = User::factory()->deOrganizacion($orgA)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->registro = User::factory()->deOrganizacion($orgA)->conRol(Rol::RegistroEntrada)->create();
    $this->evento = Evento::factory()->deOrganizacion($orgA)->enEstado(EstadoEvento::ABIERTO)->create(['cupo' => 1, 'costo' => 500]);
    $this->eventoB = Evento::factory()->deOrganizacion($orgB)->enEstado(EstadoEvento::ABIERTO)->create();
    $this->ana = Participante::factory()->deOrganizacion($orgA)->create(['nombres' => 'Ana', 'apellidos' => 'Paz']);
    $this->beto = Participante::factory()->deOrganizacion($orgA)->create(['nombres' => 'Beto', 'apellidos' => 'Ríos']);
    $this->ajeno = Participante::factory()->deOrganizacion($orgB)->create();
    $this->ajena = Inscripcion::factory()->deEvento($this->eventoB)->deParticipante($this->ajeno)->create();
    Sanctum::actingAs($this->admin);
    $this->crear = fn (Participante $p) => $this->postJson('/api/inscripciones', ['id_evento' => $this->evento->getKey(), 'id_participante' => $p->getKey()]);
});

it('crea, muestra, da el saldo y lista, sin auditoría ni el token del gafete', function () {
    $id = ($this->crear)($this->ana)->assertCreated()
        ->assertJsonPath('data.monto', '500.00')
        ->assertJsonPath('data.saldo', '500.00')
        ->assertJsonPath('data.estado_pago', 'Pendiente')
        ->assertJsonPath('data.participante', 'Ana Paz')
        ->assertJsonMissingPath('data.codigo_qr')
        ->assertJsonMissingPath('data.created_by')
        ->assertJsonMissingPath('aviso')
        ->json('data.id_inscripcion');

    $this->getJson("/api/inscripciones/{$id}")->assertOk()->assertJsonPath('data.id_inscripcion', $id);
    $this->getJson("/api/inscripciones/{$id}/saldo")->assertOk()
        ->assertExactJson(['data' => ['id_inscripcion' => $id, 'monto' => '500.00', 'total_pagado' => '0.00', 'saldo' => '500.00', 'estado_pago' => 'Pendiente']]);
    $this->getJson("/api/eventos/{$this->evento->getKey()}/inscripciones")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id_inscripcion', $id);
});

it('las reglas de cupo responden con aviso o con 422', function () {
    $ana = ($this->crear)($this->ana)->json('data.id_inscripcion');
    $beto = ($this->crear)($this->beto)->json('data.id_inscripcion');

    $this->patchJson("/api/inscripciones/{$ana}/estado", ['estado' => EstadoInscripcion::CONFIRMADA])->assertOk()->assertJsonMissingPath('aviso');
    $this->patchJson("/api/inscripciones/{$beto}/estado", ['estado' => EstadoInscripcion::CONFIRMADA])->assertOk()
        ->assertJsonPath('data.id_estado_inscripcion', EstadoInscripcion::LISTA_ESPERA)
        ->assertJsonPath('aviso', fn (string $aviso) => str_contains($aviso, 'No se confirmó a Beto Ríos'));
    $this->getJson("/api/eventos/{$this->evento->getKey()}/lista-espera")->assertJsonCount(1, 'data')->assertJsonPath('data.0.id_inscripcion', $beto);
    $this->postJson("/api/inscripciones/{$beto}/promover")->assertUnprocessable()->assertJsonPath('message', fn (string $m) => str_contains($m, 'sigue lleno'));
    $this->postJson("/api/inscripciones/{$ana}/promover")->assertUnprocessable()->assertJsonPath('message', 'Solo se promueve desde la Lista de espera.');

    $this->patchJson("/api/inscripciones/{$ana}/estado", ['estado' => EstadoInscripcion::CANCELADA])->assertOk();
    $this->postJson("/api/inscripciones/{$beto}/promover")->assertOk()->assertJsonPath('data.id_estado_inscripcion', EstadoInscripcion::CONFIRMADA);
});

it('nace en Lista de espera con el cupo lleno, y lo avisa', function () {
    Inscripcion::factory()->deEvento($this->evento)->enEstado(EstadoInscripcion::CONFIRMADA)->create();
    Sanctum::actingAs($this->admin);

    ($this->crear)($this->ana)->assertCreated()->assertJsonPath('data.id_estado_inscripcion', EstadoInscripcion::LISTA_ESPERA)->assertJsonPath('aviso', 'El cupo está lleno: quedó en Lista de espera.');
});

it('exonera, elimina, lista la papelera y restaura', function () {
    $id = ($this->crear)($this->ana)->json('data.id_inscripcion');

    $this->postJson("/api/inscripciones/{$id}/exonerar", [])->assertUnprocessable()->assertJsonValidationErrors('observaciones');
    $this->postJson("/api/inscripciones/{$id}/exonerar", ['observaciones' => 'Beca'])->assertOk()->assertJsonPath('data.monto', '0.00')->assertJsonPath('data.estado_pago', 'Sin costo');
    $this->deleteJson("/api/inscripciones/{$id}")->assertNoContent();
    $this->getJson("/api/eventos/{$this->evento->getKey()}/inscripciones/papelera")->assertOk()->assertJsonCount(1, 'data')->assertJsonMissingPath('data.0.saldo');
    $this->postJson("/api/inscripciones/{$id}/restaurar")->assertOk()->assertJsonPath('data.deleted_at', null);
    $this->postJson("/api/inscripciones/{$id}/restaurar")->assertNotFound();
});

it('valida el evento y el participante', function () {
    $this->postJson('/api/inscripciones', ['id_participante' => $this->ana->getKey()])->assertUnprocessable()->assertJsonValidationErrors('id_evento');
    $this->postJson('/api/inscripciones', ['id_evento' => $this->eventoB->getKey(), 'id_participante' => $this->ana->getKey()])
        ->assertJsonValidationErrors(['id_evento' => 'Elegí un evento de tu organización.']);
    ($this->crear)($this->ajeno)->assertJsonValidationErrors('id_participante');
    expect(DB::table('inscripciones')->count())->toBe(1);
});

it('lo de otra organización es 404', function (string $metodo, string $ruta) {
    $this->json($metodo, str_replace(['{i}', '{e}'], [$this->ajena->getKey(), $this->eventoB->getKey()], $ruta), ['estado' => 4, 'observaciones' => 'x'])->assertNotFound();
})->with([
    ['GET', '/api/inscripciones/{i}'],
    ['GET', '/api/inscripciones/{i}/saldo'],
    ['DELETE', '/api/inscripciones/{i}'],
    ['PATCH', '/api/inscripciones/{i}/estado'],
    ['POST', '/api/inscripciones/{i}/promover'],
    ['POST', '/api/inscripciones/{i}/exonerar'],
    ['POST', '/api/inscripciones/{i}/restaurar'],
    ['GET', '/api/eventos/{e}/inscripciones'],
    ['GET', '/api/eventos/{e}/lista-espera'],
    ['GET', '/api/eventos/{e}/inscripciones/papelera'],
]);

it('Registro de entrada lee y no escribe', function () {
    $id = ($this->crear)($this->ana)->json('data.id_inscripcion');
    Sanctum::actingAs($this->registro);
    $evento = $this->evento->getKey();

    $this->getJson("/api/inscripciones/{$id}")->assertOk();
    $this->getJson("/api/inscripciones/{$id}/saldo")->assertOk();
    $this->getJson("/api/eventos/{$evento}/inscripciones")->assertOk();
    ($this->crear)($this->beto)->assertForbidden();
    $this->patchJson("/api/inscripciones/{$id}/estado", ['estado' => EstadoInscripcion::CONFIRMADA])->assertForbidden();
    $this->patchJson("/api/inscripciones/{$id}/estado", ['estado' => EstadoInscripcion::LISTA_ESPERA])->assertForbidden();
    $this->postJson("/api/inscripciones/{$id}/promover")->assertForbidden();
    $this->postJson("/api/inscripciones/{$id}/exonerar", ['observaciones' => 'x'])->assertForbidden();
    $this->deleteJson("/api/inscripciones/{$id}")->assertForbidden();
    $this->getJson("/api/eventos/{$evento}/inscripciones/papelera")->assertForbidden();
});

it('el Organizador no elimina, ni ve la papelera, ni restaura', function () {
    $id = ($this->crear)($this->ana)->json('data.id_inscripcion');
    $organizador = User::factory()->deOrganizacion(Organizacion::findOrFail($this->evento->id_organizacion))->conRol(Rol::Organizador)->create();
    Sanctum::actingAs($organizador);

    $this->deleteJson("/api/inscripciones/{$id}")->assertForbidden();
    $this->getJson("/api/eventos/{$this->evento->getKey()}/inscripciones/papelera")->assertForbidden();
    Sanctum::actingAs($this->admin);
    $this->deleteJson("/api/inscripciones/{$id}");
    Sanctum::actingAs($organizador);
    $this->postJson("/api/inscripciones/{$id}/restaurar")->assertForbidden();
});

it('sin token responde 401', function () {
    app('auth')->forgetGuards();

    $this->getJson("/api/eventos/{$this->evento->getKey()}/inscripciones")->assertUnauthorized();
});
