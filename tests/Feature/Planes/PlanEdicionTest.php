<?php

use App\Models\Plan;
use App\Models\User;

/**
 * Edición de planes. La denegación a un usuario de organización se prueba en
 * Base/AutorizacionPlataformaTest.
 */
beforeEach(function () {
    $this->superadmin = User::factory()->superadministrador()->create();
    $this->actingAs($this->superadmin);
});

function planExistente(array $cambios = []): Plan
{
    return Plan::factory()->create(array_merge([
        'nombre_plan' => 'Estándar',
        'max_eventos' => 12,
        'max_participantes' => 1000,
        'incluye_gafetes' => true,
        'incluye_informes' => true,
    ], $cambios));
}

function datosEditados(array $cambios = []): array
{
    return array_merge([
        'nombre_plan' => 'Estándar',
        'max_eventos' => '12',
        'max_participantes' => '1000',
        'incluye_gafetes' => '1',
        'incluye_informes' => '1',
    ], $cambios);
}

test('el formulario de edición trae los valores actuales y las casillas marcadas', function () {
    $plan = planExistente(['max_eventos' => null, 'incluye_informes' => false]);

    $html = $this->get(route('planes.edit', $plan))->assertOk()->getContent();

    expect($html)
        ->toContain('value="Estándar"')
        ->toContain('value="1000"')
        ->toMatch('#id="incluye_gafetes"[^>]*checked#s')
        ->not->toMatch('#id="incluye_informes"[^>]*checked#s');
});

test('un visitante no puede editar', function () {
    $plan = planExistente();
    auth()->logout();

    $this->get(route('planes.edit', $plan))->assertRedirect(route('login'));
    $this->put(route('planes.update', $plan), datosEditados(['nombre_plan' => 'X']))->assertRedirect(route('login'));
    expect($plan->refresh()->nombre_plan)->toBe('Estándar');
});

test('los cambios se guardan y se vuelve al detalle con el aviso', function () {
    $plan = planExistente();

    $this->put(route('planes.update', $plan), datosEditados([
        'nombre_plan' => 'Estándar Plus', 'max_eventos' => '30', 'max_participantes' => '5000',
    ]))->assertRedirect(route('planes.show', $plan))->assertSessionHas('ok');

    $plan->refresh();
    expect($plan->nombre_plan)->toBe('Estándar Plus')
        ->and($plan->max_eventos)->toBe(30)
        ->and($plan->max_participantes)->toBe(5000);
});

test('desmarcar una casilla guarda falso aunque la clave no viaje en la petición', function () {
    // El único escenario donde el error se manifiesta: un true existente y una petición
    // sin esa clave en absoluto. En la creación el false por omisión lo enmascara.
    $plan = planExistente(['incluye_gafetes' => true, 'incluye_informes' => true]);

    $this->put(route('planes.update', $plan), [
        'nombre_plan' => 'Estándar',
        'max_eventos' => '12',
        'max_participantes' => '1000',
        // sin incluye_gafetes ni incluye_informes
    ])->assertSessionHasNoErrors();

    $plan->refresh();
    expect($plan->incluye_gafetes)->toBeFalse()->and($plan->incluye_informes)->toBeFalse();
});

test('marcar una casilla que estaba en falso la guarda en verdadero', function () {
    $plan = planExistente(['incluye_gafetes' => false, 'incluye_informes' => false]);

    $this->put(route('planes.update', $plan), datosEditados(['incluye_gafetes' => '1', 'incluye_informes' => '1']));

    $plan->refresh();
    expect($plan->incluye_gafetes)->toBeTrue()->and($plan->incluye_informes)->toBeTrue();
});

test('vaciar un límite lo deja sin límite', function () {
    $plan = planExistente();

    $this->put(route('planes.update', $plan), datosEditados(['max_eventos' => '', 'max_participantes' => '']));

    $plan->refresh();
    expect($plan->max_eventos)->toBeNull()->and($plan->max_participantes)->toBeNull();
});

test('conservar el propio nombre, o cambiarle las mayúsculas, no es un duplicado', function () {
    $plan = planExistente();

    $this->put(route('planes.update', $plan), datosEditados())->assertSessionHasNoErrors();
    $this->put(route('planes.update', $plan), datosEditados(['nombre_plan' => 'ESTÁNDAR']))->assertSessionHasNoErrors();

    expect($plan->refresh()->nombre_plan)->toBe('ESTÁNDAR');
});

