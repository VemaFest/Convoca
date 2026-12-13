<?php

use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\MetodoPago;
use App\Models\Organizacion;
use App\Models\Pago;
use App\Models\User;
use App\Support\Inquilino;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->superadmin = User::factory()->superadministrador()->create();
    $this->actingAs($this->superadmin);
    $this->orgA = Organizacion::factory()->create();
    $this->orgB = Organizacion::factory()->create();
    $this->userA = User::factory()->deOrganizacion($this->orgA)->create();
    $this->insA = Inscripcion::factory()->deEvento(Evento::factory()->deOrganizacion($this->orgA)->create())->create();
    $this->insB = Inscripcion::factory()->deEvento(Evento::factory()->deOrganizacion($this->orgB)->create())->create();
    $this->deA = Pago::factory()->deInscripcion($this->insA)->create(['referencia' => 'R-1']);
    $this->deB = Pago::factory()->deInscripcion($this->insB)->create();
    $this->actingAs($this->userA);
});

/** Como lo hará el servicio: la inscripción no va en los datos. */
function pagoEn(Inscripcion $inscripcion, array $datos): Pago
{
    $pago = new Pago($datos + ['fecha_pago' => '2027-01-05']);
    $pago->id_inscripcion = $inscripcion->getKey();
    $pago->save();

    return $pago;
}

it('registra quién lo registró y quién lo anuló, y anular es un borrado suave', function () {
    $this->deA->delete();

    $fila = DB::table('pagos')->where('id_pago', $this->deA->getKey())->first();
    expect($fila->created_by)->toBe($this->superadmin->id)
        ->and($fila->deleted_by)->toBe($this->userA->id)
        ->and($fila->deleted_at)->not->toBeNull();
});

it('ni la inscripción ni la ruta del comprobante se asignan en masa', function () {
    $pago = pagoEn($this->insA, ['monto' => 10, 'comprobante_path' => '../../.env']);
    $pago->update(['comprobante_path' => '../../.env', 'id_inscripcion' => $this->insB->getKey()]);

    expect($pago->fresh()->only(['id_inscripcion', 'comprobante_path', 'monto']))
        ->toBe(['id_inscripcion' => $this->insA->getKey(), 'comprobante_path' => null, 'monto' => '10.00']);
});

it('solo se ven los pagos de inscripciones de la organización, y lo ajeno no se toca', function () {
    expect(Pago::pluck('id_pago')->all())->toBe([$this->deA->getKey()]);

    Pago::query()->delete();
    expect(DB::table('pagos')->where('id_pago', $this->deB->getKey())->value('deleted_at'))->toBeNull();

    auth()->logout();
    expect(Pago::withTrashed()->count())->toBe(0);
});

it('no se puede crear en una inscripción ajena ni mover de inscripción', function () {
    expect(fn () => pagoEn($this->insB, ['monto' => 1]))->toThrow(LogicException::class, 'no es de la organización');

    Inquilino::como($this->orgA, function () {
        $this->deA->id_inscripcion = $this->insB->getKey();
        expect(fn () => $this->deA->save())->toThrow(LogicException::class, 'no se puede cambiar');
    });
});

it('la base rechaza un monto que no sea mayor que cero', function (int $monto) {
    expect(fn () => pagoEn($this->insA, ['monto' => $monto]))->toThrow(QueryException::class, 'chk_pago_monto');
})->with([0, -5]);

it('se navega desde y hacia la inscripción y el método', function () {
    expect($this->deA->inscripcion->is($this->insA))->toBeTrue()
        ->and($this->deA->metodo->nombre_metodo_pago)->toBe('Efectivo')
        ->and($this->insA->pagos()->pluck('id_pago')->all())->toBe([$this->deA->getKey()])
        ->and(MetodoPago::find(MetodoPago::EFECTIVO)->pagos()->pluck('id_pago')->all())->toBe([$this->deA->getKey()]);

    $this->deA->delete();
    expect($this->insA->pagos()->count())->toBe(0);
});
