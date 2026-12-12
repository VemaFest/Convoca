<?php

use App\Models\Organizacion;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

/**
 * API de organizaciones. Con Sanctum::actingAs se prueba la autorización y el
 * formato; la cadena real del token se prueba aparte. La denegación a un usuario
 * de organización se prueba en Base/AutorizacionPlataformaTest.
 */

/**
 * Crea una organización sin dejar a nadie autenticado: la auditoría exige un
 * actor, pero una sesión abierta ocultaría un 401 (Sanctum mira primero la sesión web).
 */
function organizacionSinSesion(): Organizacion
{
    Auth::setUser(User::factory()->superadministrador()->create());
    $organizacion = Organizacion::factory()->create(['nombre_organizacion' => 'Iglesia Central', 'slug' => 'central']);
    Auth::forgetGuards();

    return $organizacion;
}

describe('con el token real', function () {
    test('el token de POST /api/login abre GET /api/organizaciones', function () {
        User::factory()->superadministrador()->create(['username' => 'ana', 'password' => Hash::make('secreto-123')]);
        organizacionSinSesion();

        $token = $this->postJson('/api/login', ['username' => 'ana', 'password' => 'secreto-123'])->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/organizaciones')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'central')
            ->assertJsonPath('data.0.estado', 'Activa');
    });

    test('sin token todo devuelve 401 y no escribe nada', function () {
        $organizacion = organizacionSinSesion();
        $base = '/api/organizaciones';
        $id = $organizacion->id_organizacion;

        $this->getJson($base)->assertUnauthorized();
        $this->getJson("$base/papelera")->assertUnauthorized();
        $this->getJson("$base/$id")->assertUnauthorized();
        $this->postJson($base, ['nombre_organizacion' => 'X'])->assertUnauthorized();
        $this->putJson("$base/$id", ['nombre_organizacion' => 'X'])->assertUnauthorized();
        $this->patchJson("$base/$id/estado", ['activa' => 0])->assertUnauthorized();
        $this->deleteJson("$base/$id")->assertUnauthorized();
        $this->postJson("$base/$id/restaurar")->assertUnauthorized();

        expect(Organizacion::withTrashed()->count())->toBe(1)
            ->and($organizacion->refresh()->nombre_organizacion)->toBe('Iglesia Central')
            ->and($organizacion->activa)->toBeTrue()->and($organizacion->trashed())->toBeFalse();
    });
});

