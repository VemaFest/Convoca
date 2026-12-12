<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

/**
 * RF-MT-14, cambio de la contraseña propia. Lo contrario del restablecimiento por un administrador: exige
 * la contraseña actual, conserva la sesión (web) o el token (API) desde donde se hace el cambio, y revoca
 * todo lo demás.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    Auth::setUser(User::factory()->superadministrador()->create()); // el actor de la auditoría
    $this->organizacion = Organizacion::factory()->create();
    $this->usuario = User::factory()->deOrganizacion($this->organizacion)->conRol(Rol::Organizador)
        ->create(['password' => Hash::make('clave-actual-1')]);
    $this->otro = User::factory()->deOrganizacion($this->organizacion)->conRol(Rol::Organizador)
        ->create(['password' => Hash::make('clave-de-otro-1')]);
    Auth::forgetGuards();
});

function datosDePerfil(array $cambios = []): array
{
    return array_merge(['current_password' => 'clave-actual-1', 'password' => 'clave-nueva-1', 'password_confirmation' => 'clave-nueva-1'], $cambios);
}

function filaDeSesion(string $id, int $usuario): void
{
    DB::table('sessions')->insert(['id' => $id, 'user_id' => $usuario, 'ip_address' => '127.0.0.1', 'user_agent' => 'x', 'payload' => 'x', 'last_activity' => time()]);
}

describe('web', function () {
    it('muestra el formulario a cualquier usuario autenticado, también al Superadministrador', function () {
        $this->actingAs($this->usuario)->get(route('perfil.password'))->assertOk()->assertSee('Cambiar mi contraseña')->assertSee('name="current_password"', false);

        $this->actingAs(User::factory()->superadministrador()->create())->get(route('perfil.password'))->assertOk();
    });

    it('un visitante va al login', function () {
        $this->get(route('perfil.password'))->assertRedirect(route('login'));
        $this->put(route('perfil.password.cambiar'), datosDePerfil())->assertRedirect(route('login'));
    });

    it('cambia la contraseña con la actual correcta', function () {
        $this->actingAs($this->usuario)->put(route('perfil.password.cambiar'), datosDePerfil())
            ->assertRedirect(route('perfil.password'))->assertSessionHas('ok');

        $nuevo = $this->usuario->fresh();
        expect(Hash::check('clave-nueva-1', $nuevo->password))->toBeTrue()
            ->and(Hash::check('clave-actual-1', $nuevo->password))->toBeFalse();
    });

    it('con la actual incorrecta no cambia nada y lo dice en el campo', function () {
        $this->actingAs($this->usuario)->put(route('perfil.password.cambiar'), datosDePerfil(['current_password' => 'equivocada']))
            ->assertSessionHasErrors(['current_password' => 'La contraseña actual no es correcta.']);

        expect(Hash::check('clave-actual-1', $this->usuario->fresh()->password))->toBeTrue();
    });

    it('exige la actual: sin ella no cambia', function () {
        $this->actingAs($this->usuario)->put(route('perfil.password.cambiar'), ['password' => 'clave-nueva-1', 'password_confirmation' => 'clave-nueva-1'])
            ->assertSessionHasErrors('current_password');

        expect(Hash::check('clave-actual-1', $this->usuario->fresh()->password))->toBeTrue();
    });

    it('rechaza la nueva igual a la actual, corta, larga o sin confirmar', function (array $cambios, string $campo) {
        $this->actingAs($this->usuario)->put(route('perfil.password.cambiar'), datosDePerfil($cambios))->assertSessionHasErrors($campo);

        expect(Hash::check('clave-actual-1', $this->usuario->fresh()->password))->toBeTrue();
    })->with([
        'igual a la actual' => [['password' => 'clave-actual-1', 'password_confirmation' => 'clave-actual-1'], 'password'],
        'corta' => [['password' => 'corta', 'password_confirmation' => 'corta'], 'password'],
        'larga' => [['password' => str_repeat('a', 73), 'password_confirmation' => str_repeat('a', 73)], 'password'],
        'sin confirmar' => [['password_confirmation' => 'otra-cosa-1'], 'password'],
    ]);

    it('conserva la sesión actual y cierra las demás del mismo usuario, sin tocar las de otros', function () {
        // La petición toma su id de la cookie de sesión: el cliente de pruebas la cifra como el navegador.
        $actual = Str::random(40);
        $nombre = config('session.cookie');
        $this->actingAs($this->usuario)->withCookie($nombre, $actual);
        filaDeSesion($actual, $this->usuario->id);
        filaDeSesion('otra-sesion-del-usuario', $this->usuario->id);
        filaDeSesion('sesion-de-otro', $this->otro->id);

        $this->put(route('perfil.password.cambiar'), datosDePerfil())->assertSessionHas('ok');

        expect(DB::table('sessions')->pluck('id')->all())->toEqualCanonicalizing([$actual, 'sesion-de-otro']);
        $this->assertAuthenticatedAs($this->usuario);
    });

    it('revoca todos los tokens de la API del usuario, no los de otros', function () {
        $this->usuario->createToken('a');
        $this->usuario->createToken('b');
        $this->otro->createToken('c');

        $this->actingAs($this->usuario)->put(route('perfil.password.cambiar'), datosDePerfil());

        expect($this->usuario->tokens()->count())->toBe(0)->and($this->otro->tokens()->count())->toBe(1);
    });

    it('rota el remember_token', function () {
        $this->usuario->forceFill(['remember_token' => 'viejo'])->save();

        $this->actingAs($this->usuario)->put(route('perfil.password.cambiar'), datosDePerfil());

        expect($this->usuario->fresh()->remember_token)->not->toBe('viejo')->not->toBeNull();
    });

    it('solo cambia la contraseña del propio usuario, aunque la petición traiga otro id', function () {
        $this->actingAs($this->usuario)->put(route('perfil.password.cambiar'), datosDePerfil(['id' => $this->otro->id, 'user_id' => $this->otro->id, 'username' => 'otro']));

        expect(Hash::check('clave-de-otro-1', $this->otro->fresh()->password))->toBeTrue()
            ->and($this->usuario->fresh()->username)->not->toBe('otro');
    });

    it('funciona para el Superadministrador, que no tiene organización', function () {
        $sa = User::factory()->superadministrador()->create(['password' => Hash::make('clave-actual-1')]);

        $this->actingAs($sa)->put(route('perfil.password.cambiar'), datosDePerfil())->assertSessionHas('ok');

        expect(Hash::check('clave-nueva-1', $sa->fresh()->password))->toBeTrue();
    });

    it('limita los fallos de la contraseña actual: al sexto intento, 429 aunque acierte', function () {
        $this->actingAs($this->usuario);
        foreach (range(1, 5) as $_) {
            $this->put(route('perfil.password.cambiar'), datosDePerfil(['current_password' => 'mala']))->assertSessionHasErrors('current_password');
        }

        $this->put(route('perfil.password.cambiar'), datosDePerfil())->assertStatus(429);

        expect(Hash::check('clave-actual-1', $this->usuario->fresh()->password))->toBeTrue();
        RateLimiter::clear('perfil-password|'.$this->usuario->id);
    });

    it('un cambio correcto limpia el contador', function () {
        $this->actingAs($this->usuario);
        foreach (range(1, 4) as $_) {
            $this->put(route('perfil.password.cambiar'), datosDePerfil(['current_password' => 'mala']));
        }
        $this->put(route('perfil.password.cambiar'), datosDePerfil())->assertSessionHas('ok');

        expect(RateLimiter::attempts('perfil-password|'.$this->usuario->id))->toBe(0);
    });

    it('los fallos de un usuario no bloquean el cambio de otro', function () {
        $this->actingAs($this->otro);
        foreach (range(1, 5) as $_) {
            $this->put(route('perfil.password.cambiar'), datosDePerfil(['current_password' => 'mala']))->assertSessionHasErrors('current_password');
        }
        $this->put(route('perfil.password.cambiar'), datosDePerfil())->assertStatus(429);

        $this->actingAs($this->usuario)->put(route('perfil.password.cambiar'), datosDePerfil())->assertSessionHas('ok');

        RateLimiter::clear('perfil-password|'.$this->otro->id);
    });

    it('el enlace está en el menú', function () {
        $this->actingAs($this->usuario)->get(route('inicio'))->assertSee(route('perfil.password'), false);
    });
});

describe('API', function () {
    it('sin token, 401', function () {
        $this->putJson('/api/perfil/password', datosDePerfil())->assertUnauthorized();
    });

    it('cambia la contraseña, conserva el token usado y revoca los demás', function () {
        $conservado = $this->usuario->createToken('actual');
        $this->usuario->createToken('otro-dispositivo');
        $ajeno = $this->otro->createToken('ajeno');
        filaDeSesion('sesion-web', $this->usuario->id);
        filaDeSesion('sesion-ajena', $this->otro->id);

        $this->withToken($conservado->plainTextToken)->putJson('/api/perfil/password', datosDePerfil())->assertNoContent();

        expect(Hash::check('clave-nueva-1', $this->usuario->fresh()->password))->toBeTrue()
            ->and($this->usuario->tokens()->pluck('id')->all())->toBe([$conservado->accessToken->id])
            ->and(PersonalAccessToken::find($ajeno->accessToken->id))->not->toBeNull()
            ->and(DB::table('sessions')->pluck('id')->all())->toBe(['sesion-ajena']);

        $this->withToken($conservado->plainTextToken)->getJson('/api/me')->assertOk();
    });

    it('con la actual incorrecta, 422 y no cambia nada', function () {
        Sanctum::actingAs($this->usuario);

        $this->putJson('/api/perfil/password', datosDePerfil(['current_password' => 'mala']))->assertUnprocessable()->assertJsonValidationErrors('current_password');

        expect(Hash::check('clave-actual-1', $this->usuario->fresh()->password))->toBeTrue();
    });

    it('rechaza la nueva igual a la actual', function () {
        Sanctum::actingAs($this->usuario);

        $this->putJson('/api/perfil/password', datosDePerfil(['password' => 'clave-actual-1', 'password_confirmation' => 'clave-actual-1']))->assertJsonValidationErrors('password');
    });

    it('el Superadministrador también puede, sin inquilino y sin recibir 409', function () {
        $sa = User::factory()->superadministrador()->create(['password' => Hash::make('clave-actual-1')]);
        Sanctum::actingAs($sa);

        $this->putJson('/api/perfil/password', datosDePerfil())->assertNoContent();
    });

    it('limita los fallos de la actual: 429 al sexto intento', function () {
        Sanctum::actingAs($this->usuario);
        foreach (range(1, 5) as $_) {
            $this->putJson('/api/perfil/password', datosDePerfil(['current_password' => 'mala']))->assertUnprocessable();
        }

        $this->putJson('/api/perfil/password', datosDePerfil())->assertStatus(429);
        RateLimiter::clear('perfil-password|'.$this->usuario->id);
    });

    it('un cambio correcto limpia el contador', function () {
        Sanctum::actingAs($this->usuario);
        foreach (range(1, 4) as $_) {
            $this->putJson('/api/perfil/password', datosDePerfil(['current_password' => 'mala']))->assertUnprocessable();
        }
        $this->putJson('/api/perfil/password', datosDePerfil())->assertNoContent();

        expect(RateLimiter::attempts('perfil-password|'.$this->usuario->id))->toBe(0);
    });

    it('una organización suspendida no puede cambiarla (RF-MT-06)', function () {
        $this->organizacion->activa = false;
        $this->organizacion->saveQuietly();
        Sanctum::actingAs($this->usuario->fresh());

        $this->putJson('/api/perfil/password', datosDePerfil())->assertForbidden();
    });
});
