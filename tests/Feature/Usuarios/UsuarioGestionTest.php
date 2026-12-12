<?php

use App\Enums\Rol;
use App\Exceptions\ReglaDeNegocio;
use App\Models\Organizacion;
use App\Models\User;
use App\Queries\UserQuery;
use App\Services\UserService;
use App\Support\Inquilino;
use Database\Seeders\RolesSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;

/**
 * Gestión de usuarios de una organización (RF-M0-07, RF-MT-14). `User` no lleva Global Scope: el
 * aislamiento se prueba acá, con el filtro explícito del listado y el binding de la ruta.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->superadmin);
    $this->orgX = Organizacion::factory()->create(['nombre_organizacion' => 'Org X']);
    $this->orgY = Organizacion::factory()->create(['nombre_organizacion' => 'Org Y']);
    $this->adminX = User::factory()->deOrganizacion($this->orgX)->conRol(Rol::AdministradorOrganizacion)->create(['name' => 'Ana Admin', 'username' => 'ana.x']);
    $this->adminY = User::factory()->deOrganizacion($this->orgY)->conRol(Rol::AdministradorOrganizacion)->create(['name' => 'Yago Admin', 'username' => 'yago.y']);
    $this->organizadorX = User::factory()->deOrganizacion($this->orgX)->conRol(Rol::Organizador)->create(['name' => 'Olga Organizadora', 'username' => 'olga.x']);
    auth()->logout();
});

/**
 * @return array<string, mixed>
 */
function datosDeUsuario(array $cambios = []): array
{
    return array_merge([
        'name' => 'Nuevo Usuario',
        'username' => 'nuevo.usuario',
        'password' => 'clave-segura-1',
        'password_confirmation' => 'clave-segura-1',
        'roles' => [Rol::Organizador->value],
    ], $cambios);
}

function equipoDeRoles(User $usuario): array
{
    return DB::table('model_has_roles')->where('model_id', $usuario->id)->pluck('id_organizacion')->unique()->values()->all();
}

