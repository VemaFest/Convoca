<?php

use App\Models\ComiteEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\User;
use App\Support\Inquilino;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->superadmin = User::factory()->superadministrador()->create();
    $this->actingAs($this->superadmin);
    $this->orgA = Organizacion::factory()->create();
    $this->orgB = Organizacion::factory()->create();
    $this->userA = User::factory()->deOrganizacion($this->orgA)->create();
    $this->eventoA = Evento::factory()->deOrganizacion($this->orgA)->create();
    $this->eventoB = Evento::factory()->deOrganizacion($this->orgB)->create();
    $this->deA = ComiteEvento::factory()->deEvento($this->eventoA)->create(['nombre_comite' => 'Logística']);
    $this->deB = ComiteEvento::factory()->deEvento($this->eventoB)->create();
    $this->actingAs($this->userA);
});

it('registra quién lo creó, lo modificó y lo borró, y el borrado es suave', function () {
    $this->deA->update(['nombre_comite' => 'Alabanza']);
    $this->deA->delete();

    $fila = DB::table('comites_evento')->where('id_comite', $this->deA->getKey())->first();
    expect($fila->created_by)->toBe($this->superadmin->id)
        ->and($fila->updated_by)->toBe($this->userA->id)
        ->and($fila->deleted_by)->toBe($this->userA->id)
        ->and($fila->deleted_at)->not->toBeNull();
});

it('solo se ven los comités de eventos de la organización, y lo ajeno no se toca', function () {
    expect(ComiteEvento::pluck('nombre_comite')->all())->toBe(['Logística'])
        ->and(ComiteEvento::find($this->deB->getKey()))->toBeNull();

    ComiteEvento::query()->update(['descripcion' => 'Cambiada']);
    ComiteEvento::query()->delete();

    $ajeno = DB::table('comites_evento')->where('id_comite', $this->deB->getKey())->first();
    expect($ajeno->descripcion)->not->toBe('Cambiada')->and($ajeno->deleted_at)->toBeNull();
});

it('sin inquilino no se ve ninguno', function () {
    auth()->logout();

    expect(ComiteEvento::count())->toBe(0);
});

it('lo de un evento en la papelera no aparece, y vuelve al restaurarlo', function () {
    $this->eventoA->delete();
    expect(ComiteEvento::count())->toBe(0);

    $this->eventoA->restore();
    expect(ComiteEvento::count())->toBe(1);
});

it('no se puede crear en un evento ajeno ni mover de evento, y el evento no se asigna en masa', function () {
    $nuevo = new ComiteEvento(['nombre_comite' => 'Intruso', 'id_evento' => $this->eventoB->getKey()]);
    expect($nuevo->id_evento)->toBeNull();
    $nuevo->id_evento = $this->eventoB->getKey();
    expect(fn () => $nuevo->save())->toThrow(LogicException::class, 'no es de la organización');

    Inquilino::como($this->orgA, function () {
        $this->deA->id_evento = $this->eventoB->getKey();
        expect(fn () => $this->deA->save())->toThrow(LogicException::class, 'no se puede cambiar');
    });
    expect(DB::table('comites_evento')->count())->toBe(2);
});
