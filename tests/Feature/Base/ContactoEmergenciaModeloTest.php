<?php

use App\Models\ContactoEmergencia;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Support\Inquilino;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->superadmin = User::factory()->superadministrador()->create();
    $this->actingAs($this->superadmin);
    $this->orgA = Organizacion::factory()->create();
    $this->orgB = Organizacion::factory()->create();
    $this->userA = User::factory()->deOrganizacion($this->orgA)->create();
    $this->ana = Participante::factory()->deOrganizacion($this->orgA)->create();
    $this->ajeno = Participante::factory()->deOrganizacion($this->orgB)->create();
    $this->deA = ContactoEmergencia::factory()->deParticipante($this->ana)->create(['nombre_contacto' => 'Rosa']);
    $this->deB = ContactoEmergencia::factory()->deParticipante($this->ajeno)->create(['telefono' => '9999-0000']);
    $this->actingAs($this->userA);
});

it('registra quién lo creó, lo modificó y lo borró, y el borrado es suave', function () {
    $this->deA->update(['parentesco' => 'Tía']);
    $this->deA->delete();

    $fila = DB::table('contactos_emergencia')->where('id_contacto', $this->deA->getKey())->first();
    expect($fila->created_by)->toBe($this->superadmin->id)
        ->and($fila->updated_by)->toBe($this->userA->id)
        ->and($fila->deleted_by)->toBe($this->userA->id)
        ->and($fila->deleted_at)->not->toBeNull();
});

it('el participante no se asigna en masa: sale de la relación', function () {
    $contacto = $this->ana->contactos()->create(['nombre_contacto' => 'Luis', 'telefono' => '9999-1111', 'id_participante' => $this->ajeno->getKey()]);

    expect($contacto->id_participante)->toBe($this->ana->getKey())
        ->and($contacto->participante->is($this->ana))->toBeTrue();
    $this->deA->update(['id_participante' => $this->ajeno->getKey()]);
    expect($this->deA->fresh()->id_participante)->toBe($this->ana->getKey());
});

it('solo se ven los contactos de participantes de la organización, y lo ajeno no se toca', function () {
    expect(ContactoEmergencia::pluck('nombre_contacto')->all())->toBe(['Rosa'])
        ->and(ContactoEmergencia::find($this->deB->getKey()))->toBeNull()
        ->and($this->ana->contactos()->count())->toBe(1);

    ContactoEmergencia::query()->update(['parentesco' => 'Cambiado']);
    ContactoEmergencia::query()->delete();

    $ajeno = DB::table('contactos_emergencia')->where('id_contacto', $this->deB->getKey())->first();
    expect($ajeno->parentesco)->not->toBe('Cambiado')->and($ajeno->deleted_at)->toBeNull();
});

it('sin inquilino no se ve ninguno', function () {
    auth()->logout();

    expect(ContactoEmergencia::count())->toBe(0);
});

it('lo de un participante en la papelera no aparece, y vuelve al restaurarlo', function () {
    $this->ana->delete();
    expect(ContactoEmergencia::count())->toBe(0);

    $this->ana->restore();
    expect(ContactoEmergencia::count())->toBe(1);
});

it('no se puede crear en un participante ajeno ni mover de participante', function () {
    expect(fn () => $this->ajeno->contactos()->create(['nombre_contacto' => 'Intruso', 'telefono' => '1']))->toThrow(LogicException::class, 'no es de la organización');

    Inquilino::como($this->orgA, function () {
        $this->deA->id_participante = $this->ajeno->getKey();
        expect(fn () => $this->deA->save())->toThrow(LogicException::class, 'no se puede cambiar');
    });
    expect(DB::table('contactos_emergencia')->count())->toBe(2);
});
