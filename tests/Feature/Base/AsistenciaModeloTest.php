<?php

use App\Models\AsistenciaEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\User;
use Database\Factories\InscripcionFactory;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->actor = User::factory()->superadministrador()->create();
    $this->actingAs($this->actor);
    InscripcionFactory::asegurarEstado(EstadoInscripcion::CONFIRMADA);
    $this->inscripcion = Inscripcion::factory()->deEvento(Evento::factory()->create())->enEstado(EstadoInscripcion::CONFIRMADA)->create();
    $this->vista = fn () => DB::table('vista_asistencia_evento')->where('id_inscripcion', $this->inscripcion->getKey())->first();
});

it('guarda quién registró y cuándo, con su auditoría y borrado suave', function () {
    $asistencia = AsistenciaEvento::factory()->deInscripcion($this->inscripcion)->create();

    expect($asistencia->id_registrador)->toBe($this->actor->id)
        ->and($asistencia->created_by)->toBe($this->actor->id)
        ->and($asistencia->fecha_hora_entrada)->not->toBeNull();

    $asistencia->delete();

    expect(DB::table('asistencias_evento')->where('id_asistencia', $asistencia->getKey())->value('deleted_by'))->toBe($this->actor->id);
});

it('una sola por inscripción, también si está anulada (RN-13)', function () {
    AsistenciaEvento::factory()->deInscripcion($this->inscripcion)->create()->delete();

    AsistenciaEvento::factory()->deInscripcion($this->inscripcion)->create();
})->throws(UniqueConstraintViolationException::class);

it('nada es asignable en masa', function () {
    expect((new AsistenciaEvento)->getFillable())->toBe([])
        ->and((new AsistenciaEvento)->isFillable('id_registrador'))->toBeFalse()
        ->and((new AsistenciaEvento)->isFillable('fecha_hora_entrada'))->toBeFalse()
        ->and((new AsistenciaEvento)->isFillable('id_inscripcion'))->toBeFalse();
});

it('la vista da Ausente, Presente, y Ausente otra vez al anular', function () {
    expect(($this->vista)()->asistencia)->toBe('Ausente');

    $asistencia = AsistenciaEvento::factory()->deInscripcion($this->inscripcion)->create();
    expect(($this->vista)()->asistencia)->toBe('Presente')->and(($this->vista)()->id_registrador)->toBe($this->actor->id);

    $asistencia->delete();
    expect(($this->vista)()->asistencia)->toBe('Ausente');
});

it('la vista solo tiene Confirmadas sin borrar', function () {
    $this->inscripcion->delete();

    expect(($this->vista)())->toBeNull();
});
