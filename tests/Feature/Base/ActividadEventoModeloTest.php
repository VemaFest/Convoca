<?php

use App\Models\ActividadEvento;
use App\Models\Evento;
use App\Models\Organizacion;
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
    $this->eventoA = Evento::factory()->deOrganizacion($this->orgA)->create(['fecha_inicio' => '2027-03-10 08:00', 'fecha_fin' => '2027-03-10 18:00']);
    $this->eventoB = Evento::factory()->deOrganizacion($this->orgB)->create();
    $this->deA = ActividadEvento::factory()->deEvento($this->eventoA)->create(['titulo' => 'Apertura']);
    $this->deB = ActividadEvento::factory()->deEvento($this->eventoB)->create();
    $this->actingAs($this->userA);
});

it('registra quién la creó, la modificó y la borró, y el borrado es suave', function () {
    $this->deA->update(['titulo' => 'Bienvenida']);
    $this->deA->delete();

    $fila = DB::table('actividades_evento')->where('id_actividad', $this->deA->getKey())->first();
    expect($fila->created_by)->toBe($this->superadmin->id)
        ->and($fila->updated_by)->toBe($this->userA->id)
        ->and($fila->deleted_by)->toBe($this->userA->id)
        ->and($fila->deleted_at)->not->toBeNull();
});

it('el evento no se asigna en masa: sale de la relación', function () {
    $actividad = $this->eventoA->actividades()->create(['titulo' => 'Taller', 'fecha_hora_inicio' => '2027-03-10 09:00', 'fecha_hora_fin' => '2027-03-10 10:00', 'id_evento' => $this->eventoB->getKey()]);

    expect($actividad->id_evento)->toBe($this->eventoA->getKey());
    $this->deA->update(['id_evento' => $this->eventoB->getKey()]);
    expect($this->deA->fresh()->id_evento)->toBe($this->eventoA->getKey());
});

it('solo se ven las actividades de eventos de la organización, y lo ajeno no se toca', function () {
    expect(ActividadEvento::pluck('titulo')->all())->toBe(['Apertura'])
        ->and(ActividadEvento::find($this->deB->getKey()))->toBeNull()
        ->and($this->eventoA->actividades()->count())->toBe(1);

    ActividadEvento::query()->update(['lugar' => 'Cambiado']);
    ActividadEvento::query()->delete();

    $ajena = DB::table('actividades_evento')->where('id_actividad', $this->deB->getKey())->first();
    expect($ajena->lugar)->toBe('Salón principal')->and($ajena->deleted_at)->toBeNull();
});

it('sin inquilino no se ve ninguna', function () {
    auth()->logout();

    expect(ActividadEvento::count())->toBe(0);
});

it('lo de un evento en la papelera no aparece, y vuelve al restaurarlo', function () {
    $this->eventoA->delete();
    expect(ActividadEvento::count())->toBe(0);

    $this->eventoA->restore();
    expect(ActividadEvento::count())->toBe(1);
});

it('no se puede crear en un evento ajeno ni mover de evento', function () {
    $datos = ['titulo' => 'Intrusa', 'fecha_hora_inicio' => '2027-03-10 09:00', 'fecha_hora_fin' => '2027-03-10 10:00'];

    expect(fn () => $this->eventoB->actividades()->create($datos))->toThrow(LogicException::class, 'no es de la organización');

    Inquilino::como($this->orgA, function () {
        $this->deA->id_evento = $this->eventoB->getKey();
        expect(fn () => $this->deA->save())->toThrow(LogicException::class, 'no se puede cambiar');
    });
    expect(DB::table('actividades_evento')->count())->toBe(2);
});

it('la base rechaza un fin anterior al inicio', function () {
    expect(fn () => $this->eventoA->actividades()->create(['titulo' => 'Al revés', 'fecha_hora_inicio' => '2027-03-10 10:00', 'fecha_hora_fin' => '2027-03-10 09:00']))
        ->toThrow(QueryException::class, 'chk_actividad_horas');
});

it('dice si queda fuera de las fechas del evento, con los extremos dentro', function (string $inicio, string $fin, bool $fuera) {
    $actividad = $this->eventoA->actividades()->create(['titulo' => 'X', 'fecha_hora_inicio' => $inicio, 'fecha_hora_fin' => $fin]);

    expect($actividad->fueraDelEvento())->toBe($fuera);
})->with([
    'justo los extremos' => ['2027-03-10 08:00', '2027-03-10 18:00', false],
    'empieza antes' => ['2027-03-10 07:59', '2027-03-10 09:00', true],
    'termina después' => ['2027-03-10 17:00', '2027-03-10 18:01', true],
]);
