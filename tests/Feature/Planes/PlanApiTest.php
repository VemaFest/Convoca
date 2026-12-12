<?php

use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

/**
 * API de planes. Con Sanctum::actingAs se prueba la autorización y el formato;
 * la cadena real del token se prueba aparte, de extremo a extremo.
 * La denegación a un usuario de organización se prueba en Base/AutorizacionPlataformaTest.
 */
function datosApi(array $cambios = []): array
{
    return array_merge([
        'nombre_plan' => 'Nuevo',
        'max_eventos' => 5,
        'max_participantes' => 200,
        'incluye_gafetes' => true,
        'incluye_informes' => false,
    ], $cambios);
}

/**
 * Crea un plan sin dejar a nadie autenticado: la auditoría exige un actor para
 * escribir, pero una sesión abierta delataría un 401 que no ocurre (el guardia
 * de Sanctum mira primero la sesión web).
 */
function planSinSesion(array $atributos = []): Plan
{
    Auth::setUser(User::factory()->superadministrador()->create());
    $plan = Plan::factory()->create($atributos);
    Auth::forgetGuards();

    return $plan;
}

describe('con el token real', function () {
    test('el token de POST /api/login abre GET /api/planes', function () {
        // Sanctum::actingAs saltea el guardia: esta es la prueba de que la cadena real funciona.
        User::factory()->superadministrador()->create(['username' => 'ana', 'password' => Hash::make('secreto-123')]);
        planSinSesion(['nombre_plan' => 'Estándar']);

        $token = $this->postJson('/api/login', ['username' => 'ana', 'password' => 'secreto-123'])
            ->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/planes')
            ->assertOk()
            ->assertJsonPath('data.0.nombre_plan', 'Estándar');
    });

    test('sin token todo devuelve 401 y no escribe nada', function () {
        $plan = planSinSesion(['nombre_plan' => 'Intacto']);

        $this->getJson('/api/planes')->assertUnauthorized();
        $this->getJson("/api/planes/{$plan->id_plan}")->assertUnauthorized();
        $this->getJson('/api/planes/papelera')->assertUnauthorized();
        $this->postJson('/api/planes', datosApi())->assertUnauthorized();
        $this->putJson("/api/planes/{$plan->id_plan}", datosApi(['nombre_plan' => 'Hackeado']))->assertUnauthorized();
        $this->deleteJson("/api/planes/{$plan->id_plan}")->assertUnauthorized();
        $this->postJson("/api/planes/{$plan->id_plan}/restaurar")->assertUnauthorized();

        expect(Plan::withTrashed()->count())->toBe(1)
            ->and($plan->refresh()->nombre_plan)->toBe('Intacto')
            ->and($plan->trashed())->toBeFalse();
    });

    test('un token inválido o revocado da 401', function () {
        $this->withToken('999|inventado')->getJson('/api/planes')->assertUnauthorized();

        $usuario = User::factory()->superadministrador()->create();
        $token = $usuario->createToken('api')->plainTextToken;
        $usuario->tokens()->delete();

        $this->withToken($token)->getJson('/api/planes')->assertUnauthorized();
    });
});

