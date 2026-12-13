<?php

use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/Escenario.php';

/**
 * ERS §6.6: escanear, buscar, listar, totales y anular por la API.
 */
beforeEach(function () {
    escenarioDeAsistencia($this);
    auth()->logout();
    Sanctum::actingAs($this->registro);
    $this->escanear = fn (array $datos) => $this->postJson('/api/asistencias/escanear', $datos);
});

it('pide token', function () {
    auth()->forgetGuards();

    $this->postJson('/api/asistencias/escanear', ['codigo_qr' => 'x'])->assertUnauthorized();
    $this->getJson("/api/eventos/{$this->evento->getKey()}/asistencia")->assertUnauthorized();
    $this->getJson('/api/inscripciones/buscar?q=a')->assertUnauthorized();
});

it('escanea: 201 la primera vez y 200 la segunda, sin duplicar ni mostrar el código', function () {
    $primera = ($this->escanear)(['codigo_qr' => $this->inscripcion->codigo_qr])->assertCreated()
        ->assertJsonPath('resultado', 'ok')->assertJsonPath('data.participante', 'Ana Puerta')
        ->assertJsonPath('data.estado_pago', 'Sin costo')->assertJsonPath('data.evento', 'Congreso de entrada');
    expect($primera->getContent())->not->toContain($this->inscripcion->codigo_qr);

    ($this->escanear)(['codigo_qr' => $this->inscripcion->codigo_qr])->assertOk()
        ->assertJsonPath('resultado', 'ya_registrado')->assertJsonPath('data.id_asistencia', $primera->json('data.id_asistencia'));

    expect(DB::table('asistencias_evento')->count())->toBe(1);
});

it('registra por id de inscripción y atribuye la entrada al usuario del token', function () {
    ($this->escanear)(['id_inscripcion' => $this->inscripcion->getKey(), 'id_registrador' => $this->admin->id])->assertCreated();

    expect(DB::table('asistencias_evento')->value('id_registrador'))->toBe($this->registro->id);
});

it('cada rechazo dice su resultado', function () {
    ($this->escanear)(['codigo_qr' => str_repeat('z', 64)])->assertNotFound()->assertJsonPath('resultado', 'no_encontrado')->assertJsonPath('data', null);
    ($this->escanear)([])->assertUnprocessable()->assertJsonValidationErrors('codigo_qr');

    $this->actingAs($this->admin);
    $otro = eventoConEstado($this->org, EstadoEvento::ABIERTO, 'Taller vecino');
    Sanctum::actingAs($this->registro);
    ($this->escanear)(['codigo_qr' => $this->inscripcion->codigo_qr, 'id_evento' => $otro->getKey()])
        ->assertUnprocessable()->assertJsonPath('resultado', 'otro_evento');

    DB::table('inscripciones')->update(['id_estado_inscripcion' => EstadoInscripcion::PENDIENTE]);
    ($this->escanear)(['codigo_qr' => $this->inscripcion->codigo_qr])->assertUnprocessable()->assertJsonPath('resultado', 'no_confirmada');

    expect(DB::table('asistencias_evento')->count())->toBe(0);
});

it('busca por nombre entre las confirmadas de eventos que registran entrada', function () {
    $this->actingAs($this->admin);
    $cerrado = eventoConEstado($this->org, EstadoEvento::CERRADO, 'Foro');
    inscritoEn($cerrado, $this->org, EstadoInscripcion::CONFIRMADA, ['nombres' => 'Ana', 'apellidos' => 'Foro']);
    inscritoEn(eventoConEstado($this->org, EstadoEvento::FINALIZADO, 'Viejo'), $this->org, EstadoInscripcion::CONFIRMADA, ['nombres' => 'Ana', 'apellidos' => 'Vieja']);
    inscritoEn($this->evento, $this->org, EstadoInscripcion::PENDIENTE, ['nombres' => 'Ana', 'apellidos' => 'Pendiente']);
    inscritoEn(eventoConEstado($this->otra, EstadoEvento::ABIERTO, 'Ajeno'), $this->otra, EstadoInscripcion::CONFIRMADA, ['nombres' => 'Ana', 'apellidos' => 'Ajena']);
    Sanctum::actingAs($this->registro);

    $nombres = fn (string $url) => $this->getJson($url)->assertOk()->json('data.*.participante');

    expect($nombres('/api/inscripciones/buscar?q=Ana'))->toBe(['Ana Puerta', 'Ana Foro'])
        ->and($nombres("/api/inscripciones/buscar?q=Ana&id_evento={$cerrado->getKey()}"))->toBe(['Ana Foro']);
    $this->getJson('/api/inscripciones/buscar')->assertUnprocessable()->assertJsonValidationErrors('q');
});

it('lista presentes y ausentes, con filtro, y da los totales', function () {
    $this->actingAs($this->admin);
    inscritoEn($this->evento, $this->org, EstadoInscripcion::CONFIRMADA, ['nombres' => 'Beto']);
    Sanctum::actingAs($this->registro);
    ($this->escanear)(['codigo_qr' => $this->inscripcion->codigo_qr]);
    $url = "/api/eventos/{$this->evento->getKey()}/asistencia";

    $this->getJson($url)->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.asistencia', 'Presente')
        ->assertJsonPath('data.0.registrador', $this->registro->name)->assertJsonPath('meta.total', 2);
    $this->getJson("{$url}?asistencia=Ausente")->assertJsonCount(1, 'data')->assertJsonPath('data.0.id_asistencia', null);
    $this->getJson("{$url}/totales")->assertOk()->assertExactJson(['data' => ['presentes' => 1, 'confirmadas' => 2, 'ausentes' => 1]]);
});

it('anula quien puede, y otra organización no llega a nada', function () {
    ($this->escanear)(['codigo_qr' => $this->inscripcion->codigo_qr]);
    $id = DB::table('asistencias_evento')->value('id_asistencia');

    $this->deleteJson("/api/asistencias/{$id}")->assertForbidden();

    Sanctum::actingAs($this->ajeno);
    $this->deleteJson("/api/asistencias/{$id}")->assertNotFound();
    $this->getJson("/api/eventos/{$this->evento->getKey()}/asistencia")->assertNotFound();
    $this->getJson("/api/eventos/{$this->evento->getKey()}/asistencia/totales")->assertNotFound();
    ($this->escanear)(['codigo_qr' => $this->inscripcion->codigo_qr])->assertNotFound();

    Sanctum::actingAs($this->organizador);
    $this->deleteJson("/api/asistencias/{$id}")->assertNoContent();

    expect(DB::table('asistencias_evento')->value('deleted_by'))->toBe($this->organizador->id);
});

it('el rol Participante no entra', function () {
    Sanctum::actingAs($this->participante);

    ($this->escanear)(['codigo_qr' => $this->inscripcion->codigo_qr])->assertForbidden();
    $this->getJson("/api/eventos/{$this->evento->getKey()}/asistencia/totales")->assertForbidden();
    $this->getJson('/api/inscripciones/buscar?q=Ana')->assertForbidden();
});
