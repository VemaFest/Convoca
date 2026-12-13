<?php

use App\Models\AsistenciaEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\User;
use App\Support\Inquilino;
use Database\Factories\InscripcionFactory;

beforeEach(function () {
    $this->actor = User::factory()->superadministrador()->create();
    $this->actingAs($this->actor);
    InscripcionFactory::asegurarEstado(EstadoInscripcion::CONFIRMADA);
    [$this->una, $this->otra] = [Organizacion::factory()->create(), Organizacion::factory()->create()];
    $this->inscripcion = fn (Organizacion $org) => Inscripcion::factory()->deEvento(Evento::factory()->deOrganizacion($org)->create())->enEstado(EstadoInscripcion::CONFIRMADA)->create();
    $this->mia = ($this->inscripcion)($this->una);
    $this->ajena = ($this->inscripcion)($this->otra);
    $this->asistenciaAjena = AsistenciaEvento::factory()->deInscripcion($this->ajena)->create();
    $this->asistencia = AsistenciaEvento::factory()->deInscripcion($this->mia)->create();
});

it('une la entrada con su inscripción y con quien la registró', function () {
    Inquilino::como($this->una, function (): void {
        $asistencia = AsistenciaEvento::findOrFail($this->asistencia->getKey());

        expect($asistencia->inscripcion->getKey())->toBe($this->mia->getKey())
            ->and($asistencia->registrador->id)->toBe($this->actor->id)
            ->and(Inscripcion::findOrFail($this->mia->getKey())->asistencia->getKey())->toBe($asistencia->getKey());
    });
});

it('anulada, la inscripción ya no la tiene', function () {
    Inquilino::como($this->una, function (): void {
        AsistenciaEvento::findOrFail($this->asistencia->getKey())->delete();

        expect(Inscripcion::findOrFail($this->mia->getKey())->asistencia)->toBeNull();
    });
});

it('cada organización ve solo las entradas de lo suyo', function () {
    Inquilino::como($this->una, function (): void {
        expect(AsistenciaEvento::pluck('id_asistencia')->all())->toBe([$this->asistencia->getKey()])
            ->and(AsistenciaEvento::withTrashed()->find($this->asistenciaAjena->getKey()))->toBeNull();
    });
});

it('no se cuelga de una inscripción ajena ni se muda a otra', function () {
    Inquilino::como($this->una, function (): void {
        $libre = ($this->inscripcion)($this->una);

        expect(function (): void {
            $nueva = new AsistenciaEvento;
            $nueva->id_inscripcion = $this->ajena->getKey();
            $nueva->id_registrador = $this->actor->id;
            $nueva->save();
        })->toThrow(LogicException::class);

        expect(function () use ($libre): void {
            $asistencia = AsistenciaEvento::findOrFail($this->asistencia->getKey());
            $asistencia->id_inscripcion = $libre->getKey();
            $asistencia->save();
        })->toThrow(LogicException::class);
    });
});