describe('listado', function () {
    test('el Administrador ve solo los usuarios de su organización, sin Superadministradores', function () {
        $this->actingAs($this->adminX);

        $nombres = (new UserQuery)->paginar([])->pluck('username')->all();

        expect($nombres)->toBe(['ana.x', 'olga.x'])
            ->and($nombres)->not->toContain('yago.y')
            ->and($nombres)->not->toContain($this->superadmin->username);
    });

    test('un Superadministrador actuando en X ve los de X, sin ningún Superadministrador', function () {
        $this->actingAs($this->superadmin);

        $this->withSession([Inquilino::SESION => $this->orgX->id_organizacion])->get(route('usuarios.index'))
            ->assertOk()->assertSee('ana.x')->assertSee('olga.x')->assertDontSee('yago.y')->assertDontSee($this->superadmin->username);
    });

    test('sin organización elegida, el Superadministrador es invitado a entrar a una', function () {
        $this->actingAs($this->superadmin);

        $this->get(route('usuarios.index'))->assertRedirect(route('organizaciones.index'))->assertSessionHas('aviso');
    });

    /*
     * El binding de `usuario` filtra por organización y excluye a quien tiene `id_organizacion` nulo, pero
     * esa es la segunda barrera: la primera es que el middleware `inquilino` corra ANTES de resolver el
     * binding. Sin inquilino, `where('id_organizacion', null)` se vuelve `IS NULL` y encontraría a un
     * Superadministrador. Si alguien reordena el grupo de rutas (o le quita `inquilino`), la segunda barrera
     * pasa a ser la única y la redundancia deja de serlo en silencio. Estas pruebas fijan el orden: con un id
     * existente, ajeno, de un Superadministrador o inexistente, la respuesta es siempre la invitación a entrar
     * a una organización, nunca un 404 (el binding corrió primero) ni un 200 (nadie lo frenó).
     */
    test('sin inquilino ninguna ruta con id llega al binding: siempre la invitación a entrar a una organización', function (string $metodo, string $ruta) {
        $otroSuper = User::factory()->superadministrador()->create();
        $ids = ['de un usuario de una organización' => $this->adminX->id, 'de otro Superadministrador' => $otroSuper->id, 'inexistente' => 999999];
        $this->actingAs($this->superadmin);

        foreach ($ids as $caso => $id) {
            $this->call($metodo, route($ruta, ['usuario' => $id]), ['name' => 'X'])
                ->assertRedirect(route('organizaciones.index'), "id $caso: debió redirigir a organizaciones");
        }
        expect($otroSuper->fresh()->name)->not->toBe('X');
    })->with([
        'editar' => ['GET', 'usuarios.edit'],
        'actualizar' => ['PUT', 'usuarios.update'],
        'formulario de contraseña' => ['GET', 'usuarios.password'],
        'restablecer contraseña' => ['PATCH', 'usuarios.restablecer'],
    ]);

    test('sin inquilino la consulta no devuelve nada, ni siquiera el listado completo', function () {
        $this->actingAs($this->superadmin);

        expect((new UserQuery)->paginar([])->total())->toBe(0);
    });

    test('busca por nombre o usuario, también «0», y toma los comodines literales', function () {
        $this->actingAs($this->adminX);
        User::factory()->deOrganizacion($this->orgX)->conRol(Rol::Organizador)->create(['name' => 'Cero 0 Pérez', 'username' => 'cero0']);
        User::factory()->deOrganizacion($this->orgX)->conRol(Rol::Organizador)->create(['name' => '100% Real', 'username' => 'cien']);

        $buscar = fn (string $q) => (new UserQuery)->paginar(['q' => $q])->pluck('username')->all();

        expect($buscar('Ana'))->toBe(['ana.x'])
            ->and($buscar('olga.x'))->toBe(['olga.x'])
            ->and($buscar('0'))->toBe(['cero0', 'cien'])
            ->and($buscar('%'))->toBe(['cien'])
            ->and($buscar('_'))->toBe([]);
    });

    test('filtra por rol y no mezcla el filtro con el de la búsqueda', function () {
        $this->actingAs($this->adminX);

        $filtrar = fn (array $f) => (new UserQuery)->paginar($f)->pluck('username')->all();

        expect($filtrar(['rol' => Rol::Organizador->value]))->toBe(['olga.x'])
            ->and($filtrar(['rol' => Rol::AdministradorOrganizacion->value]))->toBe(['ana.x'])
            ->and($filtrar(['rol' => Rol::Organizador->value, 'q' => 'Ana']))->toBe([]);
    });

    test('ordena por id: se comprueba en el SQL', function () {
        $this->actingAs($this->adminX);
        DB::enableQueryLog();
        (new UserQuery)->paginar([]);

        $sql = collect(DB::getQueryLog())->pluck('query')->first(fn (string $sql) => str_contains($sql, 'from `users`') && str_contains($sql, 'limit'));

        expect($sql)->toContain('order by `id` asc');
    });

    test('muestra los roles de cada usuario en la organización', function () {
        $this->actingAs($this->adminX);

        $this->get(route('usuarios.index'))->assertOk()->assertSee(Rol::AdministradorOrganizacion->value)->assertSee(Rol::Organizador->value);
    });

    test('responde con la parcial a una petición AJAX y rechaza parámetros inválidos con 422', function () {
        $this->actingAs($this->adminX);
        $ajax = ['X-Requested-With' => 'XMLHttpRequest'];

        $this->get(route('usuarios.index', ['q' => 'olga']), $ajax)->assertOk()->assertSee('olga.x')->assertDontSee('<html', false);
        $this->get(route('usuarios.index', ['rol' => 'Superadministrador']), $ajax)->assertStatus(422);
        $this->get(route('usuarios.index', ['per_page' => 1000]), $ajax)->assertStatus(422);
    });
});

