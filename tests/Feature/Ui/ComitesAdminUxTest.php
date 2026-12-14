<?php

use App\Enums\Rol;
use App\Models\ComiteEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\RolesSeeder;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->create());
    $this->org = Organizacion::factory()->create();
    $this->admin = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();
    [$this->evento, $this->comite] = Inquilino::como($this->org->id_organizacion, function () {
        $evento = Evento::factory()->deOrganizacion($this->org)->create();

        return [$evento, ComiteEvento::factory()->deEvento($evento)->create()];
    });
    $this->actingAs($this->admin);
});

test('el listado de comités dice cuántos hay en cada equipo y cuántas tareas', function () {
    $this->get(route('eventos.comites.index', $this->evento))->assertSeeInOrder(['data-label="Equipo">0<', 'data-label="Tareas">0<'], false);
});

test('una tarea sin equipo dice por qué no hay a quién asignar', function () {
    $this->get(route('comites.tareas.create', $this->comite))->assertSee('El comité todavía no tiene equipo');
});

test('cada rol se explica junto a su casilla', function () {
    $this->get(route('usuarios.create'))->assertSee(Rol::Organizador->queHace())->assertSee(Rol::RegistroEntrada->queHace());
});

test('a quien no tiene panel pero es participante, el inicio lo lleva a sus tareas', function () {
    $persona = Inquilino::como($this->org->id_organizacion, fn () => Participante::factory()->deOrganizacion($this->org)->create());
    $usuario = User::factory()->deOrganizacion($this->org)->conRol(Rol::Participante)->create();

    $this->actingAs($usuario)->get(route('inicio'))->assertOk()->assertDontSee('Ver mis tareas');

    $usuario->forceFill(['id_participante' => $persona->getKey()])->save();

    $this->actingAs($usuario)->get(route('inicio'))->assertSee('Ver mis tareas');
});
