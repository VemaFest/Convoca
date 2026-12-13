<?php

use App\Models\AsistenciaEvento;
use App\Models\EstadoInscripcion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

require_once __DIR__.'/Escenario.php';

/**
 * RF-M4-02, RF-M4-03, RF-M4-06, RF-M4-08, RF-M4-10 y RN-13.
 */
beforeEach(function () {
    escenarioDeAsistencia($this);
    $this->leer = fn () => $this->followingRedirects()
        ->post(route('registro-entrada.store', $this->evento), ['codigo_qr' => $this->inscripcion->codigo_qr]);
    $this->filas = fn () => DB::table('asistencias_evento')->where('id_inscripcion', $this->inscripcion->getKey())->get();
});

it('registra la hora exacta y quién la registró', function () {
    $this->travelTo('2026-12-13 08:12:30');

    ($this->leer)()->assertSee('Entrada registrada')->assertSee('alert-success', false)->assertSee('Ana Puerta');

    expect(($this->filas)())->toHaveCount(1);
    $fila = ($this->filas)()->first();
    expect($fila->fecha_hora_entrada)->toBe('2026-12-13 08:12:30')
        ->and($fila->id_registrador)->toBe($this->registro->id)
        ->and($fila->created_by)->toBe($this->registro->id);
});

it('la segunda lectura no duplica y muestra la hora de la primera', function () {
    $this->travelTo('2026-12-13 08:12:00');
    ($this->leer)();
    $this->travelTo('2026-12-13 09:40:00');
    $this->actingAs($this->organizador);

    ($this->leer)()->assertSee('Ya registró entrada')->assertSee('Entró el 13/12/2026 a las 08:12.')->assertSee('alert-warning', false);

    expect(($this->filas)())->toHaveCount(1)
        ->and(($this->filas)()->first()->fecha_hora_entrada)->toBe('2026-12-13 08:12:00')
        ->and(($this->filas)()->first()->id_registrador)->toBe($this->registro->id);
});

it('una anulada se restaura, con la hora y quien registra ahora', function () {
    $this->travelTo('2026-12-13 08:00:00');
    ($this->leer)();
    $id = ($this->filas)()->first()->id_asistencia;
    $this->actingAs($this->organizador);
    AsistenciaEvento::findOrFail($id)->delete();
    $this->travelTo('2026-12-13 08:30:00');

    ($this->leer)()->assertSee('Entrada registrada');

    expect(($this->filas)())->toHaveCount(1);
    $fila = ($this->filas)()->first();
    expect($fila->id_asistencia)->toBe($id)
        ->and($fila->deleted_at)->toBeNull()
        ->and($fila->deleted_by)->toBeNull()
        ->and($fila->fecha_hora_entrada)->toBe('2026-12-13 08:30:00')
        ->and($fila->id_registrador)->toBe($this->organizador->id)
        ->and($fila->created_by)->toBe($this->registro->id);
});

it('con saldo deja entrar, avisa y lo deja en la auditoría', function () {
    DB::table('inscripciones')->update(['monto' => 350]);
    $canal = Log::spy();
    Log::shouldReceive('channel')->with('auditoria')->andReturn($canal);

    ($this->leer)()->assertSee('Entrada registrada')->assertSee('Tiene saldo pendiente: L 350.00. Se permite la entrada.');

    expect(($this->filas)())->toHaveCount(1);
    $canal->shouldHaveReceived('info')->once()->withArgs(fn (string $accion, array $datos) => $accion === 'Entrada con saldo pendiente'
        && $datos['inscripcion'] === $this->inscripcion->getKey() && $datos['saldo'] === '350.00' && $datos['usuario'] === $this->registro->id);
});

it('sin saldo no avisa', function () {
    $canal = Log::spy();
    Log::shouldReceive('channel')->with('auditoria')->andReturn($canal);

    ($this->leer)()->assertSee('Entrada registrada')->assertDontSee('saldo pendiente');

    $canal->shouldNotHaveReceived('info');
});

it('cuenta los ingresos frente a las confirmadas', function () {
    inscritoEn($this->evento, $this->org, EstadoInscripcion::CONFIRMADA);
    inscritoEn($this->evento, $this->org, EstadoInscripcion::PENDIENTE);
    $this->actingAs($this->registro);

    $this->get(route('registro-entrada.show', $this->evento))->assertSee('0 de 2 ingresaron');
    ($this->leer)()->assertSee('1 de 2 ingresaron');
});