describe('autorización', function () {
    test('solo el Administrador de organización gestiona usuarios', function () {
        $this->actingAs($this->organizadorX);

        $this->get(route('usuarios.index'))->assertForbidden();
        $this->get(route('usuarios.create'))->assertForbidden();
        $this->post(route('usuarios.store'), datosDeUsuario())->assertForbidden();
        $this->get(route('usuarios.edit', $this->adminX))->assertForbidden();
        $this->put(route('usuarios.update', $this->adminX), ['name' => 'X', 'roles' => [Rol::Organizador->value]])->assertForbidden();
        $this->get(route('usuarios.password', $this->adminX))->assertForbidden();
        $this->patch(route('usuarios.restablecer', $this->adminX), ['password' => 'clave-nueva-1', 'password_confirmation' => 'clave-nueva-1'])->assertForbidden();
    });

    test('un usuario sin ningún rol tampoco', function () {
        $sinRol = User::factory()->deOrganizacion($this->orgX)->create();
        $this->actingAs($sinRol);

        $this->get(route('usuarios.index'))->assertForbidden();
    });

    test('un visitante va al login', function () {
        $this->get(route('usuarios.index'))->assertRedirect(route('login'));
    });

    test('el rail muestra «Usuarios» solo a quien puede gestionarlos', function () {
        $this->actingAs($this->adminX)->get(route('inicio'))->assertSee(route('usuarios.index'), false);
        $this->actingAs($this->organizadorX)->get(route('inicio'))->assertDontSee(route('usuarios.index'), false);
    });
});

describe('policy', function () {
    test('el Administrador gestiona a los de su organización y a nadie más', function () {
        $this->actingAs($this->adminX); // el equipo de Spatie sale del inquilino, que sale del usuario autenticado
        $propio = fn (string $habilidad, User $objetivo) => Gate::forUser($this->adminX)->allows($habilidad, $objetivo);

        expect($propio('update', $this->organizadorX))->toBeTrue()
            ->and($propio('restablecerPassword', $this->organizadorX))->toBeTrue()
            ->and($propio('update', $this->adminY))->toBeFalse()
            ->and($propio('restablecerPassword', $this->adminY))->toBeFalse()
            ->and($propio('update', $this->superadmin))->toBeFalse()
            ->and($propio('restablecerPassword', $this->superadmin))->toBeFalse();
    });

    test('el Organizador y quien no tiene rol no gestionan nada', function () {
        $sinRol = User::factory()->deOrganizacion($this->orgX)->create();

        foreach ([$this->organizadorX, $sinRol] as $usuario) {
            $this->actingAs($usuario->unsetRelation('roles'));
            $gate = Gate::forUser($usuario);

            expect($gate->allows('viewAny', User::class))->toBeFalse()
                ->and($gate->allows('create', User::class))->toBeFalse()
                ->and($gate->allows('update', $this->adminX))->toBeFalse();
        }
    });
});

describe('aislamiento: el binding de la ruta solo alcanza a la organización del inquilino', function () {
    test('un Administrador no alcanza a un usuario de otra organización: 404', function () {
        $this->actingAs($this->adminX);

        $this->get(route('usuarios.edit', $this->adminY))->assertNotFound();
        $this->put(route('usuarios.update', $this->adminY), ['name' => 'X', 'roles' => [Rol::Organizador->value]])->assertNotFound();
        $this->get(route('usuarios.password', $this->adminY))->assertNotFound();
        $this->patch(route('usuarios.restablecer', $this->adminY), ['password' => 'clave-nueva-1', 'password_confirmation' => 'clave-nueva-1'])->assertNotFound();
        expect(Hash::check('clave-nueva-1', $this->adminY->fresh()->password))->toBeFalse();
    });

    test('nadie alcanza a un Superadministrador: ni un Administrador ni otro Superadministrador actuando', function () {
        $this->actingAs($this->adminX)->get(route('usuarios.edit', $this->superadmin))->assertNotFound();

        $this->actingAs($this->superadmin)->withSession([Inquilino::SESION => $this->orgX->id_organizacion]);
        $this->get(route('usuarios.edit', $this->superadmin))->assertNotFound();
        $this->get(route('usuarios.password', $this->superadmin))->assertNotFound();
        $this->patch(route('usuarios.restablecer', $this->superadmin), ['password' => 'clave-nueva-1', 'password_confirmation' => 'clave-nueva-1'])->assertNotFound();
    });

    test('un Superadministrador actuando en X no alcanza a los de Y', function () {
        $this->actingAs($this->superadmin)->withSession([Inquilino::SESION => $this->orgX->id_organizacion]);

        $this->get(route('usuarios.edit', $this->adminY))->assertNotFound();
        $this->get(route('usuarios.edit', $this->adminX))->assertOk();
    });

    test('el servicio también se niega, aunque se lo llame saltándose la ruta', function () {
        $servicio = app(UserService::class);
        $this->actingAs($this->superadmin);

        Inquilino::como($this->orgX, function () use ($servicio) {
            expect(fn () => $servicio->restablecerPassword($this->adminY, 'clave-nueva-1'))->toThrow(AuthorizationException::class)
                ->and(fn () => $servicio->restablecerPassword($this->superadmin, 'clave-nueva-1'))->toThrow(AuthorizationException::class)
                ->and(fn () => $servicio->actualizar($this->adminY, ['name' => 'X'], [Rol::Organizador->value]))->toThrow(AuthorizationException::class);
        });
    });
});

