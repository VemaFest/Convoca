<?php

use App\Models\ModalidadCobro;
use App\Models\Organizacion;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

beforeEach(function () {
    $this->actingAs(User::factory()->superadministrador()->create());
});

test('una organización pertenece a un plan y a una modalidad', function () {
    $tarifa = PlanTarifa::factory()->modalidad(3)->create();
    $organizacion = Organizacion::factory()->deTarifa($tarifa)->create();

    expect($organizacion->plan())->toBeInstanceOf(BelongsTo::class)
        ->and($organizacion->plan->id_plan)->toBe($tarifa->id_plan)
        ->and($organizacion->modalidad->nombre_modalidad)->toBe('Anual');
});

test('un plan y una modalidad tienen muchas organizaciones', function () {
    $tarifa = PlanTarifa::factory()->modalidad(2)->create();
    Organizacion::factory()->count(2)->deTarifa($tarifa)->create();
    Organizacion::factory()->create(); // otra tarifa, otro plan

    expect($tarifa->plan->organizaciones())->toBeInstanceOf(HasMany::class)
        ->and($tarifa->plan->organizaciones)->toHaveCount(2)
        ->and(ModalidadCobro::find(2)->organizaciones->count())->toBeGreaterThanOrEqual(2);
});

test('la tarifa de una organización es la fila con su mismo par plan y modalidad', function () {
    $plan = Plan::factory()->create();
    PlanTarifa::factory()->modalidad(2)->create(['id_plan' => $plan->id_plan]);
    $anual = PlanTarifa::factory()->modalidad(3)->create(['id_plan' => $plan->id_plan]);
    PlanTarifa::factory()->modalidad(3)->create(); // otra tarifa Anual, de otro plan

    $organizacion = Organizacion::factory()->deTarifa($anual)->create();

    // Ni la primera tarifa del plan, ni otra con la misma modalidad: el par completo.
    expect($organizacion->tarifa()->id_tarifa)->toBe($anual->id_tarifa);
});

test('la tarifa se encuentra aunque esté en la papelera: la organización sigue apuntando a ella', function () {
    $tarifa = PlanTarifa::factory()->create();
    $organizacion = Organizacion::factory()->deTarifa($tarifa)->create();

    $tarifa->delete();

    expect($organizacion->tarifa()->id_tarifa)->toBe($tarifa->id_tarifa)->and($organizacion->tarifa()->trashed())->toBeTrue();
});

test('las organizaciones que usan una tarifa son las de su mismo par, ni más ni menos', function () {
    $plan = Plan::factory()->create();
    $mensual = PlanTarifa::factory()->modalidad(2)->create(['id_plan' => $plan->id_plan]);
    $anual = PlanTarifa::factory()->modalidad(3)->create(['id_plan' => $plan->id_plan]);

    Organizacion::factory()->count(2)->deTarifa($mensual)->create();
    Organizacion::factory()->deTarifa($anual)->create();
    Organizacion::factory()->deTarifa(PlanTarifa::factory()->modalidad(2)->create())->create(); // otro plan, misma modalidad

    expect($mensual->organizacionesQueLaUsan()->count())->toBe(2)
        ->and($anual->organizacionesQueLaUsan()->count())->toBe(1);
});

test('borrar un plan o una tarifa no toca a sus organizaciones: no hay cascada lógica', function () {
    $tarifa = PlanTarifa::factory()->create();
    $organizacion = Organizacion::factory()->deTarifa($tarifa)->create();

    $tarifa->delete();
    $tarifa->plan->delete();

    expect($organizacion->refresh()->trashed())->toBeFalse()->and($organizacion->deleted_by)->toBeNull();
});
