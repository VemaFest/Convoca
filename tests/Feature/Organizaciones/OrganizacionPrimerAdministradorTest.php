<?php

use App\Enums\Rol;
use App\Http\Requests\Usuario\StoreUsuarioRequest;
use App\Models\Organizacion;
use App\Models\PlanTarifa;
use App\Models\User;
use App\Services\OrganizacionService;
use App\Support\Inquilino;
use Database\Seeders\RolesSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Exceptions\RoleDoesNotExist;

/**
 * RN-29: una organización nace con su primer Administrador de organización, en la misma transacción.
 * Su `id_organizacion` lo asigna el servicio desde la organización nueva, nunca la petición; el rol se
 * otorga dentro de ella; el nombre de usuario sigue siendo único en toda la plataforma. Solo al crear.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    Storage::fake('public');
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->superadmin);
    $this->tarifa = PlanTarifa::factory()->modalidad(2)->create();
});

function organizacionNueva(PlanTarifa $tarifa, array $cambios = []): array
{
    return array_merge([
        'nombre_organizacion' => 'Iglesia Central', 'slug' => 'iglesia-central',
        'id_plan' => $tarifa->id_plan, 'id_modalidad' => $tarifa->id_modalidad, 'activa' => '1',
    ] + datosDelAdministrador(), $cambios);
}

describe('al crear', function () {
    it('crea la organización y su primer administrador, y avisa', function () {
        $this->post(route('organizaciones.store'), organizacionNueva($this->tarifa))
            ->assertRedirect(route('organizaciones.index'))->assertSessionHas('ok');

        $organizacion = Organizacion::firstOrFail();
        $admin = User::where('username', 'ana.admin')->firstOrFail();

        expect($admin->name)->toBe('Ana Administradora')
            ->and($admin->id_organizacion)->toBe($organizacion->id_organizacion)
            ->and(Hash::check('clave-segura-1', $admin->password))->toBeTrue()
            ->and(User::where('id_organizacion', $organizacion->id_organizacion)->count())->toBe(1);
    });

    it('le otorga el rol Administrador de organización dentro de esa organización, y solo ese', function () {
        $this->post(route('organizaciones.store'), organizacionNueva($this->tarifa));

        $admin = User::where('username', 'ana.admin')->firstOrFail();
        $roles = Inquilino::como($admin->id_organizacion, fn () => $admin->fresh()->roles->pluck('name')->all());

        expect($roles)->toBe([Rol::AdministradorOrganizacion->value]);
    });

    it('el rol vive en el equipo de la organización nueva, no en el del actor ni en el de otra', function () {
        $otra = Organizacion::factory()->create();
        $this->post(route('organizaciones.store'), organizacionNueva($this->tarifa));
        $admin = User::where('username', 'ana.admin')->firstOrFail();

        $enSuOrganizacion = Inquilino::como($admin->id_organizacion, fn () => $admin->fresh()->hasRole(Rol::AdministradorOrganizacion->value));
        $enOtra = Inquilino::como($otra, fn () => $admin->fresh()->hasRole(Rol::AdministradorOrganizacion->value));
        $enLaPlataforma = Inquilino::como(0, fn () => $admin->fresh()->hasRole(Rol::AdministradorOrganizacion->value));

        expect($enSuOrganizacion)->toBeTrue()->and($enOtra)->toBeFalse()->and($enLaPlataforma)->toBeFalse();
    });

    it('la petición no decide la organización ni los roles del usuario', function () {
        $otra = Organizacion::factory()->create();

        $this->post(route('organizaciones.store'), organizacionNueva($this->tarifa, [
            'id_organizacion' => $otra->id_organizacion, 'admin_id_organizacion' => $otra->id_organizacion,
            'roles' => [Rol::Superadministrador->value], 'admin_roles' => [Rol::Superadministrador->value],
        ]));

        $admin = User::where('username', 'ana.admin')->firstOrFail();
        $nueva = Organizacion::where('slug', 'iglesia-central')->firstOrFail();
        $roles = Inquilino::como($nueva, fn () => $admin->fresh()->roles->pluck('name')->all());

        expect($admin->id_organizacion)->toBe($nueva->id_organizacion)->not->toBe($otra->id_organizacion)
            ->and($roles)->toBe([Rol::AdministradorOrganizacion->value])
            ->and(Organizacion::count())->toBe(2);
    });

    it('el Superadministrador que crea no queda con inquilino fijado ni con roles nuevos', function () {
        $this->post(route('organizaciones.store'), organizacionNueva($this->tarifa));

        expect(Inquilino::id())->toBeNull()
            ->and(User::whereNull('id_organizacion')->count())->toBe(1);
    });

    it('el administrador creado puede iniciar sesión y gestionar a su equipo', function () {
        $this->post(route('organizaciones.store'), organizacionNueva($this->tarifa));
        auth()->logout();
        app('auth')->forgetGuards();

        $this->post('/login', ['username' => 'ana.admin', 'password' => 'clave-segura-1'])->assertRedirect(route('inicio'));
        $this->get(route('usuarios.index'))->assertOk()->assertSee('Ana Administradora');
    });

    it('al entrar a la organización, el Superadministrador ve a ese administrador en el listado de usuarios', function () {
        $this->post(route('organizaciones.store'), organizacionNueva($this->tarifa));
        $this->post(route('inquilino.entrar', Organizacion::firstOrFail()));

        $this->get(route('usuarios.index'))->assertOk()->assertSee('ana.admin');
    });
});

describe('la validación', function () {
    it('el nombre y la contraseña del administrador son obligatorios y se reportan campo por campo', function () {
        $this->post(route('organizaciones.store'), organizacionNueva($this->tarifa, ['admin_name' => '', 'admin_password' => '', 'admin_password_confirmation' => '']))
            ->assertSessionHasErrors(['admin_name', 'admin_password']);

        expect(Organizacion::count())->toBe(0)->and(User::where('id_organizacion', '!=', null)->count())->toBe(0);
    });

    it('un nombre de usuario ya usado en otra organización se rechaza con el mismo mensaje que en usuarios, y no crea nada', function () {
        $existente = Organizacion::factory()->create();
        User::factory()->deOrganizacion($existente)->conRol(Rol::Organizador)->create(['username' => 'ana.admin']);

        $this->post(route('organizaciones.store'), organizacionNueva($this->tarifa))->assertSessionHasErrors('admin_username');

        expect(session('errors')->first('admin_username'))->toBe(StoreUsuarioRequest::MENSAJE_USERNAME_REPETIDO)
            ->and(Organizacion::count())->toBe(1);
    });

    it('el mensaje es el de la pantalla de usuarios: único en toda la plataforma', function () {
        expect(StoreUsuarioRequest::MENSAJE_USERNAME_REPETIDO)->toContain('únicos en toda la plataforma');
    });

    it('el formato del nombre de usuario, la confirmación y el largo de la contraseña se validan', function (array $cambios, string $campo) {
        $this->post(route('organizaciones.store'), organizacionNueva($this->tarifa, $cambios))->assertSessionHasErrors($campo);

        expect(Organizacion::count())->toBe(0);
    })->with([
        'usuario con espacios' => [['admin_username' => 'ana admin'], 'admin_username'],
        'usuario con arroba' => [['admin_username' => 'ana@admin'], 'admin_username'],
        'confirmación distinta' => [['admin_password_confirmation' => 'otra-cosa-1'], 'admin_password'],
        'contraseña corta' => [['admin_password' => 'corta', 'admin_password_confirmation' => 'corta'], 'admin_password'],
        'contraseña de 73 bytes con acentos' => [['admin_password' => 'a'.str_repeat('á', 36), 'admin_password_confirmation' => 'a'.str_repeat('á', 36)], 'admin_password'],
    ]);

    it('los datos de la organización inválidos tampoco dejan al administrador', function () {
        $this->post(route('organizaciones.store'), organizacionNueva($this->tarifa, ['slug' => 'mal slug']))->assertSessionHasErrors('slug');

        expect(User::where('username', 'ana.admin')->exists())->toBeFalse();
    });
});

describe('la transacción', function () {
    it('si falla la creación del usuario, no queda la organización ni el logo', function () {
        $existente = Organizacion::factory()->create();
        User::factory()->deOrganizacion($existente)->conRol(Rol::Organizador)->create(['username' => 'ana.admin']);
        $antes = Organizacion::count();

        // Se salta la validación para forzar el fallo del INSERT del usuario (UNIQUE de la base).
        $datos = organizacionNueva($this->tarifa) + ['logo' => UploadedFile::fake()->image('logo.png')];
        unset($datos['activa'], $datos['admin_password_confirmation']);

        expect(fn () => app(OrganizacionService::class)->crear($datos))->toThrow(QueryException::class);

        expect(Organizacion::withTrashed()->count())->toBe($antes)
            ->and(Organizacion::withTrashed()->where('slug', 'iglesia-central')->exists())->toBeFalse()
            ->and(Storage::disk('public')->allFiles())->toBeEmpty();
    });

    it('si falla el otorgamiento del rol, tampoco queda la organización ni el usuario', function () {
        DB::table('roles')->delete();
        app()['cache']->forget(config('permission.cache.key'));
        $datos = organizacionNueva($this->tarifa);
        unset($datos['activa'], $datos['admin_password_confirmation']);

        expect(fn () => app(OrganizacionService::class)->crear($datos))->toThrow(RoleDoesNotExist::class);

        expect(Organizacion::count())->toBe(0)->and(User::where('username', 'ana.admin')->exists())->toBeFalse();
    });

    it('si falla la organización, no queda el usuario', function () {
        $datos = organizacionNueva($this->tarifa, ['id_plan' => 9999, 'id_modalidad' => 9999]);
        unset($datos['activa'], $datos['admin_password_confirmation']);

        expect(fn () => app(OrganizacionService::class)->crear($datos))->toThrow(QueryException::class);

        expect(User::where('username', 'ana.admin')->exists())->toBeFalse();
    });
});

describe('el usuario derivado del slug (RN-31)', function () {
    it('es el slug seguido de «-admin», recortado para que quepa en los 50 de la columna', function (string $slug, string $usuario) {
        expect(OrganizacionService::usuarioDelAdministrador($slug))->toBe($usuario)
            ->and(strlen(OrganizacionService::usuarioDelAdministrador($slug)))->toBeLessThanOrEqual(50);
    })->with([
        'corto' => ['fihnec', 'fihnec-admin'],
        'justo 44' => [str_repeat('a', 44), str_repeat('a', 44).'-admin'],
        'largo' => [str_repeat('a', 80), str_repeat('a', 44).'-admin'],
        'el recorte cae en un guion' => [str_repeat('a', 43).'-bbbb', str_repeat('a', 43).'-admin'],
    ]);

    it('el servicio lo deriva si llega vacío o no llega', function (array $cambios) {
        $datos = array_merge(organizacionNueva($this->tarifa), $cambios);
        if (($cambios['admin_username'] ?? '') === null) {
            unset($datos['admin_username']);
        }
        unset($datos['activa'], $datos['admin_password_confirmation']);

        app(OrganizacionService::class)->crear($datos);

        expect(User::whereNotNull('id_organizacion')->pluck('username')->all())->toBe(['iglesia-central-admin']);
    })->with([
        'vacío' => [['admin_username' => '']],
        'ausente' => [['admin_username' => null]],
    ]);

    it('sin JavaScript: el formulario con el usuario vacío crea el administrador con el derivado', function () {
        $this->post(route('organizaciones.store'), organizacionNueva($this->tarifa, ['slug' => '  Fihnec-Tech ', 'admin_username' => '']))
            ->assertSessionHasNoErrors();

        $organizacion = Organizacion::firstOrFail();
        expect(User::where('username', 'fihnec-tech-admin')->firstOrFail()->id_organizacion)->toBe($organizacion->id_organizacion);
    });

    it('lo que se escribe manda sobre el derivado', function () {
        $this->post(route('organizaciones.store'), organizacionNueva($this->tarifa, ['admin_username' => 'jefa']));

        expect(User::whereNotNull('id_organizacion')->pluck('username')->all())->toBe(['jefa']);
    });

    it('el slug no se deriva del nombre: vacío, es obligatorio y no se crea nada', function () {
        $this->post(route('organizaciones.store'), organizacionNueva($this->tarifa, ['slug' => '', 'admin_username' => '']))
            ->assertSessionHasErrors('slug')->assertSessionDoesntHaveErrors('admin_username');

        expect(Organizacion::count())->toBe(0);
    });

    it('con un slug mal escrito falla el slug y no se reporta además el usuario', function () {
        $this->post(route('organizaciones.store'), organizacionNueva($this->tarifa, ['slug' => 'mal slug', 'admin_username' => '']))
            ->assertSessionHasErrors('slug')->assertSessionDoesntHaveErrors('admin_username');
    });

    it('si el derivado ya existe, el mensaje lo nombra, el campo vuelve vacío como se envió y no se crea nada', function () {
        User::factory()->deOrganizacion(Organizacion::factory()->create())->conRol(Rol::Organizador)->create(['username' => 'iglesia-central-admin']);

        $this->post(route('organizaciones.store'), organizacionNueva($this->tarifa, ['admin_username' => '']))
            ->assertSessionHasErrors('admin_username');

        expect(session('errors')->first('admin_username'))->toContain('«iglesia-central-admin»')
            ->and(session()->getOldInput('admin_username'))->toBeNull()
            ->and(Organizacion::count())->toBe(1);
    });

    it('lo escrito a mano vuelve escrito, choque o falle otro campo', function (array $cambios) {
        User::factory()->deOrganizacion(Organizacion::factory()->create())->conRol(Rol::Organizador)->create(['username' => 'ocupado']);
        $datos = organizacionNueva($this->tarifa, ['admin_username' => 'fihnec-jefe', ...$cambios]);
        $escrito = $datos['admin_username'];

        $this->post(route('organizaciones.store'), $datos)->assertSessionHasErrors();
        expect(session()->getOldInput('admin_username'))->toBe($escrito);
        $this->get(route('organizaciones.create'))->assertSee('value="'.$escrito.'"', false);

        $this->post(route('organizaciones.store'), $datos, ['X-Dialogo' => '/organizaciones/create', 'X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(422)->assertSee('value="'.$escrito.'"', false);
    })->with([
        'falla la contraseña' => [['admin_password' => '', 'admin_password_confirmation' => '']],
        'falla el nombre' => [['admin_name' => '']],
        'falla el slug' => [['slug' => 'mal slug']],
        'choca el propio usuario' => [['admin_username' => 'ocupado']],
    ]);

    it('si se dejó vacío y falla otra cosa, vuelve vacío y se deriva del slug corregido', function () {
        $this->post(route('organizaciones.store'), organizacionNueva($this->tarifa, ['admin_name' => '', 'admin_username' => '']))
            ->assertSessionHasErrors('admin_name');

        expect(session()->getOldInput('admin_username'))->toBeNull();

        $this->post(route('organizaciones.store'), organizacionNueva($this->tarifa, ['slug' => 'corregido', 'admin_username' => '']))
            ->assertSessionHasNoErrors();

        expect(User::where('username', 'corregido-admin')->exists())->toBeTrue();
    });

    it('por la API, sin admin_username, también se deriva', function () {
        Sanctum::actingAs($this->superadmin);
        $cuerpo = organizacionNueva($this->tarifa);
        unset($cuerpo['admin_username']);

        $this->postJson('/api/organizaciones', $cuerpo)->assertCreated();

        expect(User::whereNotNull('id_organizacion')->pluck('username')->all())->toBe(['iglesia-central-admin']);
    });

    it('el formulario muestra la dirección pública que va a quedar y deja vacío el usuario', function () {
        $this->get(route('organizaciones.create'))->assertOk()
            ->assertSee('Quedará en '.url('/').'/', false)->assertSee('data-slug-destino', false)->assertSee('data-usuario-derivado', false);
    });
});

describe('solo al crear', function () {
    beforeEach(function () {
        $this->organizacion = Organizacion::factory()->deTarifa($this->tarifa)->create(['nombre_organizacion' => 'Vieja']);
        $this->admin = User::factory()->deOrganizacion($this->organizacion)->conRol(Rol::AdministradorOrganizacion)->create();
    });

    it('editar no pide administrador', function () {
        $this->put(route('organizaciones.update', $this->organizacion), ['nombre_organizacion' => 'Nueva', 'plan_tarifa' => $this->tarifa->valorDelPar()])
            ->assertSessionHasNoErrors();

        expect($this->organizacion->fresh()->nombre_organizacion)->toBe('Nueva');
    });

    it('editar no crea usuarios aunque la petición traiga los campos del administrador', function () {
        $antes = User::count();

        $this->put(route('organizaciones.update', $this->organizacion), ['nombre_organizacion' => 'Nueva', 'plan_tarifa' => $this->tarifa->valorDelPar()] + datosDelAdministrador())
            ->assertSessionHasNoErrors();

        expect(User::count())->toBe($antes)->and(User::where('username', 'ana.admin')->exists())->toBeFalse();
    });

    it('restaurar de la papelera no recrea ni duplica usuarios', function () {
        $antes = User::count();
        $this->delete(route('organizaciones.destroy', $this->organizacion));
        $this->post(route('organizaciones.restaurar', $this->organizacion));

        expect(Organizacion::count())->toBe(1)->and(User::count())->toBe($antes);
    });

    it('el formulario de crear muestra el primer administrador y el de editar no', function () {
        $this->get(route('organizaciones.create'))->assertOk()
            ->assertSee('Primer administrador')->assertSee('name="admin_username"', false)->assertSee('name="admin_password_confirmation"', false);

        $this->get(route('organizaciones.edit', $this->organizacion))->assertOk()
            ->assertDontSee('Primer administrador')->assertDontSee('name="admin_username"', false);
    });
});

describe('API', function () {
    it('crea la organización con su administrador y no devuelve datos de él', function () {
        Sanctum::actingAs($this->superadmin);
        $cuerpo = organizacionNueva($this->tarifa);
        unset($cuerpo['activa']);

        $respuesta = $this->postJson('/api/organizaciones', $cuerpo + ['activa' => true])->assertCreated();

        expect(User::where('username', 'ana.admin')->firstOrFail()->id_organizacion)->toBe($respuesta->json('data.id_organizacion'))
            ->and($respuesta->getContent())->not->toContain('clave-segura-1')->not->toContain('ana.admin');
    });

    it('sin los datos del administrador, 422', function () {
        Sanctum::actingAs($this->superadmin);

        $this->postJson('/api/organizaciones', ['nombre_organizacion' => 'X', 'slug' => 'x', 'id_plan' => $this->tarifa->id_plan, 'id_modalidad' => 2])
            ->assertUnprocessable()->assertJsonValidationErrors(['admin_name', 'admin_password'])->assertJsonMissingValidationErrors('admin_username');
    });

    it('un nombre de usuario repetido es 422 y no crea la organización', function () {
        Sanctum::actingAs($this->superadmin);
        User::factory()->deOrganizacion(Organizacion::factory()->create())->conRol(Rol::Organizador)->create(['username' => 'ana.admin']);

        $this->postJson('/api/organizaciones', organizacionNueva($this->tarifa))->assertUnprocessable()->assertJsonValidationErrors('admin_username');

        expect(Organizacion::where('slug', 'iglesia-central')->exists())->toBeFalse();
    });
});