describe('autenticado', function () {
    beforeEach(function () {
        Sanctum::actingAs($this->superadmin = User::factory()->superadministrador()->create());
    });

    test('el listado pagina y trae solo los campos previstos', function () {
        Plan::factory()->count(3)->create();

        $this->getJson('/api/planes?per_page=10')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonStructure(['data' => [['id_plan', 'nombre_plan', 'max_eventos', 'max_participantes', 'incluye_gafetes', 'incluye_informes', 'created_at', 'updated_at', 'deleted_at']], 'links', 'meta'])
            ->assertJsonMissingPath('data.0.created_by')
            ->assertJsonMissingPath('data.0.updated_by')
            ->assertJsonMissingPath('data.0.deleted_by');
    });

    test('el listado busca, filtra y conserva el orden', function () {
        Plan::factory()->create(['nombre_plan' => 'Alfa', 'incluye_gafetes' => true]);
        Plan::factory()->create(['nombre_plan' => 'Beta 0', 'incluye_gafetes' => false]);

        $this->getJson('/api/planes?q=0')->assertJsonCount(1, 'data')->assertJsonPath('data.0.nombre_plan', 'Beta 0');
        $this->getJson('/api/planes?incluye_gafetes=1')->assertJsonCount(1, 'data')->assertJsonPath('data.0.nombre_plan', 'Alfa');
        $this->getJson('/api/planes')->assertJsonPath('data.0.nombre_plan', 'Alfa')->assertJsonPath('data.1.nombre_plan', 'Beta 0');
    });

    test('los parámetros inválidos del listado dan 422 en JSON', function () {
        $this->getJson('/api/planes?per_page=1000')->assertUnprocessable()->assertJsonValidationErrors('per_page');
    });

    test('mostrar un plan, y 404 si no existe o está borrado', function () {
        $plan = Plan::factory()->create(['nombre_plan' => 'Estándar']);

        $this->getJson("/api/planes/{$plan->id_plan}")->assertOk()->assertJsonPath('data.nombre_plan', 'Estándar');
        $this->getJson('/api/planes/9999')->assertNotFound();

        $plan->delete();
        $this->getJson("/api/planes/{$plan->id_plan}")->assertNotFound();
    });

    test('crear devuelve 201 con el plan y registra al actor', function () {
        $respuesta = $this->postJson('/api/planes', datosApi())
            ->assertCreated()
            ->assertJsonPath('data.nombre_plan', 'Nuevo')
            ->assertJsonPath('data.incluye_gafetes', true);

        expect(Plan::findOrFail($respuesta->json('data.id_plan'))->created_by)->toBe($this->superadmin->id);
    });

    test('crear aplica las mismas reglas que la web, con mensajes en español', function () {
        Plan::factory()->create(['nombre_plan' => 'Gratuito']);

        $this->postJson('/api/planes', datosApi(['nombre_plan' => 'Gratuito']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.nombre_plan.0', 'Ya existe un plan con ese nombre.');
        $this->postJson('/api/planes', datosApi(['max_eventos' => 0]))->assertJsonValidationErrors('max_eventos');
        $this->postJson('/api/planes', [])->assertJsonValidationErrors('nombre_plan');

        expect(Plan::count())->toBe(1);
    });

    test('la API no acepta la atribución del cliente', function () {
        $id = $this->postJson('/api/planes', datosApi(['created_by' => 999, 'id_plan' => 77]))->assertCreated()->json('data.id_plan');

        expect($id)->not->toBe(77)->and(Plan::find($id)->created_by)->toBe($this->superadmin->id);
    });

    test('actualizar con PUT desmarca las casillas ausentes', function () {
        $plan = Plan::factory()->create(['nombre_plan' => 'Estándar', 'incluye_gafetes' => true, 'incluye_informes' => true]);

        $this->putJson("/api/planes/{$plan->id_plan}", ['nombre_plan' => 'Estándar'])
            ->assertOk()
            ->assertJsonPath('data.incluye_gafetes', false)
            ->assertJsonPath('data.incluye_informes', false);

        expect($plan->refresh()->updated_by)->toBe($this->superadmin->id);
    });

    test('actualizar valida y no pisa el plan', function () {
        Plan::factory()->create(['nombre_plan' => 'Gratuito']);
        $plan = Plan::factory()->create(['nombre_plan' => 'Estándar']);

        $this->putJson("/api/planes/{$plan->id_plan}", ['nombre_plan' => 'Gratuito'])->assertUnprocessable();

        expect($plan->refresh()->nombre_plan)->toBe('Estándar');
    });

    test('borrar responde 204, es suave y el plan pasa a la papelera', function () {
        $plan = Plan::factory()->create(['nombre_plan' => 'Estándar']);

        $this->deleteJson("/api/planes/{$plan->id_plan}")->assertNoContent();

        expect(Plan::withTrashed()->find($plan->id_plan)->deleted_by)->toBe($this->superadmin->id);
        $this->getJson('/api/planes/papelera')->assertJsonCount(1, 'data')->assertJsonPath('data.0.nombre_plan', 'Estándar');
        $this->getJson('/api/planes')->assertJsonCount(0, 'data');
        $this->deleteJson("/api/planes/{$plan->id_plan}")->assertNotFound();
    });

    test('la papelera busca y filtra como el listado', function () {
        Plan::factory()->create(['nombre_plan' => 'Alfa'])->delete();
        Plan::factory()->create(['nombre_plan' => 'Beta'])->delete();
        Plan::factory()->create(['nombre_plan' => 'Activo']);

        $this->getJson('/api/planes/papelera?q=alf')->assertJsonCount(1, 'data')->assertJsonPath('data.0.nombre_plan', 'Alfa');
        $this->getJson('/api/planes/papelera')->assertJsonCount(2, 'data');
    });

    test('restaurar devuelve el plan, y 404 si no estaba borrado', function () {
        $plan = Plan::factory()->create();
        $plan->delete();

        $this->postJson("/api/planes/{$plan->id_plan}/restaurar")->assertOk()->assertJsonPath('data.deleted_at', null);
        expect(Plan::find($plan->id_plan))->not->toBeNull();

        $this->postJson("/api/planes/{$plan->id_plan}/restaurar")->assertNotFound();
    });

    test('la API limita a 60 solicitudes por minuto', function () {
        foreach (range(1, 60) as $n) {
            $this->getJson('/api/planes')->assertOk();
        }

        $this->getJson('/api/planes')->assertStatus(429);
    });

    test('ninguna ruta de planes de la API queda fuera de auth:sanctum', function () {
        $rutas = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'api/planes'));

        expect($rutas)->not->toBeEmpty();
        foreach ($rutas as $ruta) {
            expect($ruta->gatherMiddleware())->toContain('auth:sanctum')->toContain('throttle:60,1');
        }
    });
});
