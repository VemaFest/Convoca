<?php

use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Support\Facades\Auth;

beforeEach(function () {
    $superadmin = User::factory()->superadministrador()->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($superadmin);

    $this->org = Organizacion::factory()->create(['slug' => 'alfa', 'nombre_organizacion' => 'Club Alfa']);
    Organizacion::factory()->create(['slug' => 'beta']);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['cupo' => 1, 'id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->url = '/org/alfa/eventos/'.$this->evento->getKey().'/inscribirse';
    $this->estado = fn (int $estado) => Inquilino::como($this->org, fn () => $this->evento->forceFill(['id_estado_evento' => $estado])->save());
});

test('con el evento Abierto y lugar, muestra el formulario con el aviso de uso de datos', function () {
    Auth::forgetGuards();

    $this->get($this->url)->assertOk()
        ->assertSee('name="nombres"', false)->assertSee('name="telefono_contacto"', false)->assertSee('name="_token"', false)
        ->assertSee('Club Alfa usará estos datos solo para organizar el evento')
        ->assertDontSee('lista de espera');
});

test('con el cupo lleno ofrece la lista de espera', function () {
    Inquilino::como($this->org, fn () => Inscripcion::factory()->deEvento($this->evento)->create(['id_estado_inscripcion' => EstadoInscripcion::CONFIRMADA]));
    Auth::forgetGuards();

    $this->get($this->url)->assertSee('El cupo está lleno')->assertSee('Anotarme en la lista de espera');
});

test('si ya no está Abierto, dice que las inscripciones están cerradas y no muestra el formulario', function (int $estado) {
    ($this->estado)($estado);
    Auth::forgetGuards();

    $this->get($this->url)->assertOk()->assertSee('están cerradas')->assertDontSee('name="nombres"', false);
})->with([EstadoEvento::CERRADO, EstadoEvento::FINALIZADO, EstadoEvento::CANCELADO]);

test('un Borrador, o el evento de otra organización, no existe', function () {
    ($this->estado)(EstadoEvento::BORRADOR);
    Auth::forgetGuards();

    $this->get($this->url)->assertNotFound();
    $this->get(str_replace('alfa', 'beta', $this->url))->assertNotFound();
});