describe('alta', function () {
    test('el Administrador crea un usuario en su organización con el rol dado en el equipo de esa organización', function () {
        $this->actingAs($this->adminX);

        $this->post(route('usuarios.store'), datosDeUsuario(['roles' => [Rol::Organizador->value, Rol::RegistroEntrada->value]]))->assertRedirect(route('usuarios.index'));

        $nuevo = User::where('username', 'nuevo.usuario')->firstOrFail();
        expect($nuevo->id_organizacion)->toBe($this->orgX->id_organizacion)
            ->and(Hash::check('clave-segura-1', $nuevo->password))->toBeTrue()
            ->and($nuevo->password)->not->toBe('clave-segura-1')
            ->and(equipoDeRoles($nuevo))->toBe([$this->orgX->id_organizacion])
            ->and(Inquilino::como($this->orgX, fn () => $nuevo->getRoleNames()->sort()->values()->all()))->toBe([Rol::Organizador->value, Rol::RegistroEntrada->value]);
    });

    test('un Superadministrador actuando en X crea el usuario en X', function () {
        $this->actingAs($this->superadmin)->withSession([Inquilino::SESION => $this->orgX->id_organizacion]);

        $this->post(route('usuarios.store'), datosDeUsuario(['roles' => [Rol::AdministradorOrganizacion->value]]))->assertRedirect(route('usuarios.index'));

        $nuevo = User::where('username', 'nuevo.usuario')->firstOrFail();
        expect($nuevo->id_organizacion)->toBe($this->orgX->id_organizacion)
            ->and(equipoDeRoles($nuevo))->toBe([$this->orgX->id_organizacion]);
    });

    test('la organización nunca viene de la petición: ni otra organización ni «nulo» ascienden al usuario', function () {
        $this->actingAs($this->adminX);

        $this->post(route('usuarios.store'), datosDeUsuario(['id_organizacion' => $this->orgY->id_organizacion]))->assertRedirect();
        $this->post(route('usuarios.store'), datosDeUsuario(['username' => 'otro.usuario', 'id_organizacion' => null]))->assertRedirect();
        $this->post(route('usuarios.store'), datosDeUsuario(['username' => 'tercero', 'id_organizacion' => '']))->assertRedirect();

        expect(User::whereIn('username', ['nuevo.usuario', 'otro.usuario', 'tercero'])->pluck('id_organizacion')->unique()->all())->toBe([$this->orgX->id_organizacion]);
    });

    test('id_organizacion no es asignable en masa: ni create() ni update() la guardan', function () {
        $creado = User::create(['name' => 'Masa', 'username' => 'masa', 'password' => 'clave-segura-1', 'id_organizacion' => $this->orgY->id_organizacion]);
        expect($creado->fresh()->id_organizacion)->toBeNull(); // sin que nadie la fije, queda NULL: lo que el servicio evita

        $this->adminX->update(['id_organizacion' => $this->orgY->id_organizacion, 'name' => 'Ana Renombrada']);
        $this->organizadorX->update(['id_organizacion' => null]);

        expect($this->adminX->fresh()->id_organizacion)->toBe($this->orgX->id_organizacion)
            ->and($this->adminX->fresh()->name)->toBe('Ana Renombrada')
            ->and($this->organizadorX->fresh()->id_organizacion)->toBe($this->orgX->id_organizacion);
    });

    test('el nombre de usuario es único en toda la plataforma y el mensaje lo dice', function () {
        $this->actingAs($this->adminX);

        $this->post(route('usuarios.store'), datosDeUsuario(['username' => 'yago.y']))
            ->assertSessionHasErrors(['username' => 'Ese nombre de usuario ya está en uso. Los nombres de usuario son únicos en toda la plataforma, no solo en tu organización: probá con otro.']);
        expect(User::where('username', 'yago.y')->count())->toBe(1);
    });

    test('valida los campos', function () {
        $this->actingAs($this->adminX);

        $this->post(route('usuarios.store'), [])->assertSessionHasErrors(['name', 'username', 'password', 'roles']);
        $this->post(route('usuarios.store'), datosDeUsuario(['password_confirmation' => 'otra']))->assertSessionHasErrors('password');
        $this->post(route('usuarios.store'), datosDeUsuario(['password' => 'corta', 'password_confirmation' => 'corta']))->assertSessionHasErrors('password');
        $this->post(route('usuarios.store'), datosDeUsuario(['username' => 'con espacio']))->assertSessionHasErrors('username');
        $this->post(route('usuarios.store'), datosDeUsuario(['roles' => []]))->assertSessionHasErrors('roles');
        $this->post(route('usuarios.store'), datosDeUsuario(['roles' => ['Inventado']]))->assertSessionHasErrors('roles.0');
        expect(User::where('username', 'nuevo.usuario')->exists())->toBeFalse();
    });

    test('el rol Superadministrador no se otorga a un usuario de organización: ni pidiéndolo ni desde el servicio', function () {
        $this->actingAs($this->adminX);
        $this->post(route('usuarios.store'), datosDeUsuario(['roles' => [Rol::Superadministrador->value]]))->assertSessionHasErrors('roles.0');

        // Tampoco un Superadministrador: el rol es el de quien no pertenece a ninguna organización (RN-11).
        $this->actingAs($this->superadmin);
        $servicio = app(UserService::class);
        Inquilino::como($this->orgX, function () use ($servicio) {
            expect(fn () => $servicio->crear(['name' => 'S', 'username' => 'ascenso', 'password' => 'clave-segura-1'], [Rol::Superadministrador->value]))
                ->toThrow(ReglaDeNegocio::class, 'Superadministrador');
        });
        expect(User::where('username', 'ascenso')->exists())->toBeFalse();
    });

    test('nadie otorga un rol por encima del suyo', function () {
        $servicio = app(UserService::class);
        $this->actingAs($this->organizadorX);

        Inquilino::como($this->orgX, function () use ($servicio) {
            expect(fn () => $servicio->crear(['name' => 'S', 'username' => 'por.encima', 'password' => 'clave-segura-1'], [Rol::AdministradorOrganizacion->value]))
                ->toThrow(ReglaDeNegocio::class, 'por encima del tuyo');
            $servicio->crear(['name' => 'S', 'username' => 'al.mismo.nivel', 'password' => 'clave-segura-1'], [Rol::Organizador->value, Rol::RegistroEntrada->value]);
        });

        expect(User::where('username', 'por.encima')->exists())->toBeFalse()
            ->and(User::where('username', 'al.mismo.nivel')->exists())->toBeTrue();
    });

    test('el formulario ofrece solo los roles que el actor puede otorgar', function () {
        $this->actingAs($this->adminX)->get(route('usuarios.create'))->assertOk()
            ->assertSee(Rol::Organizador->value)->assertSee(Rol::AdministradorOrganizacion->value)->assertDontSee('value="Superadministrador"', false);
    });

    test('si falla la asignación de roles no queda el usuario a medias', function () {
        $this->actingAs($this->adminX);
        $servicio = app(UserService::class);

        expect(fn () => Inquilino::como($this->orgX, fn () => $servicio->crear(['name' => 'S', 'username' => 'a.medias', 'password' => 'clave-segura-1'], ['Inventado'])))
            ->toThrow(ReglaDeNegocio::class);
        expect(User::where('username', 'a.medias')->exists())->toBeFalse();
    });
});

