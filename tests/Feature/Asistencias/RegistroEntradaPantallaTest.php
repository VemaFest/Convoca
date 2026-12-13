<?php

use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/Escenario.php';

/**
 * RF-M4-01, RF-M4-05, RF-M4-07 y la matriz §8.4.
 */
beforeEach(function () {
    escenarioDeAsistencia($this);
    $this->leer = fn (string $codigo) => $this->followingRedirects()
        ->post(route('registro-entrada.store', $this->evento), ['codigo_qr' => $codigo]);
});

it('ofrece solo los eventos Abiertos y Cerrados de la organización', function () {
    eventoConEstado($this->org, EstadoEvento::CERRADO, 'Foro cerrado');
    eventoConEstado($this->org, EstadoEvento::BORRADOR, 'Borrador oculto');
    eventoConEstado($this->org, EstadoEvento::FINALIZADO, 'Finalizado oculto');
    eventoConEstado($this->org, EstadoEvento::CANCELADO, 'Cancelado oculto');
    eventoConEstado($this->otra, EstadoEvento::ABIERTO, 'Ajeno oculto');

    $this->get(route('registro-entrada.index'))->assertOk()
        ->assertSee('Congreso de entrada')->assertSee('Foro cerrado')
        ->assertDontSee('Borrador oculto')->assertDontSee('Finalizado oculto')
        ->assertDontSee('Cancelado oculto')->assertDontSee('Ajeno oculto');
});

it('busca, filtra por estado y ordena del más reciente al más antiguo', function () {
    eventoConEstado($this->org, EstadoEvento::CERRADO, 'Taller 0', ['fecha_inicio' => now()->addYear(), 'fecha_fin' => now()->addYear()]);

    $this->get(route('registro-entrada.index'))->assertSeeInOrder(['Taller 0', 'Congreso de entrada']);
    $this->get(route('registro-entrada.index', ['q' => '0']))->assertSee('Taller 0')->assertDontSee('Congreso de entrada');
    $this->get(route('registro-entrada.index', ['q' => '%']))->assertSee('Ningún evento coincide');
    $this->get(route('registro-entrada.index', ['estado' => EstadoEvento::ABIERTO]))->assertSee('Congreso de entrada')->assertDontSee('Taller 0');
    $this->get(route('registro-entrada.index', ['estado' => EstadoEvento::BORRADOR]))->assertSessionHasErrors('estado');
});

it('entran el Administrador, el Organizador y Registro de entrada; nadie más', function (string $quien, int $codigo) {
    $this->actingAs($this->$quien);

    $this->get(route('registro-entrada.index'))->assertStatus($codigo);
    $this->get(route('registro-entrada.show', $this->evento))->assertStatus($codigo);
    $this->post(route('registro-entrada.store', $this->evento), ['codigo_qr' => 'x'])->assertStatus($codigo === 200 ? 302 : $codigo);
})->with([['admin', 200], ['organizador', 200], ['registro', 200], ['participante', 403]]);

it('el evento de otra organización no existe', function () {
    $this->actingAs($this->ajeno);

    $this->get(route('registro-entrada.show', $this->evento))->assertNotFound();
    $this->post(route('registro-entrada.store', $this->evento), ['codigo_qr' => $this->inscripcion->codigo_qr])->assertNotFound();
});

it('siempre se puede escribir el código, sin mostrar el de nadie (RN-45)', function () {
    $this->get(route('registro-entrada.show', $this->evento))->assertOk()
        ->assertSee('name="codigo_qr"', false)->assertSee('data-lector-qr hidden', false)
        ->assertDontSee($this->inscripcion->codigo_qr);
});

it('al leer el código muestra nombre, evento y saldo (RF-M4-05)', function () {
    DB::table('inscripciones')->update(['monto' => 350]);

    ($this->leer)($this->inscripcion->codigo_qr)->assertOk()
        ->assertSee('Entrada registrada')->assertSee('Ana Puerta')->assertSee('Pendiente · Saldo L 350.00')
        ->assertDontSee($this->inscripcion->codigo_qr);
});

it('un código inexistente y el de otra organización dan el mismo rechazo', function () {
    $ajena = inscritoEn(eventoConEstado($this->otra, EstadoEvento::ABIERTO, 'Ajeno'), $this->otra, EstadoInscripcion::CONFIRMADA, ['nombres' => 'Beto', 'apellidos' => 'Ajeno']);
    $this->actingAs($this->registro);

    foreach ([$ajena->codigo_qr, str_repeat('a', 64)] as $codigo) {
        ($this->leer)($codigo)->assertSee('Código no válido')->assertSee('alert-danger', false)->assertDontSee('Beto Ajeno');
    }
});

it('pide el código y no acepta uno más largo que un token', function (string $codigo) {
    $this->post(route('registro-entrada.store', $this->evento), ['codigo_qr' => $codigo])->assertSessionHasErrors('codigo_qr');
})->with(['', str_repeat('a', 65)]);

it('en computadora lleva el riel y dos columnas; en el teléfono, una (diseño §4.11)', function () {
    $this->get(route('registro-entrada.show', $this->evento))
        ->assertSee('class="rail"', false)->assertSee('lg:grid-cols-5', false)
        ->assertSeeInOrder(['name="codigo_qr"', 'Sin gafete: buscar por nombre'], false);
});

it('el menú lo ofrece a quien puede registrar', function () {
    $this->get(route('inicio'))->assertSee(route('registro-entrada.index'), false);
    $this->actingAs($this->participante)->get(route('inicio'))->assertDontSee(route('registro-entrada.index'), false);
});
