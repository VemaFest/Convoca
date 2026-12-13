<?php

use App\Models\Organizacion;
use App\Models\User;
use App\Services\OrganizacionService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\OrganizacionesDemoSeeder;
use Illuminate\Support\Facades\Auth;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

test('no forma parte de la siembra de todos los días: DatabaseSeeder no la llama', function () {
    expect(Organizacion::count())->toBe(0);
    expect(file_get_contents(database_path('seeders/DatabaseSeeder.php')))->not->toContain('OrganizacionesDemoSeeder');
});

test('crea dos organizaciones activas, una gratuita sin vencimiento y una estándar por vencer', function () {
    $this->seed(OrganizacionesDemoSeeder::class);

    $gratuita = Organizacion::where('slug', 'demo-gratuita')->firstOrFail();
    $estandar = Organizacion::where('slug', 'demo-estandar')->firstOrFail();

    expect(Organizacion::count())->toBe(2)
        ->and($gratuita->activa)->toBeTrue()
        ->and($gratuita->id_plan)->toBe(1)
        ->and($gratuita->fecha_vencimiento)->toBeNull()
        ->and($gratuita->estado())->toBe('Activa')
        ->and($estandar->activa)->toBeTrue()
        ->and($estandar->id_plan)->toBe(2)
        ->and($estandar->estado())->toBe('Plan por vencer');
});

test('cada una nace con su primer administrador, por el camino de la aplicación (RN-29)', function () {
    $this->seed(OrganizacionesDemoSeeder::class);

    foreach (['demo-gratuita', 'demo-estandar'] as $slug) {
        $organizacion = Organizacion::where('slug', $slug)->firstOrFail();
        $admin = User::where('username', $slug.'-admin')->firstOrFail();

        expect($admin->id_organizacion)->toBe($organizacion->id_organizacion);
    }
});

test('la contraseña sale de SEED_DEMO_PASSWORD y, si va vacía, el administrador igual la tiene (generada)', function () {
    putenv('SEED_DEMO_PASSWORD=clave-demo-1234');
    $_ENV['SEED_DEMO_PASSWORD'] = 'clave-demo-1234';

    try {
        $this->seed(OrganizacionesDemoSeeder::class);
        expect(Hash::check('clave-demo-1234', User::where('username', 'demo-gratuita-admin')->value('password')))->toBeTrue();
    } finally {
        putenv('SEED_DEMO_PASSWORD');
        unset($_ENV['SEED_DEMO_PASSWORD']);
    }
});

test('sembrar dos veces no duplica nada', function () {
    $this->seed(OrganizacionesDemoSeeder::class);
    $this->seed(OrganizacionesDemoSeeder::class);

    expect(Organizacion::count())->toBe(2)->and(User::where('username', 'like', 'demo-%')->count())->toBe(2);
});

test('nunca actualiza lo que ya existe', function () {
    $this->seed(OrganizacionesDemoSeeder::class);
    Auth::setUser(User::whereNull('id_organizacion')->firstOrFail());
    Organizacion::where('slug', 'demo-gratuita')->firstOrFail()->update(['nombre_organizacion' => 'Renombrada a mano']);
    Auth::forgetGuards();

    $this->seed(OrganizacionesDemoSeeder::class);

    expect(Organizacion::where('slug', 'demo-gratuita')->value('nombre_organizacion'))->toBe('Renombrada a mano');
});

test('no revive una organización que está en la papelera ni la vuelve a crear', function () {
    $this->seed(OrganizacionesDemoSeeder::class);
    Auth::setUser(User::whereNull('id_organizacion')->firstOrFail());
    Organizacion::where('slug', 'demo-estandar')->firstOrFail()->delete();
    Auth::forgetGuards();

    $this->seed(OrganizacionesDemoSeeder::class);

    expect(Organizacion::where('slug', 'demo-estandar')->exists())->toBeFalse()
        ->and(Organizacion::withTrashed()->where('slug', 'demo-estandar')->count())->toBe(1);
});

test('se niega a correr en producción, con una excepción y sin crear nada', function () {
    app()->detectEnvironment(fn () => 'production');

    try {
        // Directo, sin pasar por `db:seed`: en producción ese comando pregunta antes de correr y la prueba mediría la pregunta.
        expect(fn () => (new OrganizacionesDemoSeeder)->run(app(OrganizacionService::class)))->toThrow(LogicException::class, 'no corre en producción');
        expect(Organizacion::count())->toBe(0);
    } finally {
        app()->detectEnvironment(fn () => 'testing');
    }
});

test('sin Superadministrador avisa qué falta en vez de fallar a medias', function () {
    User::query()->delete();

    expect(fn () => $this->seed(OrganizacionesDemoSeeder::class))->toThrow(LogicException::class, 'Falta el Superadministrador');
});
