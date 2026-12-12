<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\PlanTarifa;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

/**
 * RF-MT-06: las organizaciones inactivas o vencidas no dejan entrar a sus usuarios, ni por la web ni por
 * la API, ni en el login ni con una sesión o token ya abiertos. Usa `Organizacion::estado()`: los casos de
 * borde de esa función están en Unit/OrganizacionEstadoTest.
 */
beforeEach(function () {
    Carbon::setTestNow('2026-12-12 10:00:00');
    $this->seed(RolesSeeder::class);
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create(['username' => 'super', 'password' => Hash::make('secreto-123')]);
    $this->actingAs($this->superadmin);
    $this->tarifa = PlanTarifa::factory()->modalidad(2)->create(); // Mensual: umbral de 7 días
});

afterEach(function () {
    Carbon::setTestNow();
});

/**
 * Una organización con su Administrador, sin dejar a nadie autenticado.
 *
 * @return array{0: Organizacion, 1: User}
 */
function organizacionConAdministrador(PlanTarifa $tarifa, array $datos = []): array
{
    Auth::setUser(User::whereNull('id_organizacion')->orderBy('id')->firstOrFail()); // el actor de la auditoría
    $organizacion = Organizacion::factory()->deTarifa($tarifa)->create($datos);
    $usuario = User::factory()->deOrganizacion($organizacion)->conRol(Rol::AdministradorOrganizacion)->create(['password' => Hash::make('secreto-123')]);
    Auth::forgetGuards();

    return [$organizacion, $usuario];
}

/** Los estados, con lo que corresponde a cada uno. */
dataset('estados', [
    'Activa' => [['fecha_vencimiento' => '2027-06-01'], 'Activa', true],
    'Activa sin vencimiento' => [['fecha_vencimiento' => null], 'Activa', true],
    'Plan por vencer' => [['fecha_vencimiento' => '2026-12-14'], 'Plan por vencer', true],
    'Plan por vencer, el día del vencimiento' => [['fecha_vencimiento' => '2026-12-12'], 'Plan por vencer', true],
    'Vencida' => [['fecha_vencimiento' => '2026-12-11'], 'Vencida', false],
    'Inactiva' => [['activa' => false], 'Inactiva', false],
    'Inactiva y vencida' => [['activa' => false, 'fecha_vencimiento' => '2020-01-01'], 'Inactiva', false],
]);

