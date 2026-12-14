<?php

use App\Models\Plan;
use App\Models\User;

/**
 * Creación de planes. La denegación a un usuario de organización se prueba en
 * Base/AutorizacionPlataformaTest.
 */
beforeEach(function () {
    $this->superadmin = User::factory()->superadministrador()->create();
    $this->actingAs($this->superadmin);
});

function datosDePlan(array $cambios = []): array
{
    return array_merge([
        'nombre_plan' => 'Básico',
        'max_eventos' => '5',
        'max_participantes' => '200',
        'incluye_gafetes' => '1',
    ], $cambios);
}

test('el formulario de creación se muestra al Superadministrador', function () {
    $this->get(route('planes.create'))
        ->assertOk()
        ->assertSee('Nuevo plan')
        ->assertSee('name="nombre_plan"', false)
        ->assertSee('Vacío = sin límite.');
});

test('un visitante no puede ver ni enviar el formulario', function () {
    auth()->logout();

    $this->get(route('planes.create'))->assertRedirect(route('login'));
    $this->post(route('planes.store'), datosDePlan())->assertRedirect(route('login'));
    expect(Plan::count())->toBe(0);
});

test('un plan válido se crea, se atribuye al actor y se avisa', function () {
    $this->post(route('planes.store'), datosDePlan())
        ->assertRedirect(route('planes.tarifas.index', Plan::sole()))
        ->assertSessionHas('ok');

    $plan = Plan::firstOrFail();
    expect($plan->nombre_plan)->toBe('Básico')
        ->and($plan->max_eventos)->toBe(5)
        ->and($plan->max_participantes)->toBe(200)
        ->and($plan->incluye_gafetes)->toBeTrue()
        ->and($plan->incluye_informes)->toBeFalse()
        ->and($plan->created_by)->toBe($this->superadmin->id);
});

test('los límites vacíos se guardan como nulos, es decir, sin límite', function () {
    $this->post(route('planes.store'), datosDePlan(['max_eventos' => '', 'max_participantes' => '']));

    $plan = Plan::firstOrFail();
    expect($plan->max_eventos)->toBeNull()->and($plan->max_participantes)->toBeNull();
});

test('las casillas sin marcar se guardan como falso y las marcadas como verdadero', function () {
    $this->post(route('planes.store'), [
        'nombre_plan' => 'Completo', 'incluye_gafetes' => '1', 'incluye_informes' => '1',
    ]);
    $this->post(route('planes.store'), ['nombre_plan' => 'Mínimo']);

    expect(Plan::where('nombre_plan', 'Completo')->first()->only(['incluye_gafetes', 'incluye_informes']))
        ->toBe(['incluye_gafetes' => true, 'incluye_informes' => true])
        ->and(Plan::where('nombre_plan', 'Mínimo')->first()->only(['incluye_gafetes', 'incluye_informes']))
        ->toBe(['incluye_gafetes' => false, 'incluye_informes' => false]);
});

test('el nombre es obligatorio y de hasta 60 caracteres', function () {
    $this->post(route('planes.store'), datosDePlan(['nombre_plan' => '']))->assertSessionHasErrors('nombre_plan');
    $this->post(route('planes.store'), datosDePlan(['nombre_plan' => str_repeat('a', 61)]))->assertSessionHasErrors('nombre_plan');

    expect(Plan::count())->toBe(0);
});

test('un nombre repetido se rechaza con un mensaje que no es el de la papelera', function () {
    Plan::factory()->create(['nombre_plan' => 'Básico']);

    $this->post(route('planes.store'), datosDePlan())
        ->assertSessionHasErrors(['nombre_plan' => 'Ya existe un plan con ese nombre.']);

    expect(Plan::count())->toBe(1);
});

test('un nombre que está en la papelera se rechaza y el mensaje dice qué hacer', function () {
    Plan::factory()->create(['nombre_plan' => 'Básico'])->delete();

    $this->post(route('planes.store'), datosDePlan())
        ->assertSessionHasErrors(['nombre_plan' => 'Ya existe un plan con ese nombre en la papelera; restauralo en vez de crear uno nuevo.']);

    expect(Plan::withTrashed()->count())->toBe(1);
});

test('el nombre repetido no distingue mayúsculas, igual que la base', function () {
    Plan::factory()->create(['nombre_plan' => 'Estándar']);

    $this->post(route('planes.store'), datosDePlan(['nombre_plan' => 'ESTÁNDAR']))->assertSessionHasErrors('nombre_plan');
});

test('los límites tienen que ser enteros de al menos 1', function (string $campo, string $valor) {
    $this->post(route('planes.store'), datosDePlan([$campo => $valor]))->assertSessionHasErrors($campo);

    expect(Plan::count())->toBe(0);
})->with([
    'eventos en 0' => ['max_eventos', '0'],
    'eventos negativo' => ['max_eventos', '-3'],
    'eventos decimal' => ['max_eventos', '2.5'],
    'eventos texto' => ['max_eventos', 'muchos'],
    'eventos fuera de INT' => ['max_eventos', '2147483648'],
    'participantes en 0' => ['max_participantes', '0'],
    'participantes negativo' => ['max_participantes', '-1'],
    'participantes texto' => ['max_participantes', 'x'],
]);

test('el cliente no puede atribuir la creación a otro usuario', function () {
    $this->post(route('planes.store'), datosDePlan(['created_by' => 999, 'updated_by' => 999, 'id_plan' => 50]));

    $plan = Plan::firstOrFail();
    expect($plan->created_by)->toBe($this->superadmin->id)
        ->and($plan->updated_by)->toBeNull()
        ->and($plan->id_plan)->not->toBe(50);
});

test('con datos inválidos el formulario vuelve con los errores y lo escrito', function () {
    $this->from(route('planes.create'))->post(route('planes.store'), datosDePlan(['nombre_plan' => 'Prueba', 'max_eventos' => '0']))
        ->assertRedirect(route('planes.create'));

    $this->get(route('planes.create'))
        ->assertSee('Revisá 1 campo')
        ->assertSee('value="Prueba"', false)
        ->assertSee('aria-invalid="true"', false)
        ->assertSee('id="max_eventos-error"', false);
});

test('la política deja crear al Superadministrador', function () {
    expect($this->superadmin->can('create', Plan::class))->toBeTrue()
        ->and($this->superadmin->can('viewAny', Plan::class))->toBeTrue();
});

test('al crear desde el diálogo, navega a las tarifas aunque detrás haya una lista', function () {
    $respuesta = $this->post(route('planes.store'), datosDePlan(), ['X-Dialogo' => '/planes/create'])
        ->assertNoContent();

    expect($respuesta->headers->get('X-Dialogo-Destino'))->toBe(route('planes.tarifas.index', Plan::sole()));
});

test('al editar, lo desmarcado sigue desmarcado cuando el formulario vuelve con un error', function () {
    $plan = Plan::factory()->create(['incluye_gafetes' => true]);

    $this->from(route('planes.edit', $plan))
        ->followingRedirects()
        ->put(route('planes.update', $plan), ['nombre_plan' => ''])
        ->assertOk()
        ->assertDontSee('checked', false);
});
