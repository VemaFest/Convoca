<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Support\Inquilino;
use Database\Factories\InscripcionFactory;
use Database\Seeders\RolesSeeder;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->create());
    $this->org = Organizacion::factory()->create();
    $this->admin = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();
    [$this->evento, $this->ana] = Inquilino::como($this->org->id_organizacion, fn () => [
        Evento::factory()->deOrganizacion($this->org)->enEstado(EstadoEvento::ABIERTO)->create(['costo' => 500]),
        Participante::factory()->deOrganizacion($this->org)->create(),
    ]);
    $this->inscribir = fn (int $estado) => Inquilino::como($this->org->id_organizacion,
        fn () => Inscripcion::factory()->deEvento($this->evento)->deParticipante($this->ana)->enEstado($estado)->create(['monto' => 500]));
    $this->actingAs($this->admin);
});

test('el único botón primario del detalle es el paso que sigue', function () {
    $inscripcion = ($this->inscribir)(EstadoInscripcion::PENDIENTE);
    $url = route('inscripciones.show', $inscripcion);
    $primarios = fn () => preg_match_all('/class="btn btn-primary[^>]*>\s*([^<]+)/', $this->get($url)->getContent(), $m) ? array_map('trim', $m[1]) : [];

    expect(array_values(array_diff($primarios(), ['Saltar al contenido'])))->toBe(['Confirmar']);

    InscripcionFactory::asegurarEstado(EstadoInscripcion::CONFIRMADA);
    Inquilino::como($this->org->id_organizacion, fn () => $inscripcion->forceFill(['id_estado_inscripcion' => EstadoInscripcion::CONFIRMADA])->saveQuietly());

    expect(array_values(array_diff($primarios(), ['Saltar al contenido'])))->toBe(['Registrar pago']);
});

test('la lista de espera solo se ofrece cuando hay alguien esperando', function () {
    $url = route('eventos.inscripciones.index', $this->evento);
    $this->get($url)->assertOk()->assertDontSee('Lista de espera (');

    ($this->inscribir)(EstadoInscripcion::LISTA_ESPERA);

    $this->get($url)->assertSee('Lista de espera (1)');
});

test('registrar a alguien desde «Inscribir» vuelve a confirmar la inscripción', function () {
    $alta = route('participantes.create', ['inscribir_en' => $this->evento->getKey()]);
    $this->get(route('eventos.inscripciones.create', $this->evento))->assertSee(e($alta), false);
    $this->get($alta)->assertSee('name="inscribir_en" value="'.$this->evento->getKey().'"', false);

    $respuesta = $this->post(route('participantes.store'), ['nombres' => 'Nueva', 'apellidos' => 'Persona', 'id_sexo' => $this->ana->id_sexo, 'inscribir_en' => $this->evento->getKey()]);

    $nueva = Inquilino::como($this->org->id_organizacion, fn () => Participante::query()->where('nombres', 'Nueva')->sole());
    $respuesta->assertRedirect(route('eventos.inscripciones.create', ['evento' => $this->evento, 'participante' => $nueva->getKey()]));
});

test('un evento de otra organización en «inscribir_en» no se sigue', function () {
    $ajeno = Inquilino::como(($otra = Organizacion::factory()->create())->id_organizacion, fn () => Evento::factory()->deOrganizacion($otra)->create());

    $respuesta = $this->post(route('participantes.store'), ['nombres' => 'Nueva', 'apellidos' => 'Persona', 'id_sexo' => $this->ana->id_sexo, 'inscribir_en' => $ajeno->getKey()]);

    $nueva = Inquilino::como($this->org->id_organizacion, fn () => Participante::query()->where('nombres', 'Nueva')->sole());
    $respuesta->assertRedirect(route('participantes.show', $nueva));
});

test('la lista ofrece registrar el pago solo en las filas que se pueden cobrar', function (int $estado, bool $ofrece) {
    $inscripcion = ($this->inscribir)($estado);
    $enlace = 'href="'.route('inscripciones.pagos.create', $inscripcion).'"';
    $respuesta = $this->get(route('eventos.inscripciones.index', $this->evento))->assertOk();

    $ofrece ? $respuesta->assertSee($enlace, false) : $respuesta->assertDontSee($enlace, false);
})->with([
    'pendiente' => [EstadoInscripcion::PENDIENTE, true],
    'confirmada' => [EstadoInscripcion::CONFIRMADA, true],
    'lista de espera' => [EstadoInscripcion::LISTA_ESPERA, false],
    'cancelada' => [EstadoInscripcion::CANCELADA, false],
]);