describe('web', function () {
    it('deja entrar o niega el login según el estado, el mismo que muestra el badge', function (array $datos, string $estado, bool $entra) {
        [$organizacion, $usuario] = organizacionConAdministrador($this->tarifa, $datos);
        expect($organizacion->estado())->toBe($estado);

        $respuesta = $this->post('/login', ['username' => $usuario->username, 'password' => 'secreto-123']);

        if ($entra) {
            $respuesta->assertRedirect(route('inicio'));
            $this->assertAuthenticatedAs($usuario);
        } else {
            $respuesta->assertSessionHasErrors('username');
            $this->assertGuest();
        }
    })->with('estados');

    it('corta la sesión que ya estaba abierta cuando la organización se suspende', function () {
        [$organizacion, $usuario] = organizacionConAdministrador($this->tarifa);
        $this->actingAs($usuario)->get(route('inicio'))->assertOk();

        $this->actingAs($this->superadmin);
        $organizacion->activa = false;
        $organizacion->save();

        $this->actingAs($usuario->fresh())->get(route('inicio'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['username' => 'Tu organización está suspendida. Pedile al administrador de la plataforma que la active.']);
        $this->assertGuest();
    });

    it('corta la sesión cuando la organización vence', function () {
        [, $usuario] = organizacionConAdministrador($this->tarifa, ['fecha_vencimiento' => '2026-12-12']);
        $this->actingAs($usuario)->get(route('inicio'))->assertOk();

        Carbon::setTestNow('2026-12-13 00:00:01');

        $this->actingAs($usuario->fresh())->get(route('inicio'))->assertRedirect(route('login'))->assertSessionHasErrors('username');
    });

    it('dice cuándo venció', function () {
        [, $usuario] = organizacionConAdministrador($this->tarifa, ['fecha_vencimiento' => '2026-12-01']);

        $this->post('/login', ['username' => $usuario->username, 'password' => 'secreto-123'])->assertSessionHasErrors('username');

        expect(session('errors')->first('username'))->toContain('venció el 01/12/2026');
    });

    it('protege todas las pantallas de datos, no solo el inicio', function () {
        [, $usuario] = organizacionConAdministrador($this->tarifa, ['activa' => false]);
        $this->actingAs($usuario);

        $this->get(route('usuarios.index'))->assertRedirect(route('login'));
        $this->get(route('organizaciones.index'))->assertRedirect(route('login'));
    });

    it('no afecta al Superadministrador, que no pertenece a ninguna organización', function () {
        organizacionConAdministrador($this->tarifa, ['activa' => false]);

        $this->post('/login', ['username' => 'super', 'password' => 'secreto-123'])->assertRedirect(route('inicio'));
    });

    it('no afecta a los usuarios de otra organización', function () {
        organizacionConAdministrador($this->tarifa, ['activa' => false]);
        [, $otro] = organizacionConAdministrador($this->tarifa);

        $this->actingAs($otro)->get(route('inicio'))->assertOk();
    });

    it('niega a quien pertenece a una organización en la papelera', function () {
        [$organizacion, $usuario] = organizacionConAdministrador($this->tarifa);
        $this->actingAs($this->superadmin);
        $organizacion->delete();

        $this->actingAs($usuario->fresh())->get(route('inicio'))->assertRedirect(route('login'))->assertSessionHasErrors('username');
    });

    it('una vez reactivada la organización, vuelve a entrar', function () {
        [$organizacion, $usuario] = organizacionConAdministrador($this->tarifa, ['activa' => false]);
        $this->post('/login', ['username' => $usuario->username, 'password' => 'secreto-123'])->assertSessionHasErrors('username');

        $this->actingAs($this->superadmin);
        $organizacion->activa = true;
        $organizacion->save();
        Auth::forgetGuards();

        $this->post('/login', ['username' => $usuario->username, 'password' => 'secreto-123'])->assertRedirect(route('inicio'));
    });
});

describe('API', function () {
    it('entrega o niega el token según el estado', function (array $datos, string $estado, bool $entra) {
        [, $usuario] = organizacionConAdministrador($this->tarifa, $datos);

        $respuesta = $this->postJson('/api/login', ['username' => $usuario->username, 'password' => 'secreto-123']);

        if ($entra) {
            $respuesta->assertOk()->assertJsonStructure(['token']);
        } else {
            $respuesta->assertForbidden()->assertJsonMissingPath('token');
            expect($usuario->tokens()->count())->toBe(0);
        }
    })->with('estados');

    it('niega con 403 y el motivo al token que ya estaba emitido, sin revocarlo', function () {
        [$organizacion, $usuario] = organizacionConAdministrador($this->tarifa);
        $token = $this->postJson('/api/login', ['username' => $usuario->username, 'password' => 'secreto-123'])->json('token');
        $this->withToken($token)->getJson('/api/me')->assertOk();

        $this->actingAs($this->superadmin);
        $organizacion->activa = false;
        $organizacion->save();
        Auth::forgetGuards();

        $this->withToken($token)->getJson('/api/me')->assertForbidden()->assertJsonPath('message', fn ($m) => str_contains($m, 'suspendida'));
        $this->withToken($token)->getJson('/api/usuarios')->assertForbidden();
        expect($usuario->tokens()->count())->toBe(1);

        $this->actingAs($this->superadmin);
        $organizacion->activa = true;
        $organizacion->save();
        Auth::forgetGuards();

        $this->withToken($token)->getJson('/api/me')->assertOk();
    });

    it('con Sanctum::actingAs también aplica a vencidas, y deja pasar a Plan por vencer', function () {
        [, $vencida] = organizacionConAdministrador($this->tarifa, ['fecha_vencimiento' => '2026-12-11']);
        [, $porVencer] = organizacionConAdministrador($this->tarifa, ['fecha_vencimiento' => '2026-12-14']);

        Sanctum::actingAs($vencida);
        $this->getJson('/api/me')->assertForbidden();

        Sanctum::actingAs($porVencer);
        $this->getJson('/api/me')->assertOk();
    });

    it('no afecta al Superadministrador', function () {
        organizacionConAdministrador($this->tarifa, ['activa' => false]);

        Sanctum::actingAs($this->superadmin);
        $this->getJson('/api/me')->assertOk();
    });

    it('un login con contraseña mala sigue siendo 401, no 403', function () {
        [, $usuario] = organizacionConAdministrador($this->tarifa, ['activa' => false]);

        $this->postJson('/api/login', ['username' => $usuario->username, 'password' => 'mala'])->assertUnauthorized();
    });
});
