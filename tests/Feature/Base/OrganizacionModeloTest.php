<?php

use App\Models\Organizacion;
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

test('la tabla organizaciones existe con las columnas del esquema', function () {
    expect(Schema::hasColumns('organizaciones', [
        'id_organizacion', 'nombre_organizacion', 'slug', 'correo_contacto', 'telefono', 'logo_path',
        'id_plan', 'id_modalidad', 'activa', 'fecha_vencimiento',
        'created_by', 'updated_by', 'deleted_by', 'created_at', 'updated_at', 'deleted_at',
    ]))->toBeTrue();
});

test('una organización nueva guarda al actor como creador y nace activa', function () {
    $organizacion = Organizacion::factory()->create()->refresh();

    expect($organizacion->created_by)->toBe($this->actor->id)
        ->and($organizacion->updated_by)->toBeNull()
        ->and($organizacion->deleted_by)->toBeNull()
        ->and($organizacion->activa)->toBeTrue()
        ->and($organizacion->logo_path)->toBeNull();
});

test('una organización creada sin decir si está activa nace activa', function () {
    $tarifa = PlanTarifa::factory()->create();

    $organizacion = Organizacion::create([
        'nombre_organizacion' => 'Sin bandera', 'slug' => 'sin-bandera',
        'id_plan' => $tarifa->id_plan, 'id_modalidad' => $tarifa->id_modalidad,
    ]);

    expect($organizacion->refresh()->activa)->toBeTrue();
});

test('el actor no se acepta desde los datos del cliente', function () {
    $tarifa = PlanTarifa::factory()->create();

    $organizacion = Organizacion::create([
        'nombre_organizacion' => 'Intrusa', 'slug' => 'intrusa',
        'id_plan' => $tarifa->id_plan, 'id_modalidad' => $tarifa->id_modalidad,
        'created_by' => 999, 'updated_by' => 999,
    ]);

    expect($organizacion->refresh()->created_by)->toBe($this->actor->id)->and($organizacion->updated_by)->toBeNull();
});

test('logo_path no es asignable en masa: una ruta de archivo solo la asigna el servicio', function () {
    $tarifa = PlanTarifa::factory()->create();
    $datos = [
        'nombre_organizacion' => 'Intrusa', 'slug' => 'intrusa',
        'id_plan' => $tarifa->id_plan, 'id_modalidad' => $tarifa->id_modalidad,
        'logo_path' => 'logos/arbitraria.png',
    ];

    expect(Organizacion::create($datos)->refresh()->logo_path)->toBeNull();

    $existente = Organizacion::factory()->create();
    $existente->update(['logo_path' => 'logos/arbitraria.png']);
    expect($existente->refresh()->logo_path)->toBeNull();

    $existente->logo_path = 'logos/propia.png';
    $existente->save();
    expect($existente->refresh()->logo_path)->toBe('logos/propia.png');
});

test('la fecha de vencimiento es una fecha y puede ser nula', function () {
    $sinFecha = Organizacion::factory()->create()->refresh();
    $conFecha = Organizacion::factory()->create(['fecha_vencimiento' => '2027-01-31'])->refresh();

    expect($sinFecha->fecha_vencimiento)->toBeNull()
        ->and($conFecha->fecha_vencimiento->toDateString())->toBe('2027-01-31');
});

