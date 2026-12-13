<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Pago;
use App\Models\User;
use Database\Factories\InscripcionFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

/**
 * RF-M3-04 y RN-42.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    foreach ([1, 2, 3, 4] as $estado) {
        InscripcionFactory::asegurarEstado($estado);
    }
    $org = Organizacion::factory()->create();
    $this->org = $org;
    $this->organizador = User::factory()->deOrganizacion($org)->conRol(Rol::Organizador)->create();
    $this->registro = User::factory()->deOrganizacion($org)->conRol(Rol::RegistroEntrada)->create();
    $this->evento = Evento::factory()->deOrganizacion($org)->enEstado(EstadoEvento::ABIERTO)->create();
    $this->inscripcion = Inscripcion::factory()->deEvento($this->evento)->create();
    DB::table('inscripciones')->update(['monto' => 500]);
    $this->actingAs($this->organizador);
    $this->exonerar = fn (string $motivo = 'Beca') => $this->post(route('inscripciones.exonerar', $this->inscripcion), ['observaciones' => $motivo]);
    $this->monto = fn () => DB::table('inscripciones')->value('monto');
});

it('deja el monto en cero con el motivo, y queda Sin costo', function () {
    ($this->exonerar)()->assertSessionHas('ok');

    expect(($this->monto)())->toBe('0.00')
        ->and(DB::table('inscripciones')->value('observaciones'))->toBe('Beca')
        ->and(DB::table('vista_inscripciones_saldo')->value('estado_pago'))->toBe('Sin costo');
});

it('exige el motivo', function () {
    ($this->exonerar)('')->assertSessionHasErrors(['observaciones' => 'Escribí por qué se exonera.']);
    expect(($this->monto)())->toBe('500.00');
});

it('con un pago registrado no se exonera; si se anuló, sí', function () {
    $pago = Pago::factory()->deInscripcion($this->inscripcion)->create(['monto' => 10]);

    ($this->exonerar)()->assertSessionHas('error');
    expect(($this->monto)())->toBe('500.00')->and(session('error'))->toContain('pagos registrados');
    $this->get(route('inscripciones.show', $this->inscripcion))->assertDontSee('>Exonerar<', false);

    $pago->delete();
    ($this->exonerar)()->assertSessionHas('ok');
    expect(($this->monto)())->toBe('0.00');
});

it('sin monto no hay nada que exonerar', function () {
    DB::table('inscripciones')->update(['monto' => 0]);

    ($this->exonerar)()->assertSessionHas('error');
});

it('no en un evento Finalizado', function () {
    Evento::factory()->deOrganizacion($this->org)->enEstado(EstadoEvento::FINALIZADO)->create();
    DB::table('eventos')->where('id_evento', $this->evento->getKey())->update(['id_estado_evento' => EstadoEvento::FINALIZADO]);
    $this->actingAs($this->organizador);

    ($this->exonerar)()->assertSessionHas('error');
    expect(($this->monto)())->toBe('500.00');
});

it('el formulario abre como página, y Registro de entrada no puede', function () {
    $this->get(route('inscripciones.exonerar.formulario', $this->inscripcion))->assertOk()->assertSee('L 500.00');

    $this->actingAs($this->registro);
    $this->get(route('inscripciones.exonerar.formulario', $this->inscripcion))->assertForbidden();
    ($this->exonerar)()->assertForbidden();
    expect(($this->monto)())->toBe('500.00');
});
