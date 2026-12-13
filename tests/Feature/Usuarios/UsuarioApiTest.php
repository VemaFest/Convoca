<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

/**
 * API de usuarios. El guard de Sanctum con Spatie se prueba con un usuario de organización: al
 * Superadministrador `Gate::before` le concede todo sin consultar a Spatie, así que con él la
 * prueba pasaría en falso. El Superadministrador no tiene inquilino en la API: recibe 409.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->superadmin);
    $this->orgX = Organizacion::factory()->create(['nombre_organizacion' => 'Org X']);
    $this->orgY = Organizacion::factory()->create(['nombre_organizacion' => 'Org Y']);
    $this->adminX = User::factory()->deOrganizacion($this->orgX)->conRol(Rol::AdministradorOrganizacion)->create(['name' => 'Ana Admin', 'username' => 'ana.x', 'password' => 'secreto-123']);
    $this->adminY = User::factory()->deOrganizacion($this->orgY)->conRol(Rol::AdministradorOrganizacion)->create(['name' => 'Yago Admin', 'username' => 'yago.y']);
    $this->organizadorX = User::factory()->deOrganizacion($this->orgX)->conRol(Rol::Organizador)->create(['name' => 'Olga', 'username' => 'olga.x', 'password' => 'secreto-123']);
    auth()->logout();
    Auth::forgetGuards();
});

/**
 * @return array<string, mixed>
 */
function usuarioApi(array $cambios = []): array
{
    return array_merge([
        'name' => 'Nuevo Usuario',
        'username' => 'nuevo.usuario',
        'password' => 'clave-segura-1',
        'password_confirmation' => 'clave-segura-1',
        'roles' => [Rol::Organizador->value],
    ], $cambios);
}

describe('con el token real', function () {
    test('el token de POST /api/login de un Administrador abre y usa /api/usuarios (Spatie resuelve el guard de Sanctum)', function () {
        $token = $this->postJson('/api/login', ['username' => 'ana.x', 'password' => 'secreto-123'])->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/usuarios')->assertOk()->assertJsonPath('data.0.username', 'ana.x')->assertJsonPath('data.0.roles', [Rol::AdministradorOrganizacion->value]);
        $this->withToken($token)->postJson('/api/usuarios', usuarioApi())->assertCreated()->assertJsonPath('data.id_organizacion', $this->orgX->id_organizacion);
    });

    test('el token de un Organizador no abre nada de usuarios: 403', function () {
        $token = $this->postJson('/api/login', ['username' => 'olga.x', 'password' => 'secreto-123'])->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/usuarios')->assertForbidden();
        $this->withToken($token)->postJson('/api/usuarios', usuarioApi())->assertForbidden();
        expect(User::where('username', 'nuevo.usuario')->exists())->toBeFalse();
    });

    test('un Organizador tampoco ve el detalle de un compañero: 403', function () {
        Sanctum::actingAs($this->organizadorX);

        $this->getJson('/api/usuarios/'.$this->adminX->id)->assertForbidden();
        $this->getJson('/api/usuarios/'.$this->organizadorX->id)->assertForbidden();
    });

    test('sin token todo devuelve 401 y no escribe nada', function () {
        $this->getJson('/api/usuarios')->assertUnauthorized();
        $this->getJson('/api/usuarios/'.$this->organizadorX->id)->assertUnauthorized();
        $this->postJson('/api/usuarios', usuarioApi())->assertUnauthorized();
        $this->putJson('/api/usuarios/'.$this->organizadorX->id, ['name' => 'X', 'roles' => [Rol::Organizador->value]])->assertUnauthorized();
        $this->patchJson('/api/usuarios/'.$this->organizadorX->id.'/password', ['password' => 'clave-nueva-1', 'password_confirmation' => 'clave-nueva-1'])->assertUnauthorized();

        expect(User::where('username', 'nuevo.usuario')->exists())->toBeFalse()
            ->and(Hash::check('clave-nueva-1', $this->organizadorX->fresh()->password))->toBeFalse();
    });
});

describe('el Superadministrador, sin organización en la API', function () {
    test('recibe 409 y no ve ni escribe nada de usuarios', function () {
        Sanctum::actingAs($this->superadmin);

        $this->getJson('/api/usuarios')->assertStatus(409);
        $this->postJson('/api/usuarios', usuarioApi())->assertStatus(409);
        $this->getJson('/api/usuarios/'.$this->adminX->id)->assertStatus(409);
        $this->putJson('/api/usuarios/'.$this->adminX->id, ['name' => 'X', 'roles' => [Rol::Organizador->value]])->assertStatus(409);
        $this->patchJson('/api/usuarios/'.$this->adminX->id.'/password', ['password' => 'clave-nueva-1', 'password_confirmation' => 'clave-nueva-1'])->assertStatus(409);

        expect(User::where('username', 'nuevo.usuario')->exists())->toBeFalse();
    });

    test('un header o un parámetro no le dan organización', function () {
        Sanctum::actingAs($this->superadmin);

        $this->getJson('/api/usuarios?id_organizacion='.$this->orgX->id_organizacion, ['X-Organizacion' => $this->orgX->id_organizacion])->assertStatus(409);
    });
});

