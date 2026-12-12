<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\User;
use App\Rules\PasswordCabeEnBcrypt;
use Database\Seeders\RolesSeeder;
use Illuminate\Hashing\BcryptHasher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

/**
 * bcrypt admite 72 BYTES; `max:72` mide caracteres. Una contraseña de 73 bytes hecha con caracteres
 * acentuados tiene solo 37 caracteres: pasaba `max:72` y reventaba al hashear (500). Tiene que ser 422 en
 * los tres caminos que guardan una contraseña: alta de usuario, restablecimiento y cambio propio, por la
 * web y por la API. Con ASCII los dos contadores coinciden, y la prueba no probaría nada.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    Auth::setUser(User::factory()->superadministrador()->create()); // el actor de la auditoría
    $org = Organizacion::factory()->create();
    $this->admin = User::factory()->deOrganizacion($org)->conRol(Rol::AdministradorOrganizacion)->create(['password' => Hash::make('clave-actual-1')]);
    $this->objetivo = User::factory()->deOrganizacion($org)->conRol(Rol::Organizador)->create(['password' => Hash::make('clave-del-otro-1')]);
    Auth::forgetGuards();
});

/** 37 caracteres, 73 bytes: la «á» pesa dos. */
function passwordDe73Bytes(): string
{
    return 'a'.str_repeat('á', 36);
}

/** 36 caracteres, 72 bytes: el máximo que bcrypt admite. */
function passwordDe72Bytes(): string
{
    return str_repeat('á', 36);
}

it('la prueba usa de verdad una contraseña de 37 caracteres y 73 bytes', function () {
    expect(mb_strlen(passwordDe73Bytes()))->toBe(37)
        ->and(strlen(passwordDe73Bytes()))->toBe(73)
        ->and(strlen(passwordDe72Bytes()))->toBe(72);
});

it('sin la regla la contraseña se hashea truncada, o lanza si el hasher tiene límite: ninguna de las dos es aceptable', function () {
    // Con la configuración por omisión (BCRYPT_LIMIT sin definir) bcrypt corta en silencio en el byte 72:
    // todo lo que sigue se ignora, y el usuario cree tener una contraseña más larga de la que vale.
    $hash = Hash::make(passwordDe73Bytes());
    expect(Hash::check(substr(passwordDe73Bytes(), 0, 72), $hash))->toBeTrue();

    // Con BCRYPT_LIMIT=72 el hasher lanza: sería un 500 en vez de un 422.
    expect(fn () => (new BcryptHasher(['limit' => 72]))->make(passwordDe73Bytes()))->toThrow(InvalidArgumentException::class);

    // El login no hashea: compara, y con un valor largo no lanza.
    expect((new BcryptHasher(['limit' => 72]))->check(passwordDe73Bytes(), Hash::make('otra-clave-1')))->toBeFalse();
});

describe('API', function () {
    it('el alta de usuario responde 422', function () {
        Sanctum::actingAs($this->admin);
        $p = passwordDe73Bytes();

        $this->postJson('/api/usuarios', ['name' => 'N', 'username' => 'nuevo.u', 'password' => $p, 'password_confirmation' => $p, 'roles' => [Rol::Organizador->value]])
            ->assertUnprocessable()->assertJsonValidationErrors('password');

        expect(User::where('username', 'nuevo.u')->exists())->toBeFalse();
    });

    it('el restablecimiento responde 422', function () {
        Sanctum::actingAs($this->admin);
        $p = passwordDe73Bytes();

        $this->patchJson("/api/usuarios/{$this->objetivo->id}/password", ['password' => $p, 'password_confirmation' => $p])
            ->assertUnprocessable()->assertJsonValidationErrors('password');

        expect(Hash::check('clave-del-otro-1', $this->objetivo->fresh()->password))->toBeTrue();
    });

    it('el cambio propio responde 422', function () {
        Sanctum::actingAs($this->admin);
        $p = passwordDe73Bytes();

        $this->putJson('/api/perfil/password', ['current_password' => 'clave-actual-1', 'password' => $p, 'password_confirmation' => $p])
            ->assertUnprocessable()->assertJsonValidationErrors('password');

        expect(Hash::check('clave-actual-1', $this->admin->fresh()->password))->toBeTrue();
    });

    it('el mensaje habla de caracteres, no de bytes', function () {
        Sanctum::actingAs($this->admin);
        $p = passwordDe73Bytes();

        $mensaje = $this->putJson('/api/perfil/password', ['current_password' => 'clave-actual-1', 'password' => $p, 'password_confirmation' => $p])->json('errors.password.0');

        expect($mensaje)->toContain('demasiado larga')->not->toContain('byte');
    });

    it('con 72 bytes exactos (36 caracteres) sí se acepta en los tres caminos', function () {
        Sanctum::actingAs($this->admin);
        $p = passwordDe72Bytes();

        $this->postJson('/api/usuarios', ['name' => 'N', 'username' => 'nuevo.u', 'password' => $p, 'password_confirmation' => $p, 'roles' => [Rol::Organizador->value]])->assertCreated();
        $this->patchJson("/api/usuarios/{$this->objetivo->id}/password", ['password' => $p, 'password_confirmation' => $p])->assertNoContent();
        $this->putJson('/api/perfil/password', ['current_password' => 'clave-actual-1', 'password' => $p, 'password_confirmation' => $p])->assertNoContent();

        expect(Hash::check($p, $this->admin->fresh()->password))->toBeTrue();
    });
});

describe('web', function () {
    it('el alta de usuario vuelve con el error, no con un 500', function () {
        $p = passwordDe73Bytes();

        $this->actingAs($this->admin)->post(route('usuarios.store'), ['name' => 'N', 'username' => 'nuevo.u', 'password' => $p, 'password_confirmation' => $p, 'roles' => [Rol::Organizador->value]])
            ->assertSessionHasErrors('password');

        expect(User::where('username', 'nuevo.u')->exists())->toBeFalse();
    });

    it('el restablecimiento vuelve con el error', function () {
        $p = passwordDe73Bytes();

        $this->actingAs($this->admin)->patch(route('usuarios.restablecer', $this->objetivo), ['password' => $p, 'password_confirmation' => $p])
            ->assertSessionHasErrors('password');

        expect(Hash::check('clave-del-otro-1', $this->objetivo->fresh()->password))->toBeTrue();
    });

    it('el cambio propio vuelve con el error', function () {
        $p = passwordDe73Bytes();

        $this->actingAs($this->admin)->put(route('perfil.password.cambiar'), ['current_password' => 'clave-actual-1', 'password' => $p, 'password_confirmation' => $p])
            ->assertSessionHasErrors('password');

        expect(Hash::check('clave-actual-1', $this->admin->fresh()->password))->toBeTrue();
    });
});

describe('la regla', function () {
    it('mide bytes: ASCII hasta 72, acentuados hasta 36 caracteres', function () {
        $falla = function (string $valor): bool {
            $fallo = false;
            (new PasswordCabeEnBcrypt)->validate('password', $valor, function () use (&$fallo) {
                $fallo = true;
            });

            return $fallo;
        };

        expect($falla(str_repeat('a', 72)))->toBeFalse()
            ->and($falla(str_repeat('a', 73)))->toBeTrue()
            ->and($falla(passwordDe72Bytes()))->toBeFalse()
            ->and($falla(passwordDe73Bytes()))->toBeTrue()
            ->and($falla(str_repeat('ñ', 37)))->toBeTrue()
            ->and($falla(''))->toBeFalse();
    });
});
