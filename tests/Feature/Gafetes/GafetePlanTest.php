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

/** Sin gafetes en el plan no hay nada de gafetes, por ninguna puerta (RF-M7-05, RN-20). */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->super = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($this->super);

    DB::table('planes')->update(['max_participantes' => null, 'incluye_gafetes' => false]);
    $this->org = Organizacion::factory()->create(['slug' => 'alfa']);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->inscripcion = Inquilino::como($this->org, fn () => Inscripcion::factory()->deEvento($this->evento)->create(['id_estado_inscripcion' => EstadoInscripcion::CONFIRMADA]));
    $this->admin = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->rutas = [
        "/inscripciones/{$this->inscripcion->id_inscripcion}/gafete",
        "/eventos/{$this->evento->id_evento}/gafetes",
        "/eventos/{$this->evento->id_evento}/gafetes/descargar",
        "/inscripciones/{$this->inscripcion->id_inscripcion}/regenerar-qr",
    ];
    $this->consulta = '/org/alfa/inscripcion/'.$this->inscripcion->codigo_qr;
});

test('el panel responde 403 en las tres direcciones, también al Superadministrador que actúa ahí', function () {
    foreach ($this->rutas as $ruta) {
        $this->actingAs($this->admin)->get($ruta)->assertForbidden();
        $this->actingAs($this->super)->withSession([Inquilino::SESION => $this->org->id_organizacion])->get($ruta)->assertForbidden();
    }
});

test('no se ofrecen los botones', function () {
    $this->actingAs($this->admin)->get("/inscripciones/{$this->inscripcion->id_inscripcion}")->assertOk()->assertDontSee($this->rutas[0]);
    $this->actingAs($this->admin)->get("/eventos/{$this->evento->id_evento}")->assertOk()->assertDontSee($this->rutas[1]);
});

test('el enlace público no muestra el QR ni descarga', function () {
    auth()->forgetGuards();

    $this->get($this->consulta)->assertOk()->assertDontSee('data:image/png', false)->assertDontSee('Descargar mi gafete');
    $this->get($this->consulta.'/gafete')->assertNotFound();
});

test('con el plan que los incluye, todo vuelve', function () {
    DB::table('planes')->update(['incluye_gafetes' => true]);

    foreach ($this->rutas as $ruta) {
        $this->actingAs($this->admin)->get($ruta)->assertOk();
    }
    auth()->forgetGuards();
    $this->get($this->consulta)->assertSee('Descargar mi gafete');
    $this->get($this->consulta.'/gafete')->assertOk();
});
