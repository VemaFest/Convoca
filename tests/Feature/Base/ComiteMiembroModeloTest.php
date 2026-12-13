<?php

use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\RolComite;
use App\Models\User;
use App\Support\Inquilino;
use Database\Factories\ComiteMiembroFactory;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->superadmin = User::factory()->superadministrador()->create();
    $this->actingAs($this->superadmin);
    ComiteMiembroFactory::asegurarRol(RolComite::MIEMBRO);
    $this->orgA = Organizacion::factory()->create();
    $this->orgB = Organizacion::factory()->create();
    $this->userA = User::factory()->deOrganizacion($this->orgA)->create();
    $evento = Evento::factory()->deOrganizacion($this->orgA)->create();
    $this->comite = ComiteEvento::factory()->deEvento($evento)->create();
    $this->otroComite = ComiteEvento::factory()->deEvento($evento)->create();
    $this->comiteB = ComiteEvento::factory()->deEvento(Evento::factory()->deOrganizacion($this->orgB)->create())->create();
    $this->ana = Participante::factory()->deOrganizacion($this->orgA)->create();
    $this->deA = ComiteMiembro::factory()->deComite($this->comite)->deParticipante($this->ana)->create();
    $this->deB = ComiteMiembro::factory()->deComite($this->comiteB)->create();
    $this->actingAs($this->userA);
});

it('nace como Miembro y registra quién lo creó, lo modificó y lo quitó, con borrado suave', function () {
    expect($this->deA->id_rol_comite)->toBe(RolComite::MIEMBRO);
    ComiteMiembroFactory::asegurarRol(RolComite::COORDINADOR);
    $this->deA->update(['id_rol_comite' => RolComite::COORDINADOR]);
    $this->deA->delete();

    $fila = DB::table('comite_miembros')->where('id_miembro', $this->deA->getKey())->first();
    expect($fila->created_by)->toBe($this->superadmin->id)
        ->and($fila->updated_by)->toBe($this->userA->id)
        ->and($fila->deleted_by)->toBe($this->userA->id)
        ->and($fila->deleted_at)->not->toBeNull();
});

it('solo se ven los de comités de la organización, y lo ajeno no se toca', function () {
    expect(ComiteMiembro::pluck('id_miembro')->all())->toBe([$this->deA->getKey()])
        ->and(ComiteMiembro::find($this->deB->getKey()))->toBeNull();

    ComiteMiembro::query()->delete();

    expect(DB::table('comite_miembros')->where('id_miembro', $this->deB->getKey())->value('deleted_at'))->toBeNull();
});

it('sin inquilino no se ve ninguno', function () {
    auth()->logout();

    expect(ComiteMiembro::count())->toBe(0);
});

it('lo de un comité en la papelera no aparece, y vuelve al restaurarlo', function () {
    $this->comite->delete();
    expect(ComiteMiembro::count())->toBe(0);

    $this->comite->restore();
    expect(ComiteMiembro::count())->toBe(1);
});

it('el comité y el participante no se asignan en masa, y no se cambia de comité', function () {
    $nuevo = new ComiteMiembro(['id_comite' => $this->comiteB->getKey(), 'id_participante' => $this->ana->getKey()]);
    expect($nuevo->id_comite)->toBeNull()->and($nuevo->id_participante)->toBeNull();
    $nuevo->id_comite = $this->comiteB->getKey();
    $nuevo->id_participante = $this->ana->getKey();
    expect(fn () => $nuevo->save())->toThrow(LogicException::class, 'no es de la organización');

    Inquilino::como($this->orgA, function () {
        $this->deA->id_comite = $this->otroComite->getKey();
        expect(fn () => $this->deA->save())->toThrow(LogicException::class, 'no se puede cambiar');
    });
});

it('una persona no está dos veces en un comité, ni con la anterior quitada; en otro comité sí (RF-M5-03, RF-M5-04)', function () {
    $sumar = fn (ComiteEvento $comite) => ComiteMiembro::factory()->deComite($comite)->deParticipante($this->ana)->create();

    expect(fn () => $sumar($this->comite))->toThrow(UniqueConstraintViolationException::class);
    $this->deA->delete();
    expect(fn () => $sumar($this->comite))->toThrow(UniqueConstraintViolationException::class);
    expect($sumar($this->otroComite)->exists)->toBeTrue();
});

it('no suma a un participante de otra organización, ni sin scope, ni deja cambiarlo (RN-02)', function () {
    $ajeno = DB::table('comite_miembros')->where('id_miembro', $this->deB->getKey())->value('id_participante');

    $sumar = function () use ($ajeno) {
        $miembro = $this->otroComite->miembros()->make();
        $miembro->id_participante = $ajeno;
        $miembro->save();
    };
    expect($sumar)->toThrow(LogicException::class, 'no es de la organización');
    $this->actingAs($this->superadmin);
    expect(fn () => Inquilino::entreOrganizaciones($sumar))->toThrow(LogicException::class, 'no es de la organización');

    Inquilino::como($this->orgA, function () use ($ajeno) {
        $this->deA->id_participante = $ajeno;
        expect(fn () => $this->deA->save())->toThrow(LogicException::class, 'no se puede cambiar');
    });
    expect(DB::table('comite_miembros')->count())->toBe(2);
});

it('el comité tiene sus miembros, y cada uno su persona, su rol y su comité', function () {
    $miembro = $this->comite->miembros()->sole();

    expect($miembro->participante->is($this->ana))->toBeTrue()
        ->and($miembro->rol->nombre_rol_comite)->toBe('Miembro')
        ->and($miembro->comite->is($this->comite))->toBeTrue();

    $this->ana->delete();
    expect($this->comite->miembros()->sole()->participante)->not->toBeNull();
});
