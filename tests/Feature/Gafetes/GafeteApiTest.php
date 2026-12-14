<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/** Los gafetes por la API (ERS §6.9). */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $super = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($super);

    DB::table('planes')->update(['max_participantes' => null]);
    $this->org = Organizacion::factory()->create();
    $this->otra = Organizacion::factory()->create();
    DB::table('planes')->update(['incluye_gafetes' => true]);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->inscripcion = Inquilino::como($this->org, fn () => Inscripcion::factory()->deEvento($this->evento)->create(['id_estado_inscripcion' => EstadoInscripcion::CONFIRMADA]));
    auth()->forgetGuards();
    $this->como = fn (Rol $rol, ?Organizacion $org = null) => Sanctum::actingAs(User::factory()->deOrganizacion($org ?? $this->org)->conRol($rol)->create());
    $this->gafete = "/api/inscripciones/{$this->inscripcion->id_inscripcion}/gafete";
    $this->lote = "/api/eventos/{$this->evento->id_evento}/gafetes";
    $this->regenerar = "/api/inscripciones/{$this->inscripcion->id_inscripcion}/regenerar-qr";
});

test('devuelve los PDF y regenera sin mostrar ningún token', function () {
    ($this->como)(Rol::AdministradorOrganizacion);

    $this->getJson($this->gafete)->assertOk()->assertHeader('content-type', 'application/pdf');
    $this->postJson($this->lote, ['filtro' => 'todas', 'formato' => 'media_carta'])->assertOk()->assertHeader('content-type', 'application/pdf');

    $viejo = DB::table('inscripciones')->value('codigo_qr');
    $respuesta = $this->postJson($this->regenerar)->assertOk();
    $nuevo = DB::table('inscripciones')->value('codigo_qr');

    expect($nuevo)->not->toBe($viejo)
        ->and($respuesta->getContent())->not->toContain($viejo)->not->toContain($nuevo)
        ->and($this->getJson("/api/inscripciones/{$this->inscripcion->id_inscripcion}")->assertOk()->getContent())->not->toContain($nuevo);
});

test('valida el filtro, el formato y la parte', function () {
    ($this->como)(Rol::Organizador);

    $this->postJson($this->lote, ['filtro' => 'x', 'formato' => 'carta', 'parte' => 0])
        ->assertUnprocessable()->assertJsonValidationErrors(['filtro', 'formato', 'parte']);
    $this->postJson($this->lote, ['parte' => 2])->assertUnprocessable()->assertJsonPath('message', 'No hay ninguna inscripción con ese filtro.');
});

test('respeta los roles', function () {
    ($this->como)(Rol::Organizador);
    $this->postJson($this->regenerar)->assertForbidden();

    ($this->como)(Rol::RegistroEntrada);
    $this->getJson($this->gafete)->assertForbidden();
    $this->postJson($this->lote)->assertForbidden();
});

test('otra organización no alcanza nada', function () {
    ($this->como)(Rol::AdministradorOrganizacion, $this->otra);

    $this->getJson($this->gafete)->assertNotFound();
    $this->postJson($this->lote)->assertNotFound();
    $this->postJson($this->regenerar)->assertNotFound();
});

test('sin gafetes en el plan responde 403', function () {
    DB::table('planes')->update(['incluye_gafetes' => false]);
    ($this->como)(Rol::AdministradorOrganizacion);

    $this->getJson($this->gafete)->assertForbidden();
    $this->postJson($this->lote)->assertForbidden();
    $this->postJson($this->regenerar)->assertForbidden();
});

test('sin token no se entra', function () {
    $this->getJson($this->gafete)->assertUnauthorized();
    $this->postJson($this->lote)->assertUnauthorized();
    $this->postJson($this->regenerar)->assertUnauthorized();
});