describe('listado y detalle', function () {
    test('lista solo los usuarios de la organización del token, sin Superadministradores ni datos sensibles', function () {
        Sanctum::actingAs($this->adminX);

        $respuesta = $this->getJson('/api/usuarios')->assertOk();

        expect($respuesta->json('data.*.username'))->toBe(['ana.x', 'olga.x'])
            ->and($respuesta->json('meta.total'))->toBe(2)
            ->and($respuesta->json('data.0'))->not->toHaveKeys(['password', 'remember_token'])
            ->and(array_keys($respuesta->json('data.0')))->toBe(['id', 'id_organizacion', 'name', 'username', 'id_participante', 'roles', 'created_at', 'updated_at']);
    });

    test('busca, filtra por rol y rechaza parámetros inválidos con 422', function () {
        Sanctum::actingAs($this->adminX);

        expect($this->getJson('/api/usuarios?q=olga')->json('data.*.username'))->toBe(['olga.x'])
            ->and($this->getJson('/api/usuarios?rol='.rawurlencode(Rol::AdministradorOrganizacion->value))->json('data.*.username'))->toBe(['ana.x']);

        $this->getJson('/api/usuarios?per_page=1000')->assertUnprocessable();
        $this->getJson('/api/usuarios?rol=Superadministrador')->assertUnprocessable();
    });

    test('el detalle de uno propio es 200 y el de otra organización o el de un Superadministrador, 404', function () {
        Sanctum::actingAs($this->adminX);

        $this->getJson('/api/usuarios/'.$this->organizadorX->id)->assertOk()->assertJsonPath('data.username', 'olga.x');
        $this->getJson('/api/usuarios/'.$this->adminY->id)->assertNotFound();
        $this->getJson('/api/usuarios/'.$this->superadmin->id)->assertNotFound();
    });
});

describe('alta', function () {
    test('crea el usuario en la organización del token, con el rol en el equipo de esa organización', function () {
        Sanctum::actingAs($this->adminX);

        $this->postJson('/api/usuarios', usuarioApi(['roles' => [Rol::Organizador->value, Rol::RegistroEntrada->value]]))
            ->assertCreated()->assertJsonPath('data.id_organizacion', $this->orgX->id_organizacion)
            ->assertJsonMissingPath('data.password');

        $nuevo = User::where('username', 'nuevo.usuario')->firstOrFail();
        expect(DB::table('model_has_roles')->where('model_id', $nuevo->id)->pluck('id_organizacion')->unique()->all())->toBe([$this->orgX->id_organizacion])
            ->and(Hash::check('clave-segura-1', $nuevo->password))->toBeTrue();
    });

    test('la organización no viene de la petición', function () {
        Sanctum::actingAs($this->adminX);

        $this->postJson('/api/usuarios', usuarioApi(['id_organizacion' => $this->orgY->id_organizacion]))->assertCreated()->assertJsonPath('data.id_organizacion', $this->orgX->id_organizacion);
        $this->postJson('/api/usuarios', usuarioApi(['username' => 'otro', 'id_organizacion' => null]))->assertCreated()->assertJsonPath('data.id_organizacion', $this->orgX->id_organizacion);
    });

    test('valida con 422 y mensajes en español por campo', function () {
        Sanctum::actingAs($this->adminX);

        $this->postJson('/api/usuarios', [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'username', 'password', 'roles']);
        $this->postJson('/api/usuarios', usuarioApi(['username' => 'yago.y']))->assertUnprocessable()
            ->assertJsonPath('errors.username.0', 'Ese nombre de usuario ya está en uso. Los nombres de usuario son únicos en toda la plataforma, no solo en tu organización: probá con otro.');
        $this->postJson('/api/usuarios', usuarioApi(['roles' => [Rol::Superadministrador->value]]))->assertUnprocessable()->assertJsonValidationErrors('roles.0');
    });
});

