<?php

use App\Models\Plan;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->actor = User::factory()->superadministrador()->create();
    $this->actingAs($this->actor);
});

test('la tabla planes existe con las columnas del esquema', function () {
    expect(Schema::hasColumns('planes', [
        'id_plan', 'nombre_plan', 'max_eventos', 'max_participantes',
        'incluye_gafetes', 'incluye_informes',
        'created_by', 'updated_by', 'deleted_by', 'created_at', 'updated_at', 'deleted_at',
    ]))->toBeTrue();
});

test('un plan nuevo guarda al actor como creador y las banderas nacen en falso', function () {
    $plan = Plan::create(['nombre_plan' => 'Básico', 'max_eventos' => 3, 'max_participantes' => 100]);

    $plan->refresh();

    expect($plan->created_by)->toBe($this->actor->id)
        ->and($plan->updated_by)->toBeNull()
        ->and($plan->deleted_by)->toBeNull()
        ->and($plan->incluye_gafetes)->toBeFalse()
        ->and($plan->incluye_informes)->toBeFalse();
});

test('el actor no se acepta desde los datos del cliente', function () {
    $plan = Plan::create(['nombre_plan' => 'Intruso', 'created_by' => 999, 'updated_by' => 999]);

    expect($plan->refresh()->created_by)->toBe($this->actor->id)->and($plan->updated_by)->toBeNull();
});

test('un límite nulo significa sin límite', function () {
    $plan = Plan::factory()->sinLimites()->create();

    expect($plan->refresh()->max_eventos)->toBeNull()->and($plan->max_participantes)->toBeNull();
});

test('el nombre del plan es único aunque el otro esté en la papelera', function () {
    $existente = Plan::factory()->create(['nombre_plan' => 'Estándar']);
    $existente->delete();

    expect(fn () => Plan::factory()->create(['nombre_plan' => 'Estándar']))->toThrow(QueryException::class);
});

test('el CHECK rechaza límites en cero o negativos', function (string $columna, int $valor) {
    expect(fn () => Plan::factory()->create([$columna => $valor]))->toThrow(QueryException::class);
})->with([
    'max_eventos en 0' => ['max_eventos', 0],
    'max_eventos negativo' => ['max_eventos', -1],
    'max_participantes en 0' => ['max_participantes', 0],
    'max_participantes negativo' => ['max_participantes', -5],
]);

test('borrar un plan es suave y queda atribuido al actor', function () {
    $plan = Plan::factory()->create();

    $plan->delete();

    expect(Plan::find($plan->id_plan))->toBeNull();
    $borrado = Plan::withTrashed()->find($plan->id_plan);
    expect($borrado->deleted_at)->not->toBeNull()->and($borrado->deleted_by)->toBe($this->actor->id);
});

test('sin un actor autenticado no se puede crear un plan', function () {
    Auth::forgetGuards();
    auth()->logout();

    expect(fn () => Plan::create(['nombre_plan' => 'Anónimo']))->toThrow(LogicException::class);
});

test('la llave de planes es sin signo, igual que en el resto de las tablas de negocio', function () {
    $columna = collect(Schema::getColumns('planes'))->firstWhere('name', 'id_plan');

    expect($columna['type'])->toContain('unsigned');
});
