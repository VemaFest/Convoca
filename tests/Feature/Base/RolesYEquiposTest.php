<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\User;
use App\Support\EquipoDePermisos;
use App\Support\Inquilino;
use Database\Seeders\RolesSeeder;
use Database\Seeders\SuperadministradorSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->superadmin = User::factory()->superadministrador()->create();
    $this->actingAs($this->superadmin); // las organizaciones se auditan con un actor
    $this->orgX = Organizacion::factory()->create();
    $this->orgY = Organizacion::factory()->create();
    auth()->logout();
});

describe('los cinco roles', function () {
    test('existen, con los nombres del ERS, globales y para el guard web', function () {
        $roles = Role::orderBy('id')->get();

        expect($roles->pluck('name')->all())->toBe([
            'Superadministrador', 'Administrador de organización', 'Organizador', 'Registro de entrada', 'Participante',
        ])
            ->and($roles->pluck('id_organizacion')->filter()->all())->toBe([])
            ->and($roles->pluck('guard_name')->unique()->all())->toBe(['web']);
    });

    test('el seeder se puede correr de nuevo sin duplicar', function () {
        $this->seed(RolesSeeder::class);

        expect(Role::count())->toBe(5);
    });

    test('el seeder le da el rol a un Superadministrador que ya existía sin él', function () {
        User::factory()->superadministrador()->create(['username' => 'superadmin']);
        $existente = User::where('username', 'superadmin')->firstOrFail();

        expect(DB::table('model_has_roles')->where('model_id', $existente->id)->count())->toBe(0);

        $this->seed(SuperadministradorSeeder::class);

        expect(DB::table('model_has_roles')->where('model_id', $existente->id)->count())->toBe(1);
    });

    test('el seeder del Superadministrador le da su rol en la plataforma, también si ya existía', function () {
        $this->seed(SuperadministradorSeeder::class);
        $this->seed(SuperadministradorSeeder::class);

        $usuario = User::where('username', 'superadmin')->firstOrFail();

        expect(DB::table('model_has_roles')->where('model_id', $usuario->id)->get()->map(fn ($f) => [$f->id_organizacion, $f->role_id])->all())
            ->toBe([[EquipoDePermisos::PLATAFORMA, Role::findByName(Rol::Superadministrador->value)->id]]);
    });
});

describe('el equipo de Spatie es el inquilino', function () {
    test('sin sesión ni inquilino es la plataforma', function () {
        expect(app(EquipoDePermisos::class)->getPermissionsTeamId())->toBe(EquipoDePermisos::PLATAFORMA);
    });

    test('un usuario de organización resuelve la suya', function () {
        $this->actingAs(User::factory()->deOrganizacion($this->orgX)->create());

        expect(getPermissionsTeamId())->toBe($this->orgX->id_organizacion);
    });

    test('un Superadministrador sin organización elegida está en la plataforma', function () {
        $this->actingAs($this->superadmin);

        expect(getPermissionsTeamId())->toBe(EquipoDePermisos::PLATAFORMA);
    });

    test('un Superadministrador actuando dentro de X resuelve el equipo X, no la columna de su usuario', function () {
        $this->actingAs($this->superadmin);
        Route::middleware(['web', 'auth'])->get('/_equipo', fn () => response()->json(['equipo' => getPermissionsTeamId()]));
        Route::getRoutes()->refreshNameLookups();

        $this->withSession([Inquilino::SESION => $this->orgX->id_organizacion])->get('/_equipo')->assertOk()->assertJsonPath('equipo', $this->orgX->id_organizacion);
        $this->get('/_equipo')->assertJsonPath('equipo', $this->orgX->id_organizacion); // sigue en la sesión
    });

    test('el equipo no se fija a mano', function () {
        expect(fn () => setPermissionsTeamId($this->orgX->id_organizacion))->toThrow(LogicException::class, 'Inquilino::como');
    });

    test('limpiar el equipo con null (lo que hace Octane entre peticiones) no falla', function () {
        setPermissionsTeamId(null);

        expect(getPermissionsTeamId())->toBe(EquipoDePermisos::PLATAFORMA);
    });
});