describe('edición y contraseña', function () {
    test('actualiza nombre y roles de un usuario propio; la organización y el nombre de usuario no cambian', function () {
        Sanctum::actingAs($this->adminX);

        $this->putJson('/api/usuarios/'.$this->organizadorX->id, ['name' => 'Olga Nueva', 'roles' => [Rol::RegistroEntrada->value], 'username' => 'hack', 'id_organizacion' => $this->orgY->id_organizacion])
            ->assertOk()->assertJsonPath('data.name', 'Olga Nueva')->assertJsonPath('data.roles', [Rol::RegistroEntrada->value])->assertJsonPath('data.username', 'olga.x');

        expect($this->organizadorX->fresh()->id_organizacion)->toBe($this->orgX->id_organizacion);
    });

    test('quitar el rol al único administrador o a uno mismo es 422 con el mensaje', function () {
        Sanctum::actingAs($this->adminX);

        $this->putJson('/api/usuarios/'.$this->adminX->id, ['name' => 'Ana', 'roles' => [Rol::Organizador->value]])->assertUnprocessable()->assertJsonPath('message', fn ($m) => str_contains($m, 'tu propio rol'));

        User::factory()->deOrganizacion($this->orgX)->conRol(Rol::AdministradorOrganizacion)->create(['username' => 'segundo.x']);
        Sanctum::actingAs($this->organizadorX->fresh());
        // Un Organizador no puede tocar nada: 403, y el administrador sigue siéndolo.
        $this->putJson('/api/usuarios/'.$this->adminX->id, ['name' => 'Ana', 'roles' => [Rol::Organizador->value]])->assertForbidden();
        expect(Inquilino::como($this->orgX, fn () => $this->adminX->fresh()->hasRole(Rol::AdministradorOrganizacion->value)))->toBeTrue();
    });

    test('el último administrador no pierde el rol aunque otro administrador lo pida: el mensaje cuenta', function () {
        $segundo = User::factory()->deOrganizacion($this->orgX)->conRol(Rol::AdministradorOrganizacion)->create(['username' => 'segundo.x']);
        Sanctum::actingAs($segundo);

        // Quitarle el rol a Ana deja a «segundo» solo: se puede. Después, quitárselo a «segundo» deja 0: no.
        $this->putJson('/api/usuarios/'.$this->adminX->id, ['name' => 'Ana', 'roles' => [Rol::Organizador->value]])->assertOk();
        $this->putJson('/api/usuarios/'.$segundo->id, ['name' => 'Seg', 'roles' => [Rol::Organizador->value]])->assertUnprocessable();
    });

    test('un usuario de otra organización o un Superadministrador no se alcanza: 404', function () {
        Sanctum::actingAs($this->adminX);
        $cuerpo = ['name' => 'X', 'roles' => [Rol::Organizador->value]];
        $clave = ['password' => 'clave-nueva-1', 'password_confirmation' => 'clave-nueva-1'];

        $this->putJson('/api/usuarios/'.$this->adminY->id, $cuerpo)->assertNotFound();
        $this->putJson('/api/usuarios/'.$this->superadmin->id, $cuerpo)->assertNotFound();
        $this->patchJson('/api/usuarios/'.$this->adminY->id.'/password', $clave)->assertNotFound();
        $this->patchJson('/api/usuarios/'.$this->superadmin->id.'/password', $clave)->assertNotFound();

        expect(Hash::check('clave-nueva-1', $this->adminY->fresh()->password))->toBeFalse()
            ->and(Hash::check('clave-nueva-1', $this->superadmin->fresh()->password))->toBeFalse();
    });

    test('restablece la contraseña con 204 y revoca los tokens de ese usuario', function () {
        $this->organizadorX->createToken('movil');
        Sanctum::actingAs($this->adminX);

        $this->patchJson('/api/usuarios/'.$this->organizadorX->id.'/password', ['password' => 'clave-nueva-1', 'password_confirmation' => 'clave-nueva-1'])->assertNoContent();

        expect(Hash::check('clave-nueva-1', $this->organizadorX->fresh()->password))->toBeTrue()
            ->and(DB::table('personal_access_tokens')->where('tokenable_id', $this->organizadorX->id)->count())->toBe(0);

        $this->patchJson('/api/usuarios/'.$this->organizadorX->id.'/password', ['password' => 'x', 'password_confirmation' => 'y'])->assertUnprocessable()->assertJsonValidationErrors('password');
    });
});

test('no hay baja física ni papelera de usuarios: DELETE no existe', function () {
    Sanctum::actingAs($this->adminX);

    $this->deleteJson('/api/usuarios/'.$this->organizadorX->id)->assertStatus(405);
    $this->getJson('/api/usuarios/papelera')->assertNotFound();
    expect(User::find($this->organizadorX->id))->not->toBeNull();
});