describe('autenticado', function () {
    beforeEach(function () {
        $this->seed(RolesSeeder::class); // el primer administrador (RN-29) necesita su rol
        Storage::fake('public');
        Sanctum::actingAs($this->superadmin = User::factory()->superadministrador()->create());
        $this->tarifa = PlanTarifa::factory()->modalidad(2)->create();
        $this->organizacion = Organizacion::factory()->deTarifa($this->tarifa)->create([
            'nombre_organizacion' => 'Iglesia Central', 'slug' => 'central', 'fecha_vencimiento' => '2027-06-30',
        ]);
    });

    function cuerpoDeOrganizacion(PlanTarifa $tarifa, array $cambios = []): array
    {
        return array_merge([
            'nombre_organizacion' => 'Colegio Norte', 'slug' => 'norte', 'correo_contacto' => 'n@b.test',
            'id_plan' => $tarifa->id_plan, 'id_modalidad' => $tarifa->id_modalidad, 'activa' => true,
        ] + datosDelAdministrador(), $cambios);
    }

    test('el listado trae los campos previstos y ninguno de auditoría', function () {
        $this->getJson('/api/organizaciones')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.plan', $this->tarifa->plan->nombre_plan)
            ->assertJsonPath('data.0.modalidad', 'Mensual')
            ->assertJsonPath('data.0.fecha_vencimiento', '2027-06-30')
            ->assertJsonPath('data.0.logo_url', null)
            ->assertJsonStructure(['data' => [['id_organizacion', 'nombre_organizacion', 'slug', 'correo_contacto', 'telefono', 'logo_url', 'id_plan', 'plan', 'id_modalidad', 'modalidad', 'activa', 'estado', 'fecha_vencimiento', 'created_at', 'updated_at', 'deleted_at']], 'links', 'meta'])
            ->assertJsonMissingPath('data.0.created_by')
            ->assertJsonMissingPath('data.0.logo_path');
    });

    test('busca, filtra y pagina', function () {
        Organizacion::factory()->deTarifa(PlanTarifa::factory()->modalidad(3)->create())->inactiva()->create(['nombre_organizacion' => 'Colegio Norte', 'slug' => 'norte']);

        $this->getJson('/api/organizaciones?q=norte')->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'norte');
        $this->getJson('/api/organizaciones?activa=0')->assertJsonCount(1, 'data')->assertJsonPath('data.0.estado', 'Inactiva');
        $this->getJson('/api/organizaciones?id_plan='.$this->tarifa->id_plan)->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'central');
        $this->getJson('/api/organizaciones?per_page=10')->assertJsonPath('meta.per_page', 10);
        $this->getJson('/api/organizaciones?per_page=1000')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    });

    test('mostrar una organización, y 404 si no existe o está borrada', function () {
        $this->getJson("/api/organizaciones/{$this->organizacion->id_organizacion}")->assertOk()->assertJsonPath('data.slug', 'central');
        $this->getJson('/api/organizaciones/9999')->assertNotFound();

        $this->organizacion->delete();
        $this->getJson("/api/organizaciones/{$this->organizacion->id_organizacion}")->assertNotFound();
    });

    test('crear devuelve 201 y atribuye al actor, sin tomar auditoría del cliente', function () {
        $respuesta = $this->postJson('/api/organizaciones', cuerpoDeOrganizacion($this->tarifa, ['created_by' => 999, 'logo_path' => 'logos/robado.png']))
            ->assertCreated()
            ->assertJsonPath('data.slug', 'norte')
            ->assertJsonPath('data.estado', 'Activa');

        $organizacion = Organizacion::findOrFail($respuesta->json('data.id_organizacion'));
        expect($organizacion->created_by)->toBe($this->superadmin->id)->and($organizacion->logo_path)->toBeNull();
    });

    test('crear con logo por multipart guarda el archivo con nombre generado y devuelve su URL', function () {
        $respuesta = $this->post('/api/organizaciones', cuerpoDeOrganizacion($this->tarifa, ['activa' => '1']) + ['logo' => UploadedFile::fake()->image('mi logo.png')], ['Accept' => 'application/json'])
            ->assertCreated();

        $ruta = Organizacion::findOrFail($respuesta->json('data.id_organizacion'))->logo_path;
        expect($ruta)->toStartWith('logos/')->not->toContain('mi logo')
            ->and($respuesta->json('data.logo_url'))->toEndWith('/storage/'.$ruta);
        Storage::disk('public')->assertExists($ruta);
    });

    test('crear aplica las mismas reglas que la web, con mensajes en español', function () {
        $this->postJson('/api/organizaciones', cuerpoDeOrganizacion($this->tarifa, ['slug' => 'central']))
            ->assertUnprocessable()->assertJsonPath('errors.slug.0', 'Ese slug ya lo usa otra organización.');
        $this->postJson('/api/organizaciones', cuerpoDeOrganizacion($this->tarifa, ['slug' => 'mal slug']))->assertJsonValidationErrors('slug');
        $this->postJson('/api/organizaciones', cuerpoDeOrganizacion($this->tarifa, ['id_modalidad' => 3]))->assertJsonValidationErrors('id_modalidad');
        $this->postJson('/api/organizaciones', [])->assertJsonValidationErrors(['nombre_organizacion', 'slug', 'id_plan'])->assertJsonMissingValidationErrors('id_modalidad');

        expect(Organizacion::count())->toBe(1);
    });

    test('un slug de una organización en la papelera no se libera', function () {
        $this->organizacion->delete();

        $this->postJson('/api/organizaciones', cuerpoDeOrganizacion($this->tarifa, ['slug' => 'central']))
            ->assertUnprocessable();
    });

    test('un logo inválido se rechaza con 422 y no deja archivo', function () {
        $this->post('/api/organizaciones', cuerpoDeOrganizacion($this->tarifa, ['activa' => '1']) + ['logo' => UploadedFile::fake()->create('logo.pdf', 10)], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('logo');

        expect(Storage::disk('public')->allFiles())->toBeEmpty()->and(Organizacion::count())->toBe(1);
    });

    test('actualizar cambia los datos, ignora el slug y el estado y registra al actor', function () {
        $this->putJson("/api/organizaciones/{$this->organizacion->id_organizacion}", [
            'nombre_organizacion' => 'Iglesia Renovada', 'id_plan' => $this->tarifa->id_plan, 'id_modalidad' => 2,
            'slug' => 'otro', 'activa' => false, 'updated_by' => 999,
        ])->assertOk()->assertJsonPath('data.nombre_organizacion', 'Iglesia Renovada')->assertJsonPath('data.slug', 'central')->assertJsonPath('data.activa', true);

        expect($this->organizacion->refresh()->updated_by)->toBe($this->superadmin->id);
    });

    test('actualizar con logo por POST con _method=PUT reemplaza el archivo anterior', function () {
        $vieja = UploadedFile::fake()->image('v.png')->store('logos', 'public');
        $this->organizacion->forceFill(['logo_path' => $vieja])->saveQuietly();

        $this->post("/api/organizaciones/{$this->organizacion->id_organizacion}", [
            '_method' => 'PUT', 'nombre_organizacion' => 'Iglesia Central', 'id_plan' => $this->tarifa->id_plan, 'id_modalidad' => 2,
            'logo' => UploadedFile::fake()->image('nuevo.png'),
        ], ['Accept' => 'application/json'])->assertOk();

        Storage::disk('public')->assertMissing($vieja);
        expect($this->organizacion->refresh()->logo_path)->not->toBe($vieja)->not->toBeNull();
    });

    test('actualizar con una pareja sin tarifa da 422 y no cambia nada', function () {
        $this->putJson("/api/organizaciones/{$this->organizacion->id_organizacion}", [
            'nombre_organizacion' => 'X', 'id_plan' => $this->tarifa->id_plan, 'id_modalidad' => 3,
        ])->assertUnprocessable()->assertJsonValidationErrors('id_modalidad');

        expect($this->organizacion->refresh()->nombre_organizacion)->toBe('Iglesia Central');
    });

    test('PATCH estado suspende y activa, y repetirlo es inocuo', function () {
        $url = "/api/organizaciones/{$this->organizacion->id_organizacion}/estado";

        $this->patchJson($url, ['activa' => false])->assertOk()->assertJsonPath('data.activa', false)->assertJsonPath('data.estado', 'Inactiva');
        $this->patchJson($url, ['activa' => false])->assertOk()->assertJsonPath('data.activa', false);
        $this->patchJson($url, ['activa' => true])->assertOk()->assertJsonPath('data.estado', 'Activa');
    });

    test('PATCH estado exige el valor y no toca otros datos', function () {
        $url = "/api/organizaciones/{$this->organizacion->id_organizacion}/estado";

        $this->patchJson($url, [])->assertUnprocessable()->assertJsonValidationErrors('activa');
        $this->patchJson($url, ['activa' => 'quizás'])->assertUnprocessable();
        $this->patchJson($url, ['activa' => false, 'nombre_organizacion' => 'Hackeada']);

        expect($this->organizacion->refresh()->nombre_organizacion)->toBe('Iglesia Central')->and($this->organizacion->activa)->toBeFalse();
    });

    test('borrar responde 204 y pasa a la papelera; restaurar la devuelve', function () {
        $base = "/api/organizaciones/{$this->organizacion->id_organizacion}";

        $this->deleteJson($base)->assertNoContent();

        expect(Organizacion::withTrashed()->find($this->organizacion->id_organizacion)->deleted_by)->toBe($this->superadmin->id);
        $this->getJson('/api/organizaciones')->assertJsonCount(0, 'data');
        $this->getJson('/api/organizaciones/papelera')->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'central');
        $this->deleteJson($base)->assertNotFound();

        $this->postJson("$base/restaurar")->assertOk()->assertJsonPath('data.deleted_at', null);
        $this->getJson('/api/organizaciones')->assertJsonCount(1, 'data');
    });

    test('restaurar una que no estaba borrada, o inexistente, da 404', function () {
        $this->postJson("/api/organizaciones/{$this->organizacion->id_organizacion}/restaurar")->assertNotFound();
        $this->postJson('/api/organizaciones/9999/restaurar')->assertNotFound();
    });

    test('restaurar con el plan en la papelera da 422 con el mensaje', function () {
        $this->organizacion->delete();
        $this->tarifa->delete();
        $this->tarifa->plan->delete();

        $this->postJson("/api/organizaciones/{$this->organizacion->id_organizacion}/restaurar")
            ->assertUnprocessable()
            ->assertJsonPath('message', fn (string $m) => str_contains($m, 'está en la papelera'));
    });

    test('la papelera busca y no mezcla las activas', function () {
        Organizacion::factory()->deTarifa($this->tarifa)->create(['nombre_organizacion' => 'Borrada Uno', 'slug' => 'uno'])->delete();

        $this->getJson('/api/organizaciones/papelera')->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'uno');
        $this->getJson('/api/organizaciones/papelera?q=zzz')->assertJsonCount(0, 'data');
    });

    test('la API de planes y de tarifas rechaza borrar lo que una organización usa, con 422 y el mensaje', function () {
        $plan = $this->tarifa->plan;

        $this->deleteJson("/api/planes/{$plan->id_plan}")->assertUnprocessable()->assertJsonPath('message', fn (string $m) => str_contains($m, 'lo usa 1 organización'));
        $this->deleteJson("/api/planes/{$plan->id_plan}/tarifas/{$this->tarifa->id_tarifa}")->assertUnprocessable()->assertJsonPath('message', fn (string $m) => str_contains($m, 'la usa 1 organización'));

        expect($plan->refresh()->trashed())->toBeFalse()->and($this->tarifa->refresh()->trashed())->toBeFalse();

        $libre = Plan::factory()->create();
        $this->deleteJson("/api/planes/{$libre->id_plan}")->assertNoContent();
    });

    test('ninguna ruta de organizaciones de la API queda fuera de auth:sanctum y throttle', function () {
        $rutas = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'api/organizaciones'));

        expect($rutas)->toHaveCount(8);
        foreach ($rutas as $ruta) {
            expect($ruta->gatherMiddleware())->toContain('auth:sanctum')->toContain('throttle:60,1');
        }
    });
});