test('el nombre de otro plan activo se rechaza', function () {
    Plan::factory()->create(['nombre_plan' => 'Gratuito']);
    $plan = planExistente();

    $this->put(route('planes.update', $plan), datosEditados(['nombre_plan' => 'Gratuito']))
        ->assertSessionHasErrors(['nombre_plan' => 'Ya existe un plan con ese nombre.']);

    expect($plan->refresh()->nombre_plan)->toBe('Estándar');
});

test('el nombre de un plan en la papelera se rechaza con el mensaje que dice qué hacer', function () {
    Plan::factory()->create(['nombre_plan' => 'Gratuito'])->delete();
    $plan = planExistente();

    $this->put(route('planes.update', $plan), datosEditados(['nombre_plan' => 'Gratuito']))
        ->assertSessionHasErrors(['nombre_plan' => 'Ya existe un plan con ese nombre en la papelera; restauralo en vez de renombrar este.']);
});

test('las reglas del nombre y de los límites valen también al editar', function (string $campo, string $valor) {
    $plan = planExistente();

    $this->put(route('planes.update', $plan), datosEditados([$campo => $valor]))->assertSessionHasErrors($campo);

    expect($plan->refresh()->only(['nombre_plan', 'max_eventos', 'max_participantes']))
        ->toBe(['nombre_plan' => 'Estándar', 'max_eventos' => 12, 'max_participantes' => 1000]);
})->with([
    'nombre vacío' => ['nombre_plan', ''],
    'nombre de 61 caracteres' => ['nombre_plan', str_repeat('a', 61)],
    'eventos en 0' => ['max_eventos', '0'],
    'eventos decimal' => ['max_eventos', '2.5'],
    'participantes negativo' => ['max_participantes', '-1'],
    'participantes fuera de INT' => ['max_participantes', '2147483648'],
]);

test('editar conserva al creador y registra al actor como último editor', function () {
    $plan = planExistente();
    $creador = $plan->created_by;
    $otro = User::factory()->superadministrador()->create();

    $this->actingAs($otro)->put(route('planes.update', $plan), datosEditados(['nombre_plan' => 'Otro nombre']));

    $plan->refresh();
    expect($plan->created_by)->toBe($creador)
        ->and($plan->updated_by)->toBe($otro->id);
});

test('el cliente no puede cambiar la atribución ni la llave', function () {
    $plan = planExistente();
    $id = $plan->id_plan;
    $creador = $plan->created_by;

    $this->put(route('planes.update', $plan), datosEditados([
        'nombre_plan' => 'Renombrado', 'created_by' => 999, 'updated_by' => 999, 'deleted_by' => 999, 'id_plan' => 77,
    ]));

    $plan = Plan::findOrFail($id);
    expect($plan->created_by)->toBe($creador)
        ->and($plan->updated_by)->toBe($this->superadmin->id)
        ->and($plan->deleted_by)->toBeNull()
        ->and(Plan::whereKey(77)->exists())->toBeFalse();
});

test('con datos inválidos el formulario vuelve con los errores y lo escrito', function () {
    $plan = planExistente();

    $this->from(route('planes.edit', $plan))
        ->put(route('planes.update', $plan), datosEditados(['nombre_plan' => 'Cambiado', 'max_eventos' => '0']))
        ->assertRedirect(route('planes.edit', $plan));

    $this->get(route('planes.edit', $plan))
        ->assertSee('Revisá 1 campo')
        ->assertSee('value="Cambiado"', false)
        ->assertSee('aria-invalid="true"', false);
});

test('un plan borrado no se puede editar', function () {
    $plan = planExistente();
    $plan->delete();

    $this->get(route('planes.edit', $plan->id_plan))->assertNotFound();
    $this->put(route('planes.update', $plan->id_plan), datosEditados())->assertNotFound();
});

test('el listado y el detalle ofrecen Editar', function () {
    $plan = planExistente();

    $this->get(route('planes.index'))->assertSee(route('planes.edit', $plan));
    $this->get(route('planes.show', $plan))->assertSee(route('planes.edit', $plan));
});

test('la política deja editar al Superadministrador', function () {
    expect($this->superadmin->can('update', planExistente()))->toBeTrue();
});
