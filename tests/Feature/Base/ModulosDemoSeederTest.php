<?php

use App\Enums\Rol;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ModulosDemoSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->cuenta = fn () => collect(['users', 'actividades_evento', 'contactos_emergencia', 'comites_evento', 'comite_miembros', 'tareas_comite', 'asistencias_evento'])
        ->map(fn (string $tabla) => DB::table($tabla)->count())
        ->all();
});

it('DemoSeeder deja todos los módulos con datos', function () {
    $this->seed(DemoSeeder::class);

    // 6 usuarios: el Superadministrador, los dos administradores y uno por cada rol restante.
    expect(($this->cuenta)())->toBe([6, 7, 4, 3, 8, 9, 4])
        ->and(Auth::check())->toBeFalse();
});

it('cada usuario nuevo queda con su rol en demo-estandar', function () {
    $this->seed(DemoSeeder::class);

    foreach (['demo-organizador' => Rol::Organizador, 'demo-registro' => Rol::RegistroEntrada, 'demo-participante' => Rol::Participante] as $username => $rol) {
        $usuario = User::where('username', $username)->firstOrFail();
        $roles = Inquilino::como((int) $usuario->id_organizacion, fn () => $usuario->getRoleNames()->all());

        expect($roles)->toBe([$rol->value]);
    }

    expect(User::where('username', 'demo-participante')->value('id_participante'))->not->toBeNull();
});

it('correrlo otra vez no duplica nada', function () {
    $this->seed(DemoSeeder::class);
    $antes = ($this->cuenta)();
    $this->seed(DemoSeeder::class);

    expect(($this->cuenta)())->toBe($antes);
});

it('sin los datos anteriores lo dice', function () {
    expect(fn () => $this->seed(ModulosDemoSeeder::class))->toThrow(LogicException::class, 'DemoSeeder');
});

it('no corre en producción', function () {
    app()->detectEnvironment(fn () => 'production');

    try {
        expect(fn () => (new ModulosDemoSeeder)->run())->toThrow(LogicException::class, 'no corre en producción');
    } finally {
        app()->detectEnvironment(fn () => 'testing');
    }
});

it('DatabaseSeeder no llama a los de demostración', function () {
    expect(file_get_contents(database_path('seeders/DatabaseSeeder.php')))->not->toContain('DemoSeeder');
});
