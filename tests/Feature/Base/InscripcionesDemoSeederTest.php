<?php

use App\Models\Organizacion;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\InscripcionesDemoSeeder;
use Database\Seeders\OrganizacionesDemoSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(OrganizacionesDemoSeeder::class);
    $this->cuenta = fn () => [
        DB::table('eventos')->count(), DB::table('participantes')->count(),
        DB::table('inscripciones')->count(), DB::table('pagos')->count(),
    ];
});

it('siembra el módulo 3 en demo-estandar, con todos los estados a la vista', function () {
    $this->seed(InscripcionesDemoSeeder::class);

    expect(($this->cuenta)())->toBe([2, 12, 16, 10])
        ->and(Auth::check())->toBeFalse();

    $org = Organizacion::where('slug', 'demo-estandar')->firstOrFail();
    expect(DB::table('eventos')->pluck('id_organizacion')->unique()->all())->toBe([$org->id_organizacion]);

    $porEstado = DB::table('inscripciones')->selectRaw('id_estado_inscripcion as e, count(*) as n')->groupBy('e')->orderBy('e')->pluck('n', 'e')->all();
    expect($porEstado)->toBe([1 => 5, 2 => 8, 3 => 2, 4 => 1]);

    $porPago = DB::table('vista_inscripciones_saldo')->selectRaw('estado_pago as e, count(*) as n')->groupBy('e')->pluck('n', 'e')->all();
    expect($porPago)->toEqual(['Sin costo' => 7, 'Pagado' => 3, 'Parcial' => 3, 'Pendiente' => 3]);
});

it('correrlo otra vez no duplica nada', function () {
    $this->seed(InscripcionesDemoSeeder::class);
    $this->seed(InscripcionesDemoSeeder::class);

    expect(($this->cuenta)())->toBe([2, 12, 16, 10]);
});

it('no corre en producción ni deja nada', function () {
    app()->detectEnvironment(fn () => 'production');

    try {
        // Directo, sin `db:seed`: en producción ese comando pregunta antes y la prueba mediría la pregunta.
        expect(fn () => (new InscripcionesDemoSeeder)->run())->toThrow(LogicException::class, 'no corre en producción');
        expect(($this->cuenta)())->toBe([0, 0, 0, 0]);
    } finally {
        app()->detectEnvironment(fn () => 'testing');
    }
});

it('sin la organización de demostración lo dice y no siembra', function () {
    DB::table('organizaciones')->where('slug', 'demo-estandar')->update(['slug' => 'otra']);

    expect(fn () => $this->seed(InscripcionesDemoSeeder::class))->toThrow(LogicException::class, 'OrganizacionesDemoSeeder');
});

it('DatabaseSeeder no lo llama', function () {
    expect(file_get_contents(database_path('seeders/DatabaseSeeder.php')))->not->toContain('InscripcionesDemoSeeder');
});
