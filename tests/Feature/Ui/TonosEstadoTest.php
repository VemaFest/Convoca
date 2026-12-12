<?php

use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\EstadoTarea;
use Database\Seeders\DatabaseSeeder;

const TONOS_VALIDOS = ['neutral', 'success', 'warning', 'info', 'danger'];

test('cada estado de evento tiene el tono del §4.3', function () {
    $esperado = [1 => 'neutral', 2 => 'success', 3 => 'warning', 4 => 'info', 5 => 'danger'];

    foreach ($esperado as $id => $tono) {
        expect((new EstadoEvento)->forceFill(['id_estado_evento' => $id])->tono())->toBe($tono);
    }
});

test('cada estado de inscripción tiene el tono del §4.3', function () {
    $esperado = [1 => 'warning', 2 => 'success', 3 => 'info', 4 => 'danger'];

    foreach ($esperado as $id => $tono) {
        expect((new EstadoInscripcion)->forceFill(['id_estado_inscripcion' => $id])->tono())->toBe($tono);
    }
});

test('cada estado de tarea tiene el tono del §4.3', function () {
    $esperado = [1 => 'neutral', 2 => 'info', 3 => 'success', 4 => 'danger'];

    foreach ($esperado as $id => $tono) {
        expect((new EstadoTarea)->forceFill(['id_estado_tarea' => $id])->tono())->toBe($tono);
    }
});

test('un estado desconocido se pinta neutral', function () {
    expect((new EstadoEvento)->forceFill(['id_estado_evento' => 99])->tono())->toBe('neutral');
});

test('todos los tonos configurados son tonos que el badge sabe pintar', function () {
    $usados = collect(config('convoca.tonos'))->flatten()->unique()->values()->all();

    expect(array_diff($usados, TONOS_VALIDOS))->toBe([]);
});

test('los estados que salen de vistas o sin tabla se resuelven por nombre', function () {
    expect(config('convoca.tonos.estado_pago.Parcial'))->toBe('warning')
        ->and(config('convoca.tonos.estado_pago.Sin costo'))->toBe('neutral')
        ->and(config('convoca.tonos.estado_organizacion.Vencida'))->toBe('danger')
        ->and(config('convoca.tonos.asistencia.Presente'))->toBe('success');
});

test('los ids del config coinciden con los que siembra el catálogo', function () {
    $this->seed(DatabaseSeeder::class);

    expect(EstadoEvento::find(2)->nombre_estado_evento)->toBe('Abierto')
        ->and(EstadoEvento::find(2)->tono())->toBe('success')
        ->and(EstadoInscripcion::find(1)->nombre_estado_inscripcion)->toBe('Pendiente')
        ->and(EstadoInscripcion::find(1)->tono())->toBe('warning')
        ->and(EstadoTarea::find(3)->nombre_estado_tarea)->toBe('Completada')
        ->and(EstadoTarea::find(3)->tono())->toBe('success');
});
