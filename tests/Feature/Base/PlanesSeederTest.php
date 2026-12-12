<?php

use App\Models\Plan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PlanesSeeder;
use Illuminate\Support\Facades\Auth;

test('el seeder crea los tres planes de la fase 7 del esquema', function () {
    $this->seed(DatabaseSeeder::class);

    $planes = Plan::orderBy('id_plan')->get()->map->only([
        'id_plan', 'nombre_plan', 'max_eventos', 'max_participantes', 'incluye_gafetes', 'incluye_informes',
    ])->all();

    expect($planes)->toBe([
        ['id_plan' => 1, 'nombre_plan' => 'Gratuito', 'max_eventos' => 2, 'max_participantes' => 100, 'incluye_gafetes' => false, 'incluye_informes' => false],
        ['id_plan' => 2, 'nombre_plan' => 'Estándar', 'max_eventos' => 12, 'max_participantes' => 1000, 'incluye_gafetes' => true, 'incluye_informes' => true],
        ['id_plan' => 3, 'nombre_plan' => 'Por evento', 'max_eventos' => 1, 'max_participantes' => 500, 'incluye_gafetes' => true, 'incluye_informes' => true],
    ]);
});

test('la siembra atribuye la creación al Superadministrador sembrado', function () {
    $this->seed(DatabaseSeeder::class);

    $actor = User::orderBy('id')->first();

    expect(Plan::pluck('created_by')->unique()->all())->toBe([$actor->id]);
});

test('sembrar dos veces no duplica los planes', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(PlanesSeeder::class);

    expect(Plan::count())->toBe(3);
});

test('volver a sembrar no revierte un límite que el Superadministrador cambió', function () {
    $this->seed(DatabaseSeeder::class);

    Auth::setUser(User::orderBy('id')->first());
    Plan::findOrFail(2)->update(['max_eventos' => 30, 'nombre_plan' => 'Estándar Plus']);
    Auth::forgetGuards();

    $this->seed(PlanesSeeder::class);

    $estandar = Plan::findOrFail(2);
    expect($estandar->max_eventos)->toBe(30)->and($estandar->nombre_plan)->toBe('Estándar Plus');
});

test('volver a sembrar no revive un plan que está en la papelera', function () {
    $this->seed(DatabaseSeeder::class);

    Auth::setUser(User::orderBy('id')->first());
    Plan::findOrFail(3)->delete();
    Auth::forgetGuards();

    $this->seed(PlanesSeeder::class);

    // La conducta, no el choque de ids: sigue habiendo un solo «Por evento» y sigue en la papelera.
    expect(Plan::withTrashed()->where('nombre_plan', 'Por evento')->count())->toBe(1)
        ->and(Plan::onlyTrashed()->pluck('nombre_plan')->all())->toBe(['Por evento'])
        ->and(Plan::count())->toBe(2)
        ->and(Plan::withTrashed()->count())->toBe(3);
});

test('sin Superadministrador sembrado el seeder falla con un mensaje claro', function () {
    expect(fn () => $this->seed(PlanesSeeder::class))->toThrow(LogicException::class, 'Falta el Superadministrador');
});