describe('los roles valen solo en el equipo donde se otorgaron (RF-MT-04)', function () {
    test('un rol otorgado en la organización X no otorga nada en Y', function () {
        $usuario = User::factory()->deOrganizacion($this->orgX)->conRol(Rol::Organizador)->create();
        $this->actingAs($usuario);

        expect($usuario->hasRole(Rol::Organizador->value))->toBeTrue()
            ->and(Inquilino::como($this->orgY, fn () => $usuario->hasRole(Rol::Organizador->value)))->toBeFalse()
            ->and($usuario->hasRole(Rol::Organizador->value))->toBeTrue(); // vuelve al equipo de origen
    });

    test('el rol de un usuario de X no se ve desde el equipo de otra organización aunque la relación estuviera cargada', function () {
        $usuario = User::factory()->deOrganizacion($this->orgX)->conRol(Rol::Organizador)->create();
        $this->actingAs($usuario);
        $usuario->load('roles'); // deja el rol cargado en el equipo X

        expect(Inquilino::como($this->orgY, fn () => $usuario->hasRole(Rol::Organizador->value)))->toBeFalse();
    });

    test('un Superadministrador actuando dentro de X resuelve sus roles en el equipo X, y solo ahí', function () {
        // El rol se otorga al Superadministrador DENTRO de X (por ejemplo, para pruebas de permisos por organización).
        Inquilino::como($this->orgX, fn () => $this->superadmin->assignRole(Rol::AdministradorOrganizacion->value));
        $this->actingAs($this->superadmin);

        Route::middleware(['web', 'auth'])->get('/_roles', fn () => response()->json([
            'equipo' => getPermissionsTeamId(),
            'roles' => request()->user()->getRoleNames()->all(),
        ]));
        Route::getRoutes()->refreshNameLookups();

        $this->withSession([Inquilino::SESION => $this->orgX->id_organizacion])->get('/_roles')
            ->assertJsonPath('equipo', $this->orgX->id_organizacion)
            ->assertJsonPath('roles', [Rol::AdministradorOrganizacion->value]);

        // Cada petición real trae un usuario nuevo: las relaciones cargadas no viajan entre peticiones.
        $this->actingAs($this->superadmin->fresh())->withSession([Inquilino::SESION => $this->orgY->id_organizacion])->get('/_roles')
            ->assertJsonPath('equipo', $this->orgY->id_organizacion)
            ->assertJsonPath('roles', []);

        $this->actingAs($this->superadmin->fresh())->flushSession();
        $this->get('/_roles')->assertJsonPath('equipo', EquipoDePermisos::PLATAFORMA)->assertJsonPath('roles', []);
    });

    test('entrar y salir de una organización descarta los roles cargados del otro equipo', function () {
        Inquilino::como($this->orgX, fn () => $this->superadmin->assignRole(Rol::Organizador->value));
        $this->actingAs($this->superadmin);

        // Mismo objeto de usuario en toda la prueba: sus roles quedan cargados en el equipo donde se consultaron.
        expect($this->superadmin->hasRole(Rol::Organizador->value))->toBeFalse();

        $this->post(route('inquilino.entrar', $this->orgX))->assertRedirect();
        expect($this->superadmin->hasRole(Rol::Organizador->value))->toBeTrue();

        $this->post(route('inquilino.salir'))->assertRedirect();
        expect($this->superadmin->hasRole(Rol::Organizador->value))->toBeFalse();
    });
});

describe('el Superadministrador puede todo; los demás, solo lo que su rol y su policy digan', function () {
    test('Gate::before le concede cualquier habilidad', function () {
        $this->actingAs($this->superadmin);

        expect(Gate::allows('cualquier-habilidad'))->toBeTrue();
    });

    test('a un usuario de organización no le concede nada', function () {
        $this->actingAs(User::factory()->deOrganizacion($this->orgX)->conRol(Rol::AdministradorOrganizacion)->create());

        expect(Gate::allows('cualquier-habilidad'))->toBeFalse();
    });

    test('no tapa lo que una habilidad definida concede a un usuario de organización', function () {
        Gate::define('hacer-algo-permitido', fn (User $usuario) => true);
        $this->actingAs(User::factory()->deOrganizacion($this->orgX)->create());

        expect(Gate::allows('hacer-algo-permitido'))->toBeTrue();
    });

    test('sin usuario no concede nada', function () {
        expect(Gate::forUser(null)->allows('cualquier-habilidad'))->toBeFalse();
    });
});

test('la columna de equipo es INT sin signo en las tres tablas, como las llaves de organización', function () {
    $columnas = collect(DB::select(
        "SELECT TABLE_NAME, COLUMN_TYPE, IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND COLUMN_NAME = 'id_organizacion' AND TABLE_NAME IN ('roles','model_has_roles','model_has_permissions')"
    ))->keyBy('TABLE_NAME');

    expect($columnas->keys()->sort()->values()->all())->toBe(['model_has_permissions', 'model_has_roles', 'roles'])
        ->and($columnas->pluck('COLUMN_TYPE')->every(fn ($tipo) => str_starts_with($tipo, 'int') && str_ends_with($tipo, 'unsigned')))->toBeTrue()
        ->and($columnas['roles']->IS_NULLABLE)->toBe('YES')
        ->and($columnas['model_has_roles']->IS_NULLABLE)->toBe('NO');
});
