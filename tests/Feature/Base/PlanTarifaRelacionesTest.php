<?php

use App\Models\ModalidadCobro;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

beforeEach(function () {
    $this->actingAs(User::factory()->superadministrador()->create());
});

test('una tarifa pertenece a un plan y a una modalidad', function () {
    $plan = Plan::factory()->create(['nombre_plan' => 'Estándar']);
    $tarifa = PlanTarifa::factory()->modalidad(3)->create(['id_plan' => $plan->id_plan]);

    expect($tarifa->plan())->toBeInstanceOf(BelongsTo::class)
        ->and($tarifa->plan->nombre_plan)->toBe('Estándar')
        ->and($tarifa->modalidad->nombre_modalidad)->toBe('Anual');
});

test('un plan tiene muchas tarifas, una por modalidad', function () {
    $plan = Plan::factory()->create();
    PlanTarifa::factory()->modalidad(2)->create(['id_plan' => $plan->id_plan]);
    PlanTarifa::factory()->modalidad(3)->create(['id_plan' => $plan->id_plan]);
    PlanTarifa::factory()->modalidad(2)->create();

    expect($plan->tarifas())->toBeInstanceOf(HasMany::class)
        ->and($plan->tarifas->pluck('id_modalidad')->sort()->values()->all())->toBe([2, 3]);
});

test('una modalidad tiene muchas tarifas', function () {
    PlanTarifa::factory()->modalidad(2)->count(2)->create();
    PlanTarifa::factory()->modalidad(3)->create();

    expect(ModalidadCobro::find(2)->tarifas)->toHaveCount(2)
        ->and(ModalidadCobro::find(3)->tarifas)->toHaveCount(1);
});

test('las tarifas borradas no aparecen en la relación del plan', function () {
    $plan = Plan::factory()->create();
    PlanTarifa::factory()->modalidad(2)->create(['id_plan' => $plan->id_plan]);
    PlanTarifa::factory()->modalidad(3)->create(['id_plan' => $plan->id_plan])->delete();

    expect($plan->tarifas)->toHaveCount(1)
        ->and($plan->tarifas()->withTrashed()->count())->toBe(2);
});

test('borrar un plan no toca sus tarifas: no hay cascada lógica', function () {
    $plan = Plan::factory()->create();
    $tarifa = PlanTarifa::factory()->create(['id_plan' => $plan->id_plan]);

    $plan->delete();

    expect($tarifa->refresh()->trashed())->toBeFalse()
        ->and($tarifa->deleted_by)->toBeNull();

    $plan->restore();

    expect($plan->tarifas()->count())->toBe(1);
});
