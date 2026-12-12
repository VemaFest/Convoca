<?php

use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\User;
use Illuminate\Database\QueryException;

/**
 * Una tarifa por pareja (plan, modalidad). El UNIQUE de la base cuenta las filas
 * borradas, así que la validación también las cuenta y dice qué hacer.
 */
beforeEach(function () {
    $this->actingAs(User::factory()->superadministrador()->create());
    $this->plan = Plan::factory()->create();

    foreach ([1, 2, 3, 4] as $modalidad) {
        PlanTarifa::factory()->modalidad($modalidad)->make();
    }
});

test('una modalidad que el plan ya tiene se rechaza con el error en el campo, sin 500', function () {
    PlanTarifa::factory()->modalidad(2)->create(['id_plan' => $this->plan->id_plan]);

    $this->from(route('planes.tarifas.create', $this->plan))
        ->post(route('planes.tarifas.store', $this->plan), ['id_modalidad' => 2, 'precio' => '10'])
        ->assertRedirect(route('planes.tarifas.create', $this->plan))
        ->assertSessionHasErrors(['id_modalidad' => 'Este plan ya tiene una tarifa en esa modalidad.']);

    expect(PlanTarifa::where('id_plan', $this->plan->id_plan)->count())->toBe(1);
});

test('si la tarifa está en la papelera el mensaje manda a restaurarla', function () {
    PlanTarifa::factory()->modalidad(2)->create(['id_plan' => $this->plan->id_plan])->delete();

    $this->post(route('planes.tarifas.store', $this->plan), ['id_modalidad' => 2])
        ->assertSessionHasErrors(['id_modalidad' => 'Este plan ya tuvo una tarifa en esa modalidad y está en la papelera; restauralo en vez de crear otra.']);

    expect(PlanTarifa::withTrashed()->where('id_plan', $this->plan->id_plan)->count())->toBe(1);
});

test('la misma modalidad en otro plan sí se puede', function () {
    PlanTarifa::factory()->modalidad(2)->create(['id_plan' => Plan::factory()->create()->id_plan]);

    $this->post(route('planes.tarifas.store', $this->plan), ['id_modalidad' => 2])->assertSessionHasNoErrors();

    expect(PlanTarifa::where('id_plan', $this->plan->id_plan)->count())->toBe(1);
});

test('otra modalidad en el mismo plan sí se puede', function () {
    PlanTarifa::factory()->modalidad(2)->create(['id_plan' => $this->plan->id_plan]);

    $this->post(route('planes.tarifas.store', $this->plan), ['id_modalidad' => 3])->assertSessionHasNoErrors();

    expect(PlanTarifa::where('id_plan', $this->plan->id_plan)->count())->toBe(2);
});

test('el UNIQUE de la base sigue siendo la última barrera', function () {
    PlanTarifa::factory()->modalidad(2)->create(['id_plan' => $this->plan->id_plan]);

    expect(fn () => PlanTarifa::create(['id_plan' => $this->plan->id_plan, 'id_modalidad' => 2]))
        ->toThrow(QueryException::class);
});