describe('el servicio valida los roles aunque se lo llame sin pasar por la petición', function () {
    test('al editar, nadie otorga un rol por encima del suyo ni el de Superadministrador', function () {
        $servicio = app(UserService::class);
        $otroOrganizador = User::factory()->deOrganizacion($this->orgX)->conRol(Rol::RegistroEntrada)->create();

        $this->actingAs($this->organizadorX);
        Inquilino::como($this->orgX, fn () => expect(fn () => $servicio->actualizar($otroOrganizador, ['name' => 'X'], [Rol::AdministradorOrganizacion->value]))->toThrow(ReglaDeNegocio::class, 'por encima del tuyo'));

        $this->actingAs($this->superadmin);
        Inquilino::como($this->orgX, fn () => expect(fn () => $servicio->actualizar($otroOrganizador, ['name' => 'X'], [Rol::Superadministrador->value]))->toThrow(ReglaDeNegocio::class, 'Superadministrador'));

        expect(Inquilino::como($this->orgX, fn () => $otroOrganizador->fresh()->getRoleNames()->all()))->toBe([Rol::RegistroEntrada->value]);
    });
});

describe('edición de nombre y roles', function () {
    test('cambia el nombre y reemplaza los roles, solo en la organización del usuario', function () {
        $this->actingAs($this->adminX);

        $this->put(route('usuarios.update', $this->organizadorX), ['name' => 'Olga Renombrada', 'roles' => [Rol::RegistroEntrada->value]])->assertRedirect(route('usuarios.index'));

        $olga = $this->organizadorX->fresh();
        expect($olga->name)->toBe('Olga Renombrada')
            ->and(Inquilino::como($this->orgX, fn () => $olga->getRoleNames()->all()))->toBe([Rol::RegistroEntrada->value])
            ->and(equipoDeRoles($olga))->toBe([$this->orgX->id_organizacion]);
    });

    test('el nombre de usuario y la organización no cambian por la petición', function () {
        $this->actingAs($this->adminX);

        $this->put(route('usuarios.update', $this->organizadorX), ['name' => 'Olga', 'roles' => [Rol::Organizador->value], 'username' => 'otro', 'id_organizacion' => $this->orgY->id_organizacion, 'password' => 'clave-hackeada'])->assertRedirect();

        $olga = $this->organizadorX->fresh();
        expect($olga->username)->toBe('olga.x')
            ->and($olga->id_organizacion)->toBe($this->orgX->id_organizacion)
            ->and(Hash::check('clave-hackeada', $olga->password))->toBeFalse();
    });

    test('la pantalla de edición marca los roles actuales', function () {
        $this->actingAs($this->adminX);

        $this->get(route('usuarios.edit', $this->organizadorX))->assertOk()
            ->assertSee('value="Organizador" class="checkbox"', false)->assertSee('olga.x');
    });

    test('quitar roles a un usuario le quita los permisos sin tocar a otros', function () {
        $this->actingAs($this->adminX);

        $this->put(route('usuarios.update', $this->organizadorX), ['name' => 'Olga', 'roles' => [Rol::RegistroEntrada->value]]);

        expect(Inquilino::como($this->orgX, fn () => $this->adminX->fresh()->hasRole(Rol::AdministradorOrganizacion->value)))->toBeTrue()
            ->and(Inquilino::como($this->orgY, fn () => $this->adminY->fresh()->hasRole(Rol::AdministradorOrganizacion->value)))->toBeTrue();
    });
});

