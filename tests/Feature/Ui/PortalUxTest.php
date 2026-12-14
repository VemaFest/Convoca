<?php

use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\Sede;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\RolesSeeder;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->create());
    $this->org = Organizacion::factory()->create();
    [$this->evento, $this->inscripcion] = Inquilino::como($this->org->id_organizacion, function () {
        $sede = Sede::factory()->deOrganizacion($this->org)->create(['nombre_sede' => 'Salón Los Pinos']);
        $evento = Evento::factory()->deOrganizacion($this->org)->enEstado(EstadoEvento::ABIERTO)->create(['id_sede' => $sede->getKey(), 'costo' => 500, 'cupo' => 10]);
        $persona = Participante::factory()->deOrganizacion($this->org)->create();

        return [$evento, Inscripcion::factory()->deEvento($evento)->deParticipante($persona)->enEstado(EstadoInscripcion::PENDIENTE)->create(['monto' => 500])];
    });
    auth()->logout();
});

test('fecha, lugar, costo y cupo van junto al botón de inscribirse', function () {
    $this->get(route('portal.evento', [$this->org->slug, $this->evento]))
        ->assertSeeInOrder(['class="salida"', 'Salón Los Pinos', 'L 500.00', 'Quedan 10 lugares', 'btn-cta', 'De qué se trata'], false);
});

test('una inscripción pendiente dice qué sigue y cómo pagar antes que el detalle', function () {
    $this->get(route('portal.consulta', [$this->org->slug, $this->inscripcion->codigo_qr]))
        ->assertSeeInOrder(['tiene que confirmar tu inscripción', 'id="como-pagar"', 'id="datos-inscripcion"'], false);
});
