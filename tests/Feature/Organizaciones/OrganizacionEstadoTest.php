<?php

use App\Models\Organizacion;
use App\Models\PlanTarifa;
use App\Models\User;

/**
 * Activar y suspender organizaciones (RF-M0-05). La denegación a un usuario de organización se prueba
 * en Base/AutorizacionPlataformaTest. Que una organización suspendida no deje entrar a sus usuarios
 * (RF-MT-06) se prueba cuando existe users.id_organizacion.
 */
beforeEach(function () {
    $this->superadmin = User::factory()->superadministrador()->create();
    $this->actingAs($this->superadmin);
    $this->tarifa = PlanTarifa::factory()->modalidad(2)->create();
    $this->organizacion = Organizacion::factory()->deTarifa($this->tarifa)->create(['nombre_organizacion' => 'Iglesia Central']);
});

test('la pantalla de confirmación pregunta antes de suspender y no suspende', function () {
    $this->get(route('organizaciones.suspender', $this->organizacion))
        ->assertOk()
        ->assertSee('¿Suspender «Iglesia Central»?')
        ->assertSee('Sus usuarios no podrán entrar')
        ->assertSee(route('organizaciones.estado', $this->organizacion))
        ->assertSee('name="_method" value="PATCH"', false)
        ->assertSee('name="activa" value="0"', false);

    expect($this->organizacion->refresh()->activa)->toBeTrue();
});

test('suspender desactiva la organización, avisa y registra al actor', function () {
    $otro = User::factory()->superadministrador()->create();
    $this->actingAs($otro);

    $this->patch(route('organizaciones.estado', $this->organizacion), ['activa' => '0'])
        ->assertRedirect(route('organizaciones.index'))
        ->assertSessionHas('ok');

    $organizacion = $this->organizacion->refresh();
    expect($organizacion->activa)->toBeFalse()->and($organizacion->updated_by)->toBe($otro->id)
        ->and($organizacion->estado())->toBe('Inactiva');
});

test('activar la vuelve a dejar activa', function () {
    $this->organizacion->update(['activa' => false]);

    $this->patch(route('organizaciones.estado', $this->organizacion), ['activa' => '1'])
        ->assertRedirect(route('organizaciones.index'))
        ->assertSessionHas('ok');

    expect($this->organizacion->refresh()->activa)->toBeTrue();
});

test('repetir el mismo estado avisa y no escribe nada', function () {
    $otro = User::factory()->superadministrador()->create();
    $this->actingAs($otro);

    $this->patch(route('organizaciones.estado', $this->organizacion), ['activa' => '1'])
        ->assertRedirect(route('organizaciones.index'))
        ->assertSessionHas('aviso', '«Iglesia Central» ya estaba activa.')
        ->assertSessionMissing('ok');

    expect($this->organizacion->refresh()->updated_by)->toBeNull();

    $this->organizacion->update(['activa' => false]);
    $this->patch(route('organizaciones.estado', $this->organizacion), ['activa' => '0'])
        ->assertSessionHas('aviso', '«Iglesia Central» ya estaba suspendida.');
});

test('el estado tiene que venir explícito: sin valor no se suspende', function () {
    $this->patch(route('organizaciones.estado', $this->organizacion))->assertSessionHasErrors('activa');
    $this->patch(route('organizaciones.estado', $this->organizacion), ['activa' => ''])->assertSessionHasErrors('activa');
    $this->patch(route('organizaciones.estado', $this->organizacion), ['activa' => 'quizás'])->assertSessionHasErrors('activa');

    expect($this->organizacion->refresh()->activa)->toBeTrue();
});

test('cambiar el estado no toca los demás datos ni el vencimiento', function () {
    $this->organizacion->logo_path = 'logos/x.png';
    $this->organizacion->fecha_vencimiento = '2027-06-30';
    $this->organizacion->save();

    $this->patch(route('organizaciones.estado', $this->organizacion), ['activa' => '0']);

    $organizacion = $this->organizacion->refresh();
    expect($organizacion->fecha_vencimiento->toDateString())->toBe('2027-06-30')
        ->and($organizacion->logo_path)->toBe('logos/x.png')
        ->and($organizacion->nombre_organizacion)->toBe('Iglesia Central')
        ->and($organizacion->trashed())->toBeFalse();
});

test('el estado no se toma de campos extra de la petición', function () {
    $this->patch(route('organizaciones.estado', $this->organizacion), ['activa' => '0', 'nombre_organizacion' => 'Hackeada', 'slug' => 'otro', 'updated_by' => 999]);

    $organizacion = $this->organizacion->refresh();
    expect($organizacion->nombre_organizacion)->toBe('Iglesia Central')->and($organizacion->slug)->not->toBe('otro')
        ->and($organizacion->updated_by)->toBe($this->superadmin->id);
});

test('una organización borrada o inexistente da 404', function () {
    $this->get(route('organizaciones.suspender', 9999))->assertNotFound();
    $this->patch(route('organizaciones.estado', 9999), ['activa' => '0'])->assertNotFound();

    $this->organizacion->delete();
    $this->patch(route('organizaciones.estado', $this->organizacion->id_organizacion), ['activa' => '0'])->assertNotFound();
});

test('un visitante no puede suspender ni activar', function () {
    auth()->logout();

    $this->get(route('organizaciones.suspender', $this->organizacion))->assertRedirect(route('login'));
    $this->patch(route('organizaciones.estado', $this->organizacion), ['activa' => '0'])->assertRedirect(route('login'));
    expect($this->organizacion->refresh()->activa)->toBeTrue();
});

test('el listado ofrece Suspender a las activas y Activar a las inactivas', function () {
    $inactiva = Organizacion::factory()->deTarifa($this->tarifa)->inactiva()->create(['nombre_organizacion' => 'Colegio Norte']);

    $html = $this->get(route('organizaciones.index'))->getContent();

    expect($html)->toContain(route('organizaciones.suspender', $this->organizacion))
        ->not->toContain(route('organizaciones.suspender', $inactiva))
        ->toContain('action="'.route('organizaciones.estado', $inactiva).'"')
        ->not->toContain('action="'.route('organizaciones.estado', $this->organizacion).'"');
    expect($html)->toMatch('#name="_method" value="PATCH"#')->toContain('>Activar</button>');
});

test('el filtro de estado del listado separa activas de suspendidas tras el cambio', function () {
    $this->patch(route('organizaciones.estado', $this->organizacion), ['activa' => '0']);

    assertEnLista($this->get(route('organizaciones.index', ['activa' => '0'])), 'Iglesia Central');
    $this->get(route('organizaciones.index', ['activa' => '1']))->assertDontSee('Iglesia Central');
});
