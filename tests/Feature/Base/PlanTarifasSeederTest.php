<?php

use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PlanTarifasSeeder;
use Illuminate\Support\Facades\Auth;

test('el seeder crea las cuatro tarifas de la fase 7 del esquema', function () {
    $this->seed(DatabaseSeeder::class);

    $tarifas = PlanTarifa::orderBy('id_tarifa')->get()->map(fn ($t) => [$t->id_plan, $t->id_modalidad, $t->precio])->all();

    // Solo Gratuito lleva precio; las otras tres son «por definir» (NULL), no cero.
    expect($tarifas)->toBe([
        [1, 1, '0.00'],
        [2, 2, null],
        [2, 3, null],
        [3, 4, null],
    ]);
});

test('la siembra atribuye la creación al Superadministrador sembrado', function () {
    $this->seed(DatabaseSeeder::class);

    expect(PlanTarifa::pluck('created_by')->unique()->all())->toBe([User::orderBy('id')->first()->id]);
});

test('sembrar dos veces no duplica las tarifas', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(PlanTarifasSeeder::class);

    expect(PlanTarifa::count())->toBe(4);
});

test('volver a sembrar no revierte un precio que el Superadministrador definió', function () {
    $this->seed(DatabaseSeeder::class);

    Auth::setUser(User::orderBy('id')->first());
    PlanTarifa::where('id_plan', 2)->where('id_modalidad', 2)->firstOrFail()->update(['precio' => 49.9]);
    Auth::forgetGuards();

    $this->seed(PlanTarifasSeeder::class);

    expect(PlanTarifa::where('id_plan', 2)->where('id_modalidad', 2)->value('precio'))->toBe('49.90');
});

test('volver a sembrar no revive una tarifa que está en la papelera', function () {
    $this->seed(DatabaseSeeder::class);

    Auth::setUser(User::orderBy('id')->first());
    PlanTarifa::where('id_plan', 3)->firstOrFail()->delete();
    Auth::forgetGuards();

    $this->seed(PlanTarifasSeeder::class);

    expect(PlanTarifa::where('id_plan', 3)->count())->toBe(0)
        ->and(PlanTarifa::withTrashed()->where('id_plan', 3)->count())->toBe(1);
});

test('el seeder no deja un usuario autenticado en el proceso', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Auth::check())->toBeFalse();
});

test('cada tarifa sembrada apunta a un plan y una modalidad que existen', function () {
    $this->seed(DatabaseSeeder::class);

    expect(Plan::count())->toBe(3);
    foreach (PlanTarifa::with([])->get() as $tarifa) {
        $this->assertDatabaseHas('planes', ['id_plan' => $tarifa->id_plan]);
        $this->assertDatabaseHas('catalogo_modalidades_cobro', ['id_modalidad' => $tarifa->id_modalidad]);
    }
});

test('sin el Superadministrador sembrado el seeder avisa en lugar de fallar a medias', function () {
    expect(fn () => $this->seed(PlanTarifasSeeder::class))->toThrow(LogicException::class);
    expect(PlanTarifa::count())->toBe(0);
});
