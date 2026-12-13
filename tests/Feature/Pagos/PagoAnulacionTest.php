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
use Database\Factories\PagoFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * RF-M3-19, RN-41, RN-44 y RN-46.
 */
beforeEach(function () {
    Storage::fake('local');
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    foreach ([1, 2, 3, 4] as $estado) {
        InscripcionFactory::asegurarEstado($estado);
    }
    PagoFactory::asegurarMetodo(1);
    $org = Organizacion::factory()->create();
    $otra = Organizacion::factory()->create();
    $this->org = $org;
    $this->admin = User::factory()->deOrganizacion($org)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->organizador = User::factory()->deOrganizacion($org)->conRol(Rol::Organizador)->create();
    $this->ajeno = User::factory()->deOrganizacion($otra)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->evento = Evento::factory()->deOrganizacion($org)->enEstado(EstadoEvento::ABIERTO)->create();
    $this->inscripcion = Inscripcion::factory()->deEvento($this->evento)
        ->deParticipante(Participante::factory()->deOrganizacion($org)->create())->enEstado(EstadoInscripcion::CONFIRMADA)->create();
    DB::table('inscripciones')->update(['monto' => 500]);
    $this->pago = Pago::factory()->deInscripcion($this->inscripcion)->create(['monto' => 200]);
    Storage::disk('local')->put('comprobantes/a.pdf', '%PDF-1.4');
    DB::table('pagos')->update(['comprobante_path' => 'comprobantes/a.pdf']);
    $this->actingAs($this->admin);
    $this->saldo = fn () => DB::table('vista_inscripciones_saldo')->value('saldo');
    $this->anulado = fn () => DB::table('pagos')->where('id_pago', $this->pago->getKey())->value('deleted_at') !== null;
});

function estadoDelEvento(Organizacion $org, Evento $evento, int $estado): void
{
    Evento::factory()->deOrganizacion($org)->enEstado($estado)->create(); // siembra el estado
    DB::table('eventos')->where('id_evento', $evento->getKey())->update(['id_estado_evento' => $estado]);
}

it('anula: queda quién, deja de contar y se ve en la papelera', function () {
    $this->delete(route('pagos.destroy', $this->pago))->assertSessionHas('ok');

    expect(($this->anulado)())->toBeTrue()
        ->and(DB::table('pagos')->value('deleted_by'))->toBe($this->admin->id)
        ->and(($this->saldo)())->toBe('500.00');
    $this->get(route('inscripciones.pagos.index', $this->inscripcion))->assertSee('Todavía no hay pagos');
    assertEnLista($this->get(route('inscripciones.pagos.papelera', $this->inscripcion)), 'L 200.00');
});

it('anular se permite con el evento Cancelado y la inscripción Cancelada', function () {
    estadoDelEvento($this->org, $this->evento, EstadoEvento::CANCELADO);
    DB::table('inscripciones')->update(['id_estado_inscripcion' => EstadoInscripcion::CANCELADA]);
    $this->actingAs($this->admin);

    $this->delete(route('pagos.destroy', $this->pago))->assertSessionHas('ok');
    expect(($this->anulado)())->toBeTrue();
});

it('restaura si cabe, y repetirlo avisa', function () {
    $this->delete(route('pagos.destroy', $this->pago));

    $this->post(route('pagos.restaurar', $this->pago))->assertSessionHas('ok');
    expect(($this->anulado)())->toBeFalse()->and(($this->saldo)())->toBe('300.00');
    $this->post(route('pagos.restaurar', $this->pago))->assertSessionHas('aviso');
});

it('no restaura si ya no cabe en el monto', function () {
    $this->delete(route('pagos.destroy', $this->pago));
    Pago::factory()->deInscripcion($this->inscripcion)->create(['monto' => '300.01']);
    $this->actingAs($this->admin);

    $this->post(route('pagos.restaurar', $this->pago))->assertSessionHas('error');

    expect(session('error'))->toContain('el saldo es de L 199.99')->and(($this->anulado)())->toBeTrue();
});

it('no restaura si ya no se le puede cobrar', function (int $estadoEvento, int $estado) {
    $this->delete(route('pagos.destroy', $this->pago));
    estadoDelEvento($this->org, $this->evento, $estadoEvento);
    DB::table('inscripciones')->update(['id_estado_inscripcion' => $estado]);
    $this->actingAs($this->admin);

    $this->post(route('pagos.restaurar', $this->pago))->assertSessionHas('error');
    expect(($this->anulado)())->toBeTrue();
})->with([
    'evento cancelado' => [EstadoEvento::CANCELADO, EstadoInscripcion::CONFIRMADA],
    'en lista de espera' => [EstadoEvento::ABIERTO, EstadoInscripcion::LISTA_ESPERA],
    'cancelada' => [EstadoEvento::ABIERTO, EstadoInscripcion::CANCELADA],
]);

it('anular, la papelera y restaurar son solo del Administrador, también el comprobante anulado', function () {
    $this->actingAs($this->organizador);
    $comprobante = route('pagos.comprobante', $this->pago);

    $this->get(route('pagos.anular', $this->pago))->assertForbidden();
    $this->delete(route('pagos.destroy', $this->pago))->assertForbidden();
    $this->get(route('inscripciones.pagos.papelera', $this->inscripcion))->assertForbidden();
    $this->get($comprobante)->assertOk();
    $this->get(route('inscripciones.pagos.index', $this->inscripcion))->assertDontSee(route('pagos.anular', $this->pago), false);

    $this->actingAs($this->admin)->delete(route('pagos.destroy', $this->pago));
    $this->get($comprobante)->assertOk();
    $this->actingAs($this->organizador)->get($comprobante)->assertForbidden();
    $this->post(route('pagos.restaurar', $this->pago))->assertForbidden();
    expect(($this->anulado)())->toBeTrue();
});

it('lo de otra organización es 404', function () {
    $this->actingAs($this->ajeno);

    $this->get(route('pagos.anular', $this->pago))->assertNotFound();
    $this->delete(route('pagos.destroy', $this->pago))->assertNotFound();
    $this->post(route('pagos.restaurar', $this->pago))->assertNotFound();
    $this->get(route('inscripciones.pagos.index', $this->inscripcion))->assertNotFound();
    $this->get(route('inscripciones.pagos.papelera', $this->inscripcion))->assertNotFound();
    expect(($this->anulado)())->toBeFalse();
});

it('la papelera busca y filtra, y por AJAX devuelve solo la tabla', function () {
    $this->pago->delete();
    $url = route('inscripciones.pagos.papelera', $this->inscripcion);

    $this->get($url.'?q=nada')->assertSee('Nada de la papelera coincide');
    $this->get($url.'?desde='.now()->addDay()->toDateString())->assertSee('Nada de la papelera coincide');
    $this->get($url, ['X-Requested-With' => 'XMLHttpRequest'])->assertSee('L 200.00')->assertDontSee('data-list-form', false);
});