describe('la llave foránea compuesta a plan_tarifas', function () {
    test('es una sola llave de dos columnas que apunta a plan_tarifas', function () {
        $columnas = DB::select(
            'SELECT CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME, ORDINAL_POSITION '
            .'FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? '
            .'AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY CONSTRAINT_NAME, ORDINAL_POSITION',
            ['organizaciones']
        );

        expect(collect($columnas)->pluck('CONSTRAINT_NAME')->unique())->toHaveCount(1)
            ->and(collect($columnas)->pluck('COLUMN_NAME')->all())->toBe(['id_plan', 'id_modalidad'])
            ->and(collect($columnas)->pluck('REFERENCED_TABLE_NAME')->unique()->all())->toBe(['plan_tarifas'])
            ->and(collect($columnas)->pluck('REFERENCED_COLUMN_NAME')->all())->toBe(['id_plan', 'id_modalidad']);
    });

    test('una organización con una pareja que existe como tarifa se guarda', function () {
        $tarifa = PlanTarifa::factory()->modalidad(3)->create();

        $organizacion = Organizacion::factory()->deTarifa($tarifa)->create();

        expect($organizacion->id_plan)->toBe($tarifa->id_plan)->and($organizacion->id_modalidad)->toBe(3);
    });

    test('rechaza un plan en una modalidad para la que no existe tarifa (RN-09)', function () {
        $tarifa = PlanTarifa::factory()->modalidad(2)->create(); // el plan solo ofrece Mensual
        PlanTarifa::factory()->modalidad(3)->make();              // la modalidad Anual existe, pero no para este plan

        expect(fn () => Organizacion::create([
            'nombre_organizacion' => 'Mal cobrada', 'slug' => 'mal-cobrada',
            'id_plan' => $tarifa->id_plan, 'id_modalidad' => 3,
        ]))->toThrow(QueryException::class);

        expect(Organizacion::count())->toBe(0);
    });

    test('rechaza un plan o una modalidad que no existen', function () {
        expect(fn () => Organizacion::create([
            'nombre_organizacion' => 'Fantasma', 'slug' => 'fantasma', 'id_plan' => 9999, 'id_modalidad' => 9999,
        ]))->toThrow(QueryException::class);
    });
});

test('el slug es único y también cuenta el de una organización borrada', function () {
    $tarifa = PlanTarifa::factory()->create();
    $primera = Organizacion::factory()->deTarifa($tarifa)->create(['slug' => 'mi-iglesia']);

    expect(fn () => Organizacion::factory()->deTarifa($tarifa)->create(['slug' => 'mi-iglesia']))
        ->toThrow(QueryException::class);

    // Protección, no inconveniente: el slug es la URL pública. Si una borrada lo liberara,
    // otra organización podría tomarlo y los enlaces viejos llevarían a otra parte.
    $primera->delete();

    expect(fn () => Organizacion::factory()->deTarifa($tarifa)->create(['slug' => 'mi-iglesia']))
        ->toThrow(QueryException::class);
});

test('el índice de activa existe', function () {
    $indices = collect(DB::select('SHOW INDEX FROM organizaciones'))->pluck('Key_name');

    expect($indices)->toContain('idx_organizaciones_activa');
});

test('borrar una organización es suave y queda atribuido al actor', function () {
    $organizacion = Organizacion::factory()->create();
    $otro = User::factory()->superadministrador()->create();

    $this->actingAs($otro);
    $organizacion->delete();

    $this->assertDatabaseHas('organizaciones', ['id_organizacion' => $organizacion->id_organizacion]);
    expect(Organizacion::withTrashed()->find($organizacion->id_organizacion)->deleted_by)->toBe($otro->id)
        ->and(Organizacion::count())->toBe(0);
});

test('sin un actor autenticado no se puede crear una organización', function () {
    $tarifa = PlanTarifa::factory()->create();
    Auth::forgetGuards();
    auth()->logout();

    expect(fn () => Organizacion::create([
        'nombre_organizacion' => 'Sin actor', 'slug' => 'sin-actor',
        'id_plan' => $tarifa->id_plan, 'id_modalidad' => $tarifa->id_modalidad,
    ]))->toThrow(LogicException::class);
});

test('las llaves y sus referencias son sin signo, igual que el resto de las tablas de negocio', function () {
    $tipos = collect(DB::select(
        'SELECT COLUMN_NAME, COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME IN (?, ?, ?)',
        ['organizaciones', 'id_organizacion', 'id_plan', 'id_modalidad']
    ))->pluck('COLUMN_TYPE', 'COLUMN_NAME');

    expect($tipos->all())->each->toContain('unsigned');
});
