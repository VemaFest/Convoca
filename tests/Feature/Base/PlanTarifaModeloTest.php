<?php

use App\Models\ModalidadCobro;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->actor = User::factory()->superadministrador()->create();
    $this->actingAs($this->actor);
});

test('la tabla plan_tarifas existe con las columnas del esquema', function () {
    expect(Schema::hasColumns('plan_tarifas', [
        'id_tarifa', 'id_plan', 'id_modalidad', 'precio',
        'created_by', 'updated_by', 'deleted_by', 'created_at', 'updated_at', 'deleted_at',
    ]))->toBeTrue();
});

test('una tarifa nueva guarda al actor como creador', function () {
    $tarifa = PlanTarifa::factory()->create()->refresh();

    expect($tarifa->created_by)->toBe($this->actor->id)
        ->and($tarifa->updated_by)->toBeNull()
        ->and($tarifa->deleted_by)->toBeNull();
});

test('el actor no se acepta desde los datos del cliente', function () {
    $plan = Plan::factory()->create();
    $modalidad = PlanTarifa::factory()->make()->id_modalidad;

    $tarifa = PlanTarifa::create([
        'id_plan' => $plan->id_plan, 'id_modalidad' => $modalidad, 'precio' => 10,
        'created_by' => 999, 'updated_by' => 999,
    ]);

    expect($tarifa->refresh()->created_by)->toBe($this->actor->id)->and($tarifa->updated_by)->toBeNull();
});

test('el precio vuelve como texto decimal, no como número', function () {
    $tarifa = PlanTarifa::factory()->create(['precio' => 25.5])->refresh();

    expect($tarifa->precio)->toBeString()->toBe('25.50');
});

test('un precio en cero vuelve como «0.00» y es distinto de por definir', function () {
    $gratis = PlanTarifa::factory()->gratuita()->create()->refresh();

    expect($gratis->precio)->toBeString()->toBe('0.00')->not->toBeNull();
});

test('un precio nulo significa por definir y vuelve como null, no como cero', function () {
    $porDefinir = PlanTarifa::factory()->sinPrecio()->create()->refresh();

    expect($porDefinir->precio)->toBeNull()
        ->and(DB::table('plan_tarifas')->where('id_tarifa', $porDefinir->id_tarifa)->value('precio'))->toBeNull();
});

test('una tarifa creada sin precio queda por definir, no en cero', function () {
    $plan = Plan::factory()->create();
    $modalidad = PlanTarifa::factory()->make()->id_modalidad;

    $tarifa = PlanTarifa::create(['id_plan' => $plan->id_plan, 'id_modalidad' => $modalidad]);

    expect($tarifa->refresh()->precio)->toBeNull();
});

test('el CHECK rechaza un precio negativo y acepta cero y nulo', function () {
    expect(fn () => PlanTarifa::factory()->create(['precio' => -0.01]))->toThrow(QueryException::class);

    PlanTarifa::factory()->gratuita()->create();
    PlanTarifa::factory()->sinPrecio()->create();

    expect(PlanTarifa::count())->toBe(2);
});

test('el UNIQUE de plan y modalidad es un UNIQUE de verdad y en ese orden', function () {
    // Es lo que permite la llave foránea compuesta de organizaciones: no puede ser un índice cualquiera.
    $columnas = DB::select(
        'SELECT COLUMN_NAME, NON_UNIQUE FROM information_schema.STATISTICS '
        .'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? ORDER BY SEQ_IN_INDEX',
        ['plan_tarifas', 'uq_tarifa_plan_modalidad']
    );

    expect(collect($columnas)->pluck('COLUMN_NAME')->all())->toBe(['id_plan', 'id_modalidad'])
        ->and(collect($columnas)->pluck('NON_UNIQUE')->map(fn ($n) => (int) $n)->unique()->all())->toBe([0]);
});

test('la misma pareja plan y modalidad no se repite, ni con la anterior en la papelera', function () {
    $plan = Plan::factory()->create();
    $tarifa = PlanTarifa::factory()->modalidad(3)->create(['id_plan' => $plan->id_plan]);

    expect(fn () => PlanTarifa::factory()->modalidad(3)->create(['id_plan' => $plan->id_plan]))->toThrow(QueryException::class);

    $tarifa->delete();

    expect(fn () => PlanTarifa::factory()->modalidad(3)->create(['id_plan' => $plan->id_plan]))->toThrow(QueryException::class);
});

test('un plan puede tener una tarifa por cada modalidad', function () {
    $plan = Plan::factory()->create();

    foreach ([1, 2, 3, 4] as $modalidad) {
        PlanTarifa::factory()->modalidad($modalidad)->create(['id_plan' => $plan->id_plan]);
    }

    expect(PlanTarifa::where('id_plan', $plan->id_plan)->count())->toBe(4);
});

test('las llaves foráneas rechazan un plan o una modalidad inexistentes', function () {
    $modalidad = PlanTarifa::factory()->make()->id_modalidad;

    expect(fn () => PlanTarifa::create(['id_plan' => 9999, 'id_modalidad' => $modalidad, 'precio' => 1]))
        ->toThrow(QueryException::class);

    $plan = Plan::factory()->create();
    expect(fn () => PlanTarifa::create(['id_plan' => $plan->id_plan, 'id_modalidad' => 9999, 'precio' => 1]))
        ->toThrow(QueryException::class);
});

test('la factory usa el catálogo real: mismo id y nombre que la siembra, sin duplicar', function () {
    PlanTarifa::factory()->modalidad(3)->create();
    PlanTarifa::factory()->modalidad(3)->create();

    expect(ModalidadCobro::pluck('nombre_modalidad', 'id_modalidad')->all())->toBe([3 => 'Anual']);
});

test('borrar una tarifa es suave y queda atribuido al actor', function () {
    $tarifa = PlanTarifa::factory()->create();
    $otro = User::factory()->superadministrador()->create();

    $this->actingAs($otro);
    $tarifa->delete();

    $this->assertDatabaseHas('plan_tarifas', ['id_tarifa' => $tarifa->id_tarifa]);
    expect(PlanTarifa::withTrashed()->find($tarifa->id_tarifa)->deleted_by)->toBe($otro->id)
        ->and(PlanTarifa::count())->toBe(0);
});

test('sin un actor autenticado no se puede crear una tarifa', function () {
    $plan = Plan::factory()->create();
    $modalidad = PlanTarifa::factory()->make()->id_modalidad;
    Auth::forgetGuards();
    auth()->logout();

    expect(fn () => PlanTarifa::create(['id_plan' => $plan->id_plan, 'id_modalidad' => $modalidad, 'precio' => 1]))
        ->toThrow(LogicException::class);
});

test('la llave de plan_tarifas y sus referencias son sin signo, igual que en el resto de las tablas de negocio', function () {
    $tipos = collect(DB::select(
        'SELECT COLUMN_NAME, COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME IN (?, ?, ?)',
        ['plan_tarifas', 'id_tarifa', 'id_plan', 'id_modalidad']
    ))->pluck('COLUMN_TYPE', 'COLUMN_NAME');

    expect($tipos->all())->each->toContain('unsigned');
});