describe('ninguna organización se queda sin administrador (RN-26)', function () {
    test('no se le quita el rol al único Administrador, y el mensaje cuenta cuántos hay', function () {
        $this->actingAs($this->superadmin)->withSession([Inquilino::SESION => $this->orgX->id_organizacion]);

        $this->put(route('usuarios.update', $this->adminX), ['name' => 'Ana', 'roles' => [Rol::Organizador->value]])
            ->assertSessionHas('error', fn ($mensaje) => str_contains($mensaje, '«Org X» tiene 1 Administrador de organización') && str_contains($mensaje, 'Ana Admin'));

        expect(Inquilino::como($this->orgX, fn () => $this->adminX->fresh()->hasRole(Rol::AdministradorOrganizacion->value)))->toBeTrue();
    });

    test('con otro administrador, sí se le puede quitar a uno', function () {
        $segundo = User::factory()->deOrganizacion($this->orgX)->conRol(Rol::AdministradorOrganizacion)->create(['username' => 'segundo.x']);
        $this->actingAs($this->superadmin)->withSession([Inquilino::SESION => $this->orgX->id_organizacion]);

        $this->put(route('usuarios.update', $this->adminX), ['name' => 'Ana', 'roles' => [Rol::Organizador->value]])->assertRedirect(route('usuarios.index'))->assertSessionMissing('error');

        expect(Inquilino::como($this->orgX, fn () => $this->adminX->fresh()->hasRole(Rol::AdministradorOrganizacion->value)))->toBeFalse()
            ->and(Inquilino::como($this->orgX, fn () => $segundo->fresh()->hasRole(Rol::AdministradorOrganizacion->value)))->toBeTrue();
    });

    test('nadie se quita a sí mismo el rol de administrador, aunque haya otros', function () {
        User::factory()->deOrganizacion($this->orgX)->conRol(Rol::AdministradorOrganizacion)->create(['username' => 'segundo.x']);
        $this->actingAs($this->adminX);

        $this->put(route('usuarios.update', $this->adminX), ['name' => 'Ana', 'roles' => [Rol::Organizador->value]])
            ->assertSessionHas('error', fn ($mensaje) => str_contains($mensaje, 'tu propio rol'));

        expect(Inquilino::como($this->orgX, fn () => $this->adminX->fresh()->hasRole(Rol::AdministradorOrganizacion->value)))->toBeTrue();
    });

    test('un administrador puede cambiarse el nombre o sumarse roles sin perder el suyo', function () {
        $this->actingAs($this->adminX);

        $this->put(route('usuarios.update', $this->adminX), ['name' => 'Ana Nueva', 'roles' => [Rol::AdministradorOrganizacion->value, Rol::Organizador->value]])->assertRedirect(route('usuarios.index'));

        expect($this->adminX->fresh()->name)->toBe('Ana Nueva');
    });

    test('el conteo es por organización: un administrador de Y no cuenta para X', function () {
        $this->actingAs($this->superadmin)->withSession([Inquilino::SESION => $this->orgX->id_organizacion]);

        // Y tiene su propio administrador; aun así, el único de X no se puede quitar.
        $this->put(route('usuarios.update', $this->adminX), ['name' => 'Ana', 'roles' => [Rol::Organizador->value]])->assertSessionHas('error');
    });
});

