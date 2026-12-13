<?php

use App\Models\AsistenciaEvento;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/Escenario.php';

/**
 * RF-M4-08 a RF-M4-11, más la asistencia en RF-M3-11 y RF-M2-06.
 */
beforeEach(function () {
    escenarioDeAsistencia($this);
    $this->actingAs($this->admin);
    $this->beto = inscritoEn($this->evento, $this->org, EstadoInscripcion::CONFIRMADA, ['nombres' => 'Beto', 'apellidos' => 'Tarde', 'identidad' => '0801199900001']);
    $this->pendiente = inscritoEn($this->evento, $this->org, EstadoInscripcion::PENDIENTE, ['nombres' => 'Carla', 'apellidos' => 'Espera']);
    $this->actingAs($this->registro);
    $this->travelTo('2026-12-13 08:12:00');
    $this->post(route('registro-entrada.store', $this->evento), ['codigo_qr' => $this->inscripcion->codigo_qr]);
    $this->asistencia = fn () => AsistenciaEvento::withTrashed()->where('id_inscripcion', $this->inscripcion->getKey())->firstOrFail();
    $this->lista = fn (array $filtros = []) => $this->get(route('eventos.asistencia', [$this->evento] + $filtros));
});

it('marca a cada confirmada como Presente o Ausente, con hora, registrador y totales', function () {
    ($this->lista)()->assertOk()
        ->assertSee('Presentes: 1 · Ausentes: 1 · Confirmadas: 2')
        ->assertSeeInOrder(['Ana Puerta', 'Presente', '13/12/2026 08:12', $this->registro->name, 'Beto Tarde', 'Ausente'])
        ->assertDontSee('Carla Espera');
});

it('filtra por asistencia y busca por nombre o identidad', function () {
    ($this->lista)(['asistencia' => 'Ausente'])->assertSee('Beto Tarde')->assertDontSee('Ana Puerta');
    ($this->lista)(['asistencia' => 'Presente'])->assertSee('Ana Puerta')->assertDontSee('Beto Tarde');
    ($this->lista)(['q' => '0801199900001'])->assertSee('Beto Tarde')->assertDontSee('Ana Puerta');
    ($this->lista)(['q' => 'ana puer'])->assertSee('Ana Puerta')->assertDontSee('Beto Tarde');
    ($this->lista)(['q' => '%'])->assertSee('Nadie coincide');
    ($this->lista)(['asistencia' => 'Quizá'])->assertSessionHasErrors('asistencia');
});

it('pagina en el servidor, en orden de inscripción, y conserva los filtros', function () {
    $this->actingAs($this->admin);
    foreach (range(1, 10) as $n) {
        inscritoEn($this->evento, $this->org, EstadoInscripcion::CONFIRMADA, ['nombres' => "Relleno{$n}"]);
    }
    DB::enableQueryLog();

    ($this->lista)(['per_page' => 10, 'asistencia' => 'Ausente'])->assertSee('de 11')->assertSee('asistencia=Ausente', false);

    expect(collect(DB::getQueryLog())->pluck('query')->first(fn (string $sql) => str_contains($sql, 'asistencia_texto') && str_contains($sql, 'limit')))
        ->toContain('order by `inscripciones`.`id_inscripcion` asc');
});

it('la ajax devuelve solo la tabla', function () {
    $this->get(route('eventos.asistencia', $this->evento), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertSee('Ana Puerta')->assertDontSee('<html', false);
});

it('en la puerta se busca por nombre y se registra desde la fila (RF-M4-11)', function () {
    $this->flushSession(); // el aviso de la lectura anterior nombra a Ana
    $this->get(route('registro-entrada.show', [$this->evento, 'q' => 'Beto']))
        ->assertSee('name="id_inscripcion" value="'.$this->beto->getKey().'"', false)->assertDontSee('Ana Puerta');

    $this->followingRedirects()->post(route('registro-entrada.store', $this->evento), ['id_inscripcion' => $this->beto->getKey()])
        ->assertSee('Entrada registrada')->assertSee('2 de 2 ingresaron');

    expect(DB::table('asistencias_evento')->count())->toBe(2);
});

it('por id tampoco entra quien no está confirmado, ni el de otra organización', function () {
    $leer = fn (int $id) => $this->followingRedirects()->post(route('registro-entrada.store', $this->evento), ['id_inscripcion' => $id]);

    $leer($this->pendiente->getKey())->assertSee('No puede entrar');

    $this->actingAs($this->ajeno);
    $ajena = inscritoEn(eventoConEstado($this->otra, EstadoEvento::ABIERTO, 'Ajeno'), $this->otra, EstadoInscripcion::CONFIRMADA);
    $this->actingAs($this->registro);
    $leer($ajena->getKey())->assertSee('Código no válido');

    expect(DB::table('asistencias_evento')->count())->toBe(1);
});

it('anula el Administrador o el Organizador, con confirmación; Registro de entrada no', function (string $quien, bool $puede) {
    $asistencia = ($this->asistencia)();
    $this->actingAs($this->$quien);

    $lista = ($this->lista)();
    $enlace = route('asistencias.eliminar', $asistencia);
    $puede ? $lista->assertSee($enlace, false) : $lista->assertDontSee($enlace, false);
    $this->get($enlace)->assertStatus($puede ? 200 : 403);
    $this->delete(route('asistencias.destroy', $asistencia))->assertStatus($puede ? 302 : 403);

    expect(($this->asistencia)()->trashed())->toBe($puede);
    if ($puede) {
        expect(($this->asistencia)()->deleted_by)->toBe($this->$quien->id);
        ($this->lista)()->assertSee('Presentes: 0 · Ausentes: 2');
    }
})->with([['admin', true], ['organizador', true], ['registro', false]]);

it('la entrada de otra organización no existe', function () {
    $asistencia = ($this->asistencia)();
    $this->actingAs($this->ajeno);

    $this->get(route('eventos.asistencia', $this->evento))->assertNotFound();
    $this->get(route('asistencias.eliminar', $asistencia))->assertNotFound();
    $this->delete(route('asistencias.destroy', $asistencia))->assertNotFound();
});

it('no se anula con el evento terminado: no habría cómo deshacerlo', function () {
    $asistencia = ($this->asistencia)();
    DB::table('eventos')->where('id_evento', $this->evento->getKey())->update(['id_estado_evento' => EstadoEvento::FINALIZADO]);
    $this->actingAs($this->admin);

    ($this->lista)()->assertDontSee(route('asistencias.eliminar', $asistencia), false);
    $this->delete(route('asistencias.destroy', $asistencia))->assertSessionHas('error');

    expect(($this->asistencia)()->trashed())->toBeFalse();
});

it('el listado de inscripciones filtra por asistencia (RF-M3-11)', function () {
    $this->actingAs($this->organizador);
    $lista = fn (string $valor) => $this->get(route('eventos.inscripciones.index', [$this->evento, 'asistencia' => $valor]));

    $lista('Presente')->assertSee('Ana Puerta')->assertDontSee('Beto Tarde')->assertDontSee('Carla Espera');
    $lista('Ausente')->assertSee('Beto Tarde')->assertDontSee('Ana Puerta')->assertDontSee('Carla Espera');
});

it('el historial del participante muestra su asistencia (RF-M2-06)', function () {
    $this->actingAs($this->organizador);

    $this->get(route('participantes.historial', $this->inscripcion->participante))->assertSee('Presente · 08:12');
    $this->get(route('participantes.historial', $this->beto->participante))->assertSee('Ausente');
    $this->get(route('participantes.historial', $this->pendiente->participante))->assertDontSee('Ausente')->assertDontSee('Presente');
});
