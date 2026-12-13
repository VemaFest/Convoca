<?php

use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->actor = User::factory()->superadministrador()->create();
    $this->actingAs($this->actor);
    $this->orgA = Organizacion::factory()->create();
    $this->orgB = Organizacion::factory()->create();
});

it('registra la auditoría, borra suave y no asigna la organización en masa', function () {
    $participante = Participante::factory()->deOrganizacion($this->orgA)->create();
    $this->actingAs(User::factory()->deOrganizacion($this->orgA)->create());

    $participante->update(['nombres' => 'Ana', 'id_organizacion' => $this->orgB->getKey()]);
    $participante->delete();

    $fila = DB::table('participantes')->first();
    expect($fila->created_by)->toBe($this->actor->id)
        ->and($fila->deleted_by)->not->toBeNull()
        ->and($fila->deleted_at)->not->toBeNull()
        ->and($fila->id_organizacion)->toBe($this->orgA->getKey());
});

it('identidad y correo se repiten entre organizaciones, pero no dentro de una; varios sin ellos sí caben', function () {
    $datos = ['identidad' => '0801199900001', 'correo_electronico' => 'ana@x.test'];
    Participante::factory()->deOrganizacion($this->orgA)->create($datos);
    Participante::factory()->deOrganizacion($this->orgB)->create($datos);
    Participante::factory()->deOrganizacion($this->orgA)->count(2)->create(['identidad' => null, 'correo_electronico' => null]);

    expect(fn () => Participante::factory()->deOrganizacion($this->orgA)->create(['identidad' => $datos['identidad']]))->toThrow(UniqueConstraintViolationException::class)
        ->and(fn () => Participante::factory()->deOrganizacion($this->orgA)->create(['correo_electronico' => $datos['correo_electronico']]))->toThrow(UniqueConstraintViolationException::class);
});

it('calcula la edad sin guardarla', function (?string $nacimiento, ?int $edad) {
    $this->travelTo('2027-03-10 12:00');

    expect((new Participante(['fecha_nacimiento' => $nacimiento]))->edad())->toBe($edad);
})->with([
    'cumple hoy' => ['2000-03-10', 27],
    'cumple mañana' => ['2000-03-11', 26],
    'sin fecha' => [null, null],
]);

it('se relaciona con su organización y su sexo', function () {
    $participante = Participante::factory()->deOrganizacion($this->orgA)->create();
    $this->actingAs(User::factory()->deOrganizacion($this->orgA)->create());

    expect($participante->organizacion->is($this->orgA))->toBeTrue()
        ->and($participante->sexo->nombre_sexo)->toBe('Masculino')
        ->and($this->orgA->participantes()->count())->toBe(1)
        ->and($participante->sexo->participantes()->count())->toBe(1);
});
