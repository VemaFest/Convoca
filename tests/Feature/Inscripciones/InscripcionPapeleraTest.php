<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Pago;
use App\Models\Participante;
use App\Models\User;
use Database\Factories\InscripcionFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

/**
 * RN-39 (restaurar) y RN-42 (quién elimina y cuándo).
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    foreach ([1, 2, 3, 4] as $estado) {
        InscripcionFactory::asegurarEstado($estado);
    }
    $org = Organizacion::factory()->create();
    $this->org = $org;
    $this->admin = User::factory()->deOrganizacion($org)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->organizador = User::factory()->deOrganizacion($org)->conRol(Rol::Organizador)->create();
    $this->evento = Evento::factory()->deOrganizacion($org)->enEstado(EstadoEvento::ABIERTO)->create(['cupo' => 1]);
    $this->ana = Participante::factory()->deOrganizacion($org)->create(['nombres' => 'Ana', 'apellidos' => 'Paz']);
    $this->con = fn (int $estado, ?Participante $p = null): Inscripcion => Inscripcion::factory()->deEvento($this->evento)
        ->deParticipante($p ?? Participante::factory()->deOrganizacion($org)->create())->enEstado($estado)->create();
    $this->inscripcion = ($this->con)(EstadoInscripcion::CONFIRMADA, $this->ana);
    $this->actingAs($this->admin);
    $this->fila = fn () => DB::table('inscripciones')->where('id_inscripcion', $this->inscripcion->getKey())->first();
});

it('elimina con borrado suave y libera el cupo', function () {
    $this->delete(route('inscripciones.destroy', $this->inscripcion))->assertSessionHas('ok');

    expect(($this->fila)()->deleted_by)->toBe($this->admin->id)
        ->and((int) DB::table('vista_eventos_resumen')->value('inscritos_confirmados'))->toBe(0);
    assertEnLista($this->get(route('eventos.inscripciones.papelera', $this->evento)), 'Ana Paz');
});

it('con pagos no se elimina', function () {
    Pago::factory()->deInscripcion($this->inscripcion)->create(['monto' => 1]);

    $this->delete(route('inscripciones.destroy', $this->inscripcion))->assertSessionHas('error');
    $this->get(route('inscripciones.show', $this->inscripcion))->assertDontSee(route('inscripciones.eliminar', $this->inscripcion), false);
    expect(($this->fila)()->deleted_at)->toBeNull();
});

it('eliminar, la papelera y restaurar son solo del Administrador', function () {
    $this->actingAs($this->organizador);

    $this->get(route('inscripciones.eliminar', $this->inscripcion))->assertForbidden();
    $this->delete(route('inscripciones.destroy', $this->inscripcion))->assertForbidden();
    $this->get(route('eventos.inscripciones.papelera', $this->evento))->assertForbidden();
    $this->actingAs($this->admin);
    $this->inscripcion->delete();
    $this->actingAs($this->organizador)->post(route('inscripciones.restaurar', $this->inscripcion))->assertForbidden();
    expect(($this->fila)()->deleted_at)->not->toBeNull();
});

it('restaura como estaba si cabe, y repetirlo avisa', function () {
    $this->delete(route('inscripciones.destroy', $this->inscripcion));

    $this->post(route('inscripciones.restaurar', $this->inscripcion))->assertSessionHas('ok');
    expect(($this->fila)()->id_estado_inscripcion)->toBe(EstadoInscripcion::CONFIRMADA)->and(($this->fila)()->deleted_at)->toBeNull();
    $this->post(route('inscripciones.restaurar', $this->inscripcion))->assertSessionHas('aviso');
});

it('una Confirmada que ya no cabe vuelve en Lista de espera y lo dice', function () {
    $this->delete(route('inscripciones.destroy', $this->inscripcion));
    ($this->con)(EstadoInscripcion::CONFIRMADA);
    $this->actingAs($this->admin);

    $this->post(route('inscripciones.restaurar', $this->inscripcion))->assertSessionHas('aviso');

    expect(session('aviso'))->toContain('volvió en Lista de espera')->and(($this->fila)()->id_estado_inscripcion)->toBe(EstadoInscripcion::LISTA_ESPERA);
});

it('no restaura si el participante está en la papelera', function () {
    $this->delete(route('inscripciones.destroy', $this->inscripcion));
    $this->ana->delete();

    $this->post(route('inscripciones.restaurar', $this->inscripcion))->assertSessionHas('error');
    expect(session('error'))->toContain('Restauralo primero')->and(($this->fila)()->deleted_at)->not->toBeNull();
});

it('en un evento Cancelado no se elimina ni se restaura', function () {
    $otra = ($this->con)(EstadoInscripcion::PENDIENTE);
    $this->actingAs($this->admin);
    $otra->delete();
    Evento::factory()->deOrganizacion($this->org)->enEstado(EstadoEvento::CANCELADO)->create();
    DB::table('eventos')->where('id_evento', $this->evento->getKey())->update(['id_estado_evento' => EstadoEvento::CANCELADO]);
    $this->actingAs($this->admin);

    $this->delete(route('inscripciones.destroy', $this->inscripcion))->assertSessionHas('error');
    $this->post(route('inscripciones.restaurar', $otra))->assertSessionHas('error');
    expect(($this->fila)()->deleted_at)->toBeNull();
});

it('la papelera busca por participante, filtra por estado y no muestra las activas', function () {
    $beto = ($this->con)(EstadoInscripcion::PENDIENTE, Participante::factory()->deOrganizacion($this->org)->create(['nombres' => 'Beto', 'apellidos' => 'Ríos']));
    ($this->con)(EstadoInscripcion::PENDIENTE);
    $this->actingAs($this->admin);
    $this->inscripcion->delete();
    $beto->delete();
    $url = route('eventos.inscripciones.papelera', $this->evento);
    $nombres = fn (string $q = '') => $this->get($url.$q)->assertOk()->viewData('inscripciones')->map(fn ($i) => $i->participante->nombres)->sort()->values()->all();

    expect($nombres())->toBe(['Ana', 'Beto'])
        ->and($nombres('?q=beto'))->toBe(['Beto'])
        ->and($nombres('?estado=2'))->toBe(['Ana']);
    $this->get($url, ['X-Requested-With' => 'XMLHttpRequest'])->assertSee('Ana Paz')->assertDontSee('data-list-form', false);
});

it('la de otra organización es 404', function () {
    $this->actingAs(User::whereNull('id_organizacion')->first());
    $ajena = Inscripcion::factory()->create();
    $this->actingAs($this->admin);

    $this->delete(route('inscripciones.destroy', $ajena))->assertNotFound();
    $this->post(route('inscripciones.restaurar', $ajena))->assertNotFound();
});
