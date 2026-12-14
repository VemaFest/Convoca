<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Sede;
use App\Models\TipoEvento;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\RolesSeeder;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->create());
    $this->org = Organizacion::factory()->create();
    $this->admin = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();
    [$this->tipo, $this->sede, $this->evento] = Inquilino::como($this->org->id_organizacion, function () {
        $tipo = TipoEvento::factory()->deOrganizacion($this->org)->create();
        $sede = Sede::factory()->deOrganizacion($this->org)->create();

        return [$tipo, $sede, Evento::factory()->deOrganizacion($this->org)->create(['id_tipo_evento' => $tipo->getKey(), 'id_sede' => $sede->getKey()])];
    });
    // Crea en el catálogo los estados a los que las pruebas mueven el evento.
    foreach ([EstadoEvento::ABIERTO, EstadoEvento::CANCELADO] as $estado) {
        Evento::factory()->deOrganizacion(Organizacion::factory()->create())->enEstado($estado)->create();
    }
    $this->actingAs($this->admin);
});

test('en Borrador ofrece abrirlo; abierto, el enlace al formulario para compartir', function () {
    $enlace = 'value="'.route('portal.inscripcion.create', [$this->org->slug, $this->evento]).'"';

    $this->get(route('eventos.show', $this->evento))->assertSee('Todavía no recibe inscripciones')->assertDontSee($enlace, false);

    $this->evento->forceFill(['id_estado_evento' => EstadoEvento::ABIERTO])->saveQuietly();

    $this->get(route('eventos.show', $this->evento))->assertSee($enlace, false)->assertDontSee('Todavía no recibe inscripciones');
});

test('una sede o un tipo en uso lo dicen antes de confirmar, sin botón de eliminar', function () {
    foreach ([route('sedes.eliminar', $this->sede), route('tipos-evento.eliminar', $this->tipo)] as $url) {
        $this->get($url)->assertOk()->assertSee('usa 1 evento sin terminar')->assertDontSee('value="DELETE"', false);
    }

    $this->evento->forceFill(['id_estado_evento' => EstadoEvento::CANCELADO])->saveQuietly();

    foreach ([route('sedes.eliminar', $this->sede), route('tipos-evento.eliminar', $this->tipo)] as $url) {
        $this->get($url)->assertOk()->assertSee('value="DELETE"', false)->assertDontSee('sin terminar');
    }
});

test('la actividad nueva propone seguir donde terminó la última', function () {
    $inicio = $this->evento->fecha_inicio;
    $url = route('eventos.actividades.create', $this->evento);

    $this->get($url)->assertSee('value="'.$inicio->format('Y-m-d\TH:i').'"', false);

    Inquilino::como($this->org->id_organizacion, fn () => $this->evento->actividades()->create([
        'titulo' => 'Apertura', 'fecha_hora_inicio' => $inicio, 'fecha_hora_fin' => $inicio->copy()->addMinutes(90),
    ]));

    $this->get($url)->assertSee('value="'.$inicio->copy()->addMinutes(90)->format('Y-m-d\TH:i').'"', false);
});

test('al crear un evento se continúa en él, también desde el diálogo', function () {
    $datos = ['nombre_evento' => 'Nuevo', 'id_tipo_evento' => $this->tipo->getKey(), 'fecha_inicio' => '2027-09-01T08:00', 'fecha_fin' => '2027-09-01T17:00', 'costo' => '0'];

    $respuesta = $this->withHeaders(['X-Dialogo' => '/eventos/create'])->post(route('eventos.store'), $datos);

    $creado = Inquilino::como($this->org->id_organizacion, fn () => Evento::query()->where('nombre_evento', 'Nuevo')->sole());
    $respuesta->assertNoContent()->assertHeader('X-Dialogo-Destino', route('eventos.show', $creado));
});

test('el menú del evento lleva directo a registrar su entrada, solo cuando admite entradas', function () {
    $enlace = 'href="'.route('registro-entrada.show', $this->evento).'"';

    // En Borrador no se registran entradas.
    $this->get(route('eventos.show', $this->evento))->assertDontSee($enlace, false);

    $this->evento->forceFill(['id_estado_evento' => EstadoEvento::ABIERTO])->saveQuietly();

    $this->get(route('eventos.show', $this->evento))->assertSee($enlace, false)->assertSee('Registrar entrada');
});

test('la pantalla de registrar entrada conserva el menú del evento, con su pestaña marcada', function () {
    $this->evento->forceFill(['id_estado_evento' => EstadoEvento::ABIERTO])->saveQuietly();

    $this->get(route('registro-entrada.show', $this->evento))->assertOk()
        ->assertSee('aria-label="Secciones del evento"', false)
        ->assertSee('href="'.route('eventos.show', $this->evento).'" class="tab"', false)
        ->assertSee('href="'.route('eventos.inscripciones.index', $this->evento).'"', false)
        ->assertSeeInOrder([route('registro-entrada.show', $this->evento), 'aria-current="page"', 'Registrar entrada'], false);
});
