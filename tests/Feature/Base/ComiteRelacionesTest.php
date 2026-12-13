<?php

use App\Models\ComiteEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

beforeEach(function () {
    $this->actingAs(User::factory()->superadministrador()->create());
    $org = Organizacion::factory()->create();
    $this->evento = Evento::factory()->deOrganizacion($org)->create();
    $this->otro = Evento::factory()->deOrganizacion($org)->create();
    $this->comite = ComiteEvento::factory()->deEvento($this->evento)->create(['nombre_comite' => 'Logística']);
    ComiteEvento::factory()->deEvento($this->otro)->create(['nombre_comite' => 'Alabanza']);
    $this->actingAs(User::factory()->deOrganizacion($org)->create());
});

it('el evento tiene sus comités y el comité, su evento', function () {
    expect($this->evento->comites->pluck('nombre_comite')->all())->toBe(['Logística'])
        ->and($this->comite->evento->is($this->evento))->toBeTrue();
});

it('el nombre no se repite en el evento, ni con el anterior en la papelera; en otro evento sí (RF-M5-01)', function () {
    expect(fn () => $this->evento->comites()->create(['nombre_comite' => 'logística']))->toThrow(UniqueConstraintViolationException::class);
    $this->comite->delete();
    expect(fn () => $this->evento->comites()->create(['nombre_comite' => 'Logística']))->toThrow(UniqueConstraintViolationException::class);
    expect($this->otro->comites()->create(['nombre_comite' => 'Logística'])->exists)->toBeTrue();
});
