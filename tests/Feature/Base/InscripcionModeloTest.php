<?php

use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Support\Inquilino;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->superadmin = User::factory()->superadministrador()->create();
    $this->actingAs($this->superadmin);
    $this->orgA = Organizacion::factory()->create();
    $this->orgB = Organizacion::factory()->create();
    $this->userA = User::factory()->deOrganizacion($this->orgA)->create();
    $this->eventoA = Evento::factory()->deOrganizacion($this->orgA)->create();
    $this->eventoB = Evento::factory()->deOrganizacion($this->orgB)->create();
    $this->ana = Participante::factory()->deOrganizacion($this->orgA)->create();
    $this->ajeno = Participante::factory()->deOrganizacion($this->orgB)->create();
    $this->deA = Inscripcion::factory()->deEvento($this->eventoA)->deParticipante($this->ana)->create();
    $this->deB = Inscripcion::factory()->deEvento($this->eventoB)->deParticipante($this->ajeno)->create();
    $this->otra = Participante::factory()->deOrganizacion($this->orgA)->create();
    $this->actingAs($this->userA);
});

/** Arma una inscripción sin pasar por la fábrica, como lo hará el servicio. */
function inscribirDirecto(Evento $evento, Participante $participante, array $datos = []): Inscripcion
{
    $inscripcion = new Inscripcion($datos);
    $inscripcion->id_evento = $evento->getKey();
    $inscripcion->id_participante = $participante->getKey();
    $inscripcion->save();

    return $inscripcion;
}

it('registra quién la creó, la modificó y la borró, y el borrado es suave', function () {
    $this->deA->update(['observaciones' => 'Llega tarde']);
    $this->deA->delete();

    $fila = DB::table('inscripciones')->where('id_inscripcion', $this->deA->getKey())->first();
    expect($fila->created_by)->toBe($this->superadmin->id)
        ->and($fila->updated_by)->toBe($this->userA->id)
        ->and($fila->deleted_by)->toBe($this->userA->id)
        ->and($fila->deleted_at)->not->toBeNull();
});

it('nace Pendiente, sin monto y con la fecha de hoy', function () {
    $nueva = inscribirDirecto($this->eventoA, $this->otra)->fresh();

    expect($nueva->id_estado_inscripcion)->toBe(EstadoInscripcion::PENDIENTE)
        ->and($nueva->monto)->toBe('0.00')
        ->and($nueva->fecha_inscripcion->toDateString())->toBe(DB::scalar('select current_date'));
});

it('el evento, el participante, el monto, el estado y el código no se asignan en masa', function () {
    $antes = $this->deA->fresh()->getAttributes();

    $this->deA->update(['id_evento' => $this->eventoB->getKey(), 'id_participante' => $this->ajeno->getKey(), 'monto' => 999, 'id_estado_inscripcion' => 2, 'codigo_qr' => 'x']);

    expect($this->deA->fresh()->only(['id_evento', 'id_participante', 'monto', 'id_estado_inscripcion', 'codigo_qr']))
        ->toEqual(collect($antes)->only(['id_evento', 'id_participante', 'monto', 'id_estado_inscripcion', 'codigo_qr'])->all());
});

it('solo se ven las de eventos de la organización, y lo ajeno no se toca', function () {
    expect(Inscripcion::pluck('id_inscripcion')->all())->toBe([$this->deA->getKey()]);

    Inscripcion::query()->update(['observaciones' => 'Cambiado']);
    Inscripcion::query()->delete();

    $ajena = DB::table('inscripciones')->where('id_inscripcion', $this->deB->getKey())->first();
    expect($ajena->observaciones)->toBeNull()->and($ajena->deleted_at)->toBeNull();
});

it('sin inquilino no se ve ninguna, y lo de un evento en la papelera tampoco', function () {
    $this->eventoA->delete();
    expect(Inscripcion::count())->toBe(0);
    $this->eventoA->restore();
    expect(Inscripcion::count())->toBe(1);

    auth()->logout();
    expect(Inscripcion::count())->toBe(0);
});

it('no admite un participante de otra organización, ni uno en la papelera', function () {
    expect(fn () => inscribirDirecto($this->eventoA, $this->ajeno))->toThrow(LogicException::class, 'no es de la organización del evento');

    $this->actingAs($this->superadmin);
    expect(fn () => Inquilino::entreOrganizaciones(fn () => inscribirDirecto($this->eventoA, $this->ajeno)))->toThrow(LogicException::class);

    $this->actingAs($this->userA);
    $this->otra->delete();
    expect(fn () => inscribirDirecto($this->eventoA, $this->otra))->toThrow(LogicException::class);

    expect(DB::table('inscripciones')->count())->toBe(2);
});

it('no admite un evento ajeno, ni cambiar de evento o de participante', function () {
    expect(fn () => inscribirDirecto($this->eventoB, $this->otra))->toThrow(LogicException::class);

    Inquilino::como($this->orgA, function () {
        $this->deA->id_participante = $this->otra->getKey();
        expect(fn () => $this->deA->save())->toThrow(LogicException::class, 'no se puede cambiar');

        $this->deA->refresh()->id_evento = $this->eventoB->getKey();
        expect(fn () => $this->deA->save())->toThrow(LogicException::class, 'no se puede cambiar');
    });
});

it('la base impide inscribir dos veces y un monto negativo', function () {
    expect(fn () => inscribirDirecto($this->eventoA, $this->ana))->toThrow(QueryException::class, 'uq_inscripcion_evento_participante')
        ->and(fn () => DB::table('inscripciones')->where('id_inscripcion', $this->deA->getKey())->update(['monto' => -1]))->toThrow(QueryException::class, 'chk_inscripcion_monto');
});

it('se navega desde y hacia el evento, el participante y el estado', function () {
    expect($this->deA->evento->is($this->eventoA))->toBeTrue()
        ->and($this->deA->participante->is($this->ana))->toBeTrue()
        ->and($this->deA->estado->nombre_estado_inscripcion)->toBe('Pendiente')
        ->and($this->eventoA->inscripciones()->pluck('id_inscripcion')->all())->toBe([$this->deA->getKey()])
        ->and($this->ana->inscripciones()->pluck('id_inscripcion')->all())->toBe([$this->deA->getKey()])
        ->and(EstadoInscripcion::find(EstadoInscripcion::PENDIENTE)->inscripciones()->pluck('id_inscripcion')->all())->toBe([$this->deA->getKey()]);
});

it('sigue nombrando a un participante que se borró después', function () {
    $this->ana->delete();

    expect($this->deA->fresh()->participante->is($this->ana))->toBeTrue();
});

it('genera un código de 64 caracteres, distinto en cada una y sin relación con el id', function () {
    $nueva = inscribirDirecto($this->eventoA, $this->otra);

    expect($nueva->codigo_qr)->toMatch('/^[A-Za-z0-9]{64}$/')
        ->and($nueva->codigo_qr)->not->toBe($this->deA->codigo_qr);
});

it('no repite un código, aunque sea de otra organización o de una borrada', function () {
    $ajeno = DB::table('inscripciones')->where('id_inscripcion', $this->deB->getKey())->value('codigo_qr');
    $borrado = $this->deA->codigo_qr;
    $this->deA->delete();
    $libre = str_repeat('z', 64);
    Str::createRandomStringsUsingSequence([$ajeno, $borrado, $libre]);

    expect(inscribirDirecto($this->eventoA, $this->otra)->codigo_qr)->toBe($libre);

    Str::createRandomStringsNormally();
});
