<?php

use App\Enums\Rol;
use App\Http\Middleware\ExigeCambioDePassword;
use App\Http\Middleware\OrganizacionActiva;
use App\Http\Middleware\RequiereInquilino;
use App\Models\Organizacion;
use App\Models\PlanTarifa;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;

/**
 * RF-MT-16 / RN-33: mientras `users.password_changed_at` sea nula, solo responden el cambio de contraseña y cerrar
 * sesión. Nula al crear y al restablecer; llena cuando la cambia la propia persona.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->plataforma = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->plataforma);
    $this->organizacion = Organizacion::factory()->create();
    $this->admin = User::factory()->deOrganizacion($this->organizacion)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->nuevo = User::factory()->deOrganizacion($this->organizacion)->conRol(Rol::AdministradorOrganizacion)->sinCambiarPassword()->create();
    auth()->logout();
});

function cambioDePassword(string $actual = 'password'): array
{
    return ['current_password' => $actual, 'password' => 'la-mia-propia-1', 'password_confirmation' => 'la-mia-propia-1'];
}

describe('cuándo queda nula y cuándo se llena', function () {
    it('nula en el usuario que crea un administrador', function () {
        $this->actingAs($this->admin)->post(route('usuarios.store'), [
            'name' => 'Olga', 'username' => 'olga', 'password' => 'clave-segura-1', 'password_confirmation' => 'clave-segura-1',
            'roles' => [Rol::Organizador->value],
        ])->assertSessionHasNoErrors();

        expect(User::where('username', 'olga')->firstOrFail()->debeCambiarPassword())->toBeTrue();
    });

    it('nula en el primer administrador de una organización', function () {
        $this->actingAs($this->plataforma);
        $tarifa = PlanTarifa::factory()->modalidad(2)->create();

        $this->post(route('organizaciones.store'), [
            'nombre_organizacion' => 'Nueva', 'slug' => 'nueva', 'id_plan' => $tarifa->id_plan, 'id_modalidad' => 2, 'admin_name' => 'Ana',
        ])->assertOk();

        expect(User::where('username', 'nueva-admin')->firstOrFail()->password_changed_at)->toBeNull();
    });

    it('vuelve a nula cuando un administrador la restablece, por la web y por la API', function (bool $api) {
        $otro = User::factory()->deOrganizacion($this->organizacion)->conRol(Rol::Organizador)->create();
        $datos = ['password' => 'restablecida-1', 'password_confirmation' => 'restablecida-1'];

        if ($api) {
            Sanctum::actingAs($this->admin);
            $this->patchJson("/api/usuarios/{$otro->id}/password", $datos)->assertSuccessful();
        } else {
            $this->actingAs($this->admin)->patch(route('usuarios.restablecer', $otro), $datos)->assertSessionHasNoErrors();
        }

        expect($otro->fresh()->debeCambiarPassword())->toBeTrue();
    })->with(['web' => false, 'API' => true]);

    it('se llena cuando la cambia la propia persona, por la web y por la API, y desde ahí usa el sistema', function (bool $api) {
        $this->freezeSecond();

        if ($api) {
            $token = $this->nuevo->createToken('api')->plainTextToken;
            $this->withToken($token)->putJson('/api/perfil/password', cambioDePassword())->assertNoContent();
            app('auth')->forgetGuards();
            $this->withToken($token)->getJson('/api/me')->assertOk();
        } else {
            $this->actingAs($this->nuevo)->put(route('perfil.password.cambiar'), cambioDePassword())->assertSessionHasNoErrors();
            $this->get(route('inicio'))->assertOk();
        }

        expect($this->nuevo->fresh()->password_changed_at->equalTo(now()))->toBeTrue();
    })->with(['web' => false, 'API' => true]);

    it('un intento fallido no la llena', function () {
        $this->actingAs($this->nuevo)->put(route('perfil.password.cambiar'), cambioDePassword('otra'))->assertSessionHasErrors('current_password');

        expect($this->nuevo->fresh()->debeCambiarPassword())->toBeTrue();
    });

    it('no se puede llenar por asignación masiva ni desde la petición', function () {
        $this->nuevo->update(['password_changed_at' => now()]);
        $this->actingAs($this->admin)->put(route('usuarios.update', $this->nuevo), [
            'name' => 'Otro', 'roles' => [Rol::AdministradorOrganizacion->value], 'password_changed_at' => now()->toDateTimeString(),
        ])->assertSessionHasNoErrors();

        expect($this->nuevo->fresh()->debeCambiarPassword())->toBeTrue();
    });
});

describe('adónde lleva el cambio', function () {
    it('si era obligatorio, al Panel con su mensaje', function () {
        $this->actingAs($this->nuevo)->put(route('perfil.password.cambiar'), cambioDePassword())->assertRedirect(route('inicio'));

        $this->get(route('inicio'))->assertOk()->assertSee('Contraseña cambiada.');
    });

    it('si vino por su cuenta, se queda en la pantalla con su mensaje', function () {
        $this->actingAs($this->admin)->put(route('perfil.password.cambiar'), cambioDePassword())->assertRedirect(route('perfil.password'));

        $this->get(route('perfil.password'))->assertOk()->assertSee('Contraseña cambiada.');
    });
});

describe('mientras no la cambie', function () {
    it('en la web todo lleva a cambiar la contraseña', function (string $metodo, string $ruta) {
        $this->actingAs($this->nuevo)->call($metodo, $ruta)->assertRedirect(route('perfil.password'));
    })->with([
        'inicio' => ['GET', '/inicio'],
        'usuarios' => ['GET', '/usuarios'],
        'tipos de evento' => ['GET', '/configuracion/tipos-evento'],
        'planes' => ['GET', '/planes'],
        'preferencias' => ['POST', '/preferencias/menu'],
        'crear usuario' => ['POST', '/usuarios'],
    ]);

    it('la pantalla de cambio responde y dice por qué', function () {
        $this->actingAs($this->nuevo)->get(route('perfil.password'))->assertOk()->assertSee('Antes de seguir tenés que cambiar tu contraseña.');
        $this->actingAs($this->admin)->get(route('perfil.password'))->assertOk()->assertDontSee('Antes de seguir');
    });

    it('puede cerrar sesión', function () {
        $this->actingAs($this->nuevo)->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
    });

    it('en la API responde 403 con el motivo', function (string $metodo, string $ruta) {
        Sanctum::actingAs($this->nuevo);

        $this->json($metodo, $ruta)->assertForbidden()->assertJsonPath('message', ExigeCambioDePassword::MENSAJE);
    })->with([
        'me' => ['GET', '/api/me'],
        'usuarios' => ['GET', '/api/usuarios'],
        'crear usuario' => ['POST', '/api/usuarios'],
        'planes' => ['GET', '/api/planes'],
        'tipos de evento' => ['GET', '/api/tipos-evento'],
    ]);

    it('en la API puede iniciar sesión y cerrarla', function () {
        $token = $this->postJson('/api/login', ['username' => $this->nuevo->username, 'password' => 'password'])->assertOk()->json('token');

        $this->withToken($token)->postJson('/api/logout')->assertOk();
    });

    it('vale también para el Superadministrador, que no tiene organización', function () {
        $superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->sinCambiarPassword()->create();

        $this->actingAs($superadmin)->get(route('organizaciones.index'))->assertRedirect(route('perfil.password'));
        Sanctum::actingAs($superadmin);
        $this->getJson('/api/organizaciones')->assertForbidden();
    });
});

describe('orden de los middlewares', function () {
    it('una organización suspendida manda: se avisa eso y no el cambio de contraseña', function () {
        $this->actingAs($this->plataforma);
        $this->organizacion->update(['activa' => false]);
        $motivo = $this->nuevo->fresh()->motivoDeNegacionPorOrganizacion();

        Sanctum::actingAs($this->nuevo->fresh());
        $this->getJson('/api/me')->assertForbidden()->assertJsonPath('message', $motivo);

        app('auth')->forgetGuards();
        $this->actingAs($this->nuevo->fresh(), 'web')->get(route('inicio'))->assertRedirect(route('login'));
    });

    it('va antes de «entrá a una organización»', function () {
        $superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->sinCambiarPassword()->create();

        $this->actingAs($superadmin)->get(route('usuarios.index'))->assertRedirect(route('perfil.password'));
    });

    it('va antes del binding: un registro ajeno no responde 404 sino el cambio de contraseña', function () {
        $this->actingAs($this->plataforma);
        $ajeno = User::factory()->deOrganizacion(Organizacion::factory()->create())->create();

        $this->actingAs($this->nuevo)->get(route('usuarios.edit', $ajeno))->assertRedirect(route('perfil.password'));
    });

    it('el orden queda: organización activa, cambio de contraseña, inquilino, binding', function (string $ruta) {
        $orden = app('router')->gatherRouteMiddleware(Route::getRoutes()->getByName($ruta));
        $posiciones = array_map(
            fn (string $clase) => array_search($clase, $orden, true),
            [OrganizacionActiva::class, ExigeCambioDePassword::class, RequiereInquilino::class, SubstituteBindings::class],
        );

        expect($posiciones)->not->toContain(false);
        $ordenadas = $posiciones;
        sort($ordenadas);
        expect($posiciones)->toBe($ordenadas);
    })->with(['usuarios.edit', 'api.usuarios.show']);

    it('toda ruta autenticada lo lleva, salvo las del cambio de contraseña y cerrar sesión', function () {
        $sinEl = [];

        foreach (Route::getRoutes() as $ruta) {
            $middleware = app('router')->gatherRouteMiddleware($ruta);
            $autenticada = collect($ruta->gatherMiddleware())->contains(fn ($m) => is_string($m) && ($m === 'auth' || str_starts_with($m, 'auth:')));

            if ($autenticada && ! in_array(ExigeCambioDePassword::class, $middleware, true)) {
                $sinEl[] = $ruta->methods()[0].' '.$ruta->uri();
            }
        }

        sort($sinEl);
        expect($sinEl)->toBe(['GET perfil/password', 'POST api/logout', 'POST logout', 'PUT api/perfil/password', 'PUT perfil/password']);
    });
});
