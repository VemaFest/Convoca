<?php

use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/Escenario.php';

/**
 * RF-M4-04, RF-M4-07 y RN-14. Se registra con el evento Abierto o Cerrado.
 */
beforeEach(function () {
    escenarioDeAsistencia($this);
    $this->leer = fn (string $codigo) => $this->followingRedirects()
        ->post(route('registro-entrada.store', $this->evento), ['codigo_qr' => $codigo]);
    $this->entradas = fn () => DB::table('asistencias_evento')->count();
});

it('solo entra una Confirmada, y dice por qué no', function (int $estado, string $nombre) {
    DB::table('inscripciones')->update(['id_estado_inscripcion' => $estado]);

    ($this->leer)($this->inscripcion->codigo_qr)->assertSee('No puede entrar')->assertSee('alert-danger', false)
        ->assertSee("La inscripción está en estado {$nombre}: solo entran las Confirmadas.")->assertSee('Ana Puerta');

    expect(($this->entradas)())->toBe(0);
})->with([
    [EstadoInscripcion::PENDIENTE, 'Pendiente'],
    [EstadoInscripcion::LISTA_ESPERA, 'Lista de espera'],
    [EstadoInscripcion::CANCELADA, 'Cancelada'],
]);

it('el gafete de otro evento se rechaza y dice de cuál es', function () {
    $otroEvento = eventoConEstado($this->org, EstadoEvento::ABIERTO, 'Taller vecino');
    $this->actingAs($this->admin);
    $ajena = inscritoEn($otroEvento, $this->org, EstadoInscripcion::CONFIRMADA);
    $this->actingAs($this->registro);

    ($this->leer)($ajena->codigo_qr)->assertSee('Gafete de otro evento')->assertSee('Es del evento «Taller vecino».');

    expect(($this->entradas)())->toBe(0);
});

it('se registra con el evento Abierto o Cerrado y en ningún otro estado', function (int $estado, bool $admite) {
    DB::table('eventos')->where('id_evento', $this->evento->getKey())->update(['id_estado_evento' => $estado]);

    $respuesta = ($this->leer)($this->inscripcion->codigo_qr);

    $respuesta->assertSee($admite ? 'Entrada registrada' : 'No se registran entradas');
    expect(($this->entradas)())->toBe($admite ? 1 : 0);
    $pantalla = $this->get(route('registro-entrada.show', $this->evento));
    $admite ? $pantalla->assertSee('name="codigo_qr"', false) : $pantalla->assertDontSee('name="codigo_qr"', false);
})->with([
    [EstadoEvento::BORRADOR, false],
    [EstadoEvento::ABIERTO, true],
    [EstadoEvento::CERRADO, true],
    [EstadoEvento::FINALIZADO, false],
    [EstadoEvento::CANCELADO, false],
]);

it('una inscripción en la papelera es un código que no existe', function () {
    $this->actingAs($this->admin);
    $this->inscripcion->delete();
    $this->actingAs($this->registro);

    ($this->leer)($this->inscripcion->codigo_qr)->assertSee('Código no válido');

    expect(($this->entradas)())->toBe(0);
});