describe('restablecer la contraseña (RF-MT-14)', function () {
    test('el Administrador restablece la de un usuario de su organización y se cierran sus accesos', function () {
        $this->actingAs($this->adminX);
        $this->organizadorX->createToken('movil');
        DB::table('sessions')->insert(['id' => 'sesion-olga', 'user_id' => $this->organizadorX->id, 'payload' => '', 'last_activity' => time()]);

        $this->patch(route('usuarios.restablecer', $this->organizadorX), ['password' => 'clave-nueva-1', 'password_confirmation' => 'clave-nueva-1'])->assertRedirect(route('usuarios.index'));

        expect(Hash::check('clave-nueva-1', $this->organizadorX->fresh()->password))->toBeTrue()
            ->and($this->organizadorX->tokens()->count())->toBe(0)
            ->and(DB::table('personal_access_tokens')->where('tokenable_id', $this->organizadorX->id)->count())->toBe(0)
            ->and(DB::table('sessions')->where('id', 'sesion-olga')->exists())->toBeFalse();
    });

    test('valida la contraseña nueva', function () {
        $this->actingAs($this->adminX);

        $this->patch(route('usuarios.restablecer', $this->organizadorX), ['password' => 'clave-nueva-1', 'password_confirmation' => 'distinta'])->assertSessionHasErrors('password');
        $this->patch(route('usuarios.restablecer', $this->organizadorX), ['password' => 'corta', 'password_confirmation' => 'corta'])->assertSessionHasErrors('password');
        $this->patch(route('usuarios.restablecer', $this->organizadorX), [])->assertSessionHasErrors('password');
    });

    test('un Superadministrador actuando en X restablece la de un usuario de X, nunca la de otro Superadministrador', function () {
        $otroSuper = User::factory()->superadministrador()->create();
        $this->actingAs($this->superadmin)->withSession([Inquilino::SESION => $this->orgX->id_organizacion]);

        $this->patch(route('usuarios.restablecer', $this->organizadorX), ['password' => 'clave-nueva-1', 'password_confirmation' => 'clave-nueva-1'])->assertRedirect();
        $this->patch(route('usuarios.restablecer', $otroSuper), ['password' => 'clave-nueva-1', 'password_confirmation' => 'clave-nueva-1'])->assertNotFound();

        expect(Hash::check('clave-nueva-1', $otroSuper->fresh()->password))->toBeFalse();
    });

    test('la pantalla muestra el formulario', function () {
        $this->actingAs($this->adminX)->get(route('usuarios.password', $this->organizadorX))->assertOk()->assertSee('Olga Organizadora');
    });
});
