<?php

use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Pago;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Las vistas son la fuente de los datos derivados (RF-M3-17, RN-07, RN-44).
 */
beforeEach(function () {
    $this->actingAs(User::factory()->superadministrador()->create());
    $this->evento = Evento::factory()->deOrganizacion(Organizacion::factory()->create())->create(['cupo' => 10, 'costo' => 500]);
    $this->inscribir = fn (float $monto, int $estado = EstadoInscripcion::PENDIENTE): Inscripcion => tap(
        Inscripcion::factory()->deEvento($this->evento)->enEstado($estado)->create(),
        fn (Inscripcion $i) => DB::table('inscripciones')->where('id_inscripcion', $i->getKey())->update(['monto' => $monto]),
    );
});

/** @return array{total_pagado: string, saldo: string, estado_pago: string} */
function saldoDe(Inscripcion $inscripcion): array
{
    return (array) DB::table('vista_inscripciones_saldo')->where('id_inscripcion', $inscripcion->getKey())->first(['total_pagado', 'saldo', 'estado_pago']);
}

it('calcula Sin costo, Pendiente, Parcial y Pagado, y un pago anulado no suma', function () {
    expect(saldoDe(($this->inscribir)(0)))->toBe(['total_pagado' => '0.00', 'saldo' => '0.00', 'estado_pago' => 'Sin costo']);

    $inscripcion = ($this->inscribir)(500);
    expect(saldoDe($inscripcion))->toBe(['total_pagado' => '0.00', 'saldo' => '500.00', 'estado_pago' => 'Pendiente']);

    $abono = Pago::factory()->deInscripcion($inscripcion)->create(['monto' => 200]);
    expect(saldoDe($inscripcion))->toBe(['total_pagado' => '200.00', 'saldo' => '300.00', 'estado_pago' => 'Parcial']);

    Pago::factory()->deInscripcion($inscripcion)->create(['monto' => 300]);
    expect(saldoDe($inscripcion))->toBe(['total_pagado' => '500.00', 'saldo' => '0.00', 'estado_pago' => 'Pagado']);

    $abono->delete();
    expect(saldoDe($inscripcion))->toBe(['total_pagado' => '300.00', 'saldo' => '200.00', 'estado_pago' => 'Parcial']);
});

it('el resumen del evento cuenta solo las Confirmadas y no suma lo anulado', function () {
    $confirmada = ($this->inscribir)(500, EstadoInscripcion::CONFIRMADA);
    ($this->inscribir)(500, EstadoInscripcion::PENDIENTE);
    ($this->inscribir)(500, EstadoInscripcion::LISTA_ESPERA);
    ($this->inscribir)(500, EstadoInscripcion::CANCELADA);
    $borrada = ($this->inscribir)(500, EstadoInscripcion::CONFIRMADA);
    Pago::factory()->deInscripcion($confirmada)->create(['monto' => 100]);
    Pago::factory()->deInscripcion($confirmada)->create(['monto' => 50])->delete();
    Pago::factory()->deInscripcion($borrada)->create(['monto' => 70]);
    $borrada->delete();

    $resumen = DB::table('vista_eventos_resumen')->where('id_evento', $this->evento->getKey())->first();

    expect((int) $resumen->inscritos_confirmados)->toBe(1)
        ->and((int) $resumen->cupos_disponibles)->toBe(9)
        ->and($resumen->total_pagado)->toBe('100.00');
});

it('sin cupo, los disponibles son nulos', function () {
    DB::table('eventos')->where('id_evento', $this->evento->getKey())->update(['cupo' => null]);

    expect(DB::table('vista_eventos_resumen')->where('id_evento', $this->evento->getKey())->value('cupos_disponibles'))->toBeNull();
});
