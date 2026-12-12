<?php

use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

/**
 * API de tarifas, anidada en el plan. Con Sanctum::actingAs se prueba la
 * autorización y el formato; la cadena real del token se prueba aparte.
 * La denegación a un usuario de organización se prueba en Base/AutorizacionPlataformaTest.
 */

/**
 * Crea el catálogo y una tarifa sin dejar a nadie autenticado: la auditoría
 * exige un actor, pero una sesión abierta ocultaría un 401 (el guardia de
 * Sanctum mira primero la sesión web).
 *
 * @return array{0: Plan, 1: PlanTarifa}
 */
function planConTarifaSinSesion(): array
{
    Auth::setUser(User::factory()->superadministrador()->create());
    $plan = Plan::factory()->create(['nombre_plan' => 'Estándar']);
    $tarifa = PlanTarifa::factory()->modalidad(2)->create(['id_plan' => $plan->id_plan, 'precio' => '49.90']);
    Auth::forgetGuards();

    return [$plan, $tarifa];
}

describe('con el token real', function () {
    test('el token de POST /api/login abre GET /api/planes/{plan}/tarifas', function () {
        User::factory()->superadministrador()->create(['username' => 'ana', 'password' => Hash::make('secreto-123')]);
        [$plan] = planConTarifaSinSesion();

        $token = $this->postJson('/api/login', ['username' => 'ana', 'password' => 'secreto-123'])->assertOk()->json('token');

        $this->withToken($token)->getJson("/api/planes/{$plan->id_plan}/tarifas")
            ->assertOk()
            ->assertJsonPath('data.0.modalidad', 'Mensual')
            ->assertJsonPath('data.0.precio', '49.90');
    });

    test('sin token todo devuelve 401 y no escribe nada', function () {
        [$plan, $tarifa] = planConTarifaSinSesion();
        $base = "/api/planes/{$plan->id_plan}/tarifas";

        $this->getJson($base)->assertUnauthorized();
        $this->getJson("$base/papelera")->assertUnauthorized();
        $this->getJson("$base/{$tarifa->id_tarifa}")->assertUnauthorized();
        $this->postJson($base, ['id_modalidad' => 3, 'precio' => 1])->assertUnauthorized();
        $this->putJson("$base/{$tarifa->id_tarifa}", ['precio' => 1])->assertUnauthorized();
        $this->deleteJson("$base/{$tarifa->id_tarifa}")->assertUnauthorized();
        $this->postJson("$base/{$tarifa->id_tarifa}/restaurar")->assertUnauthorized();

        expect(PlanTarifa::withTrashed()->count())->toBe(1)
            ->and($tarifa->refresh()->precio)->toBe('49.90')
            ->and($tarifa->trashed())->toBeFalse();
    });
});

describe('autenticado', function () {
    beforeEach(function () {
        Sanctum::actingAs($this->superadmin = User::factory()->superadministrador()->create());
        $this->plan = Plan::factory()->create(['nombre_plan' => 'Estándar']);

        foreach ([1, 2, 3, 4] as $modalidad) {
            PlanTarifa::factory()->modalidad($modalidad)->make();
        }
    });

    function tarifaApi(Plan $plan, int $modalidad, ?string $precio = null): PlanTarifa
    {
        return PlanTarifa::factory()->modalidad($modalidad)->create(['id_plan' => $plan->id_plan, 'precio' => $precio]);
    }

    test('el listado trae solo las tarifas del plan, con los campos previstos y el precio como texto', function () {
        tarifaApi($this->plan, 1, '0');
        tarifaApi($this->plan, 2, null);
        tarifaApi(Plan::factory()->create(), 3, '99');

        $respuesta = $this->getJson("/api/planes/{$this->plan->id_plan}/tarifas")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonStructure(['data' => [['id_tarifa', 'id_plan', 'id_modalidad', 'modalidad', 'precio', 'created_at', 'updated_at', 'deleted_at']], 'links', 'meta'])
            ->assertJsonMissingPath('data.0.created_by');

        // «0.00» (texto) es gratis; null es por definir: no se confunden.
        expect($respuesta->json('data.0.precio'))->toBe('0.00')
            ->and($respuesta->json('data.1.precio'))->toBeNull();
    });

    test('busca, filtra por precio y pagina', function () {
        tarifaApi($this->plan, 2, null);
        tarifaApi($this->plan, 3, '10');
        $base = "/api/planes/{$this->plan->id_plan}/tarifas";

        $this->getJson("$base?q=anu")->assertJsonCount(1, 'data')->assertJsonPath('data.0.modalidad', 'Anual');
        $this->getJson("$base?con_precio=0")->assertJsonCount(1, 'data')->assertJsonPath('data.0.modalidad', 'Mensual');
        $this->getJson("$base?per_page=10")->assertJsonPath('meta.per_page', 10);
        $this->getJson("$base?per_page=1000")->assertUnprocessable()->assertJsonValidationErrors('per_page');
    });

    test('mostrar una tarifa, y 404 si es de otro plan o está borrada', function () {
        $tarifa = tarifaApi($this->plan, 2, '49.9');
        $ajena = tarifaApi(Plan::factory()->create(), 3, '5');
        $base = "/api/planes/{$this->plan->id_plan}/tarifas";

        $this->getJson("$base/{$tarifa->id_tarifa}")->assertOk()->assertJsonPath('data.precio', '49.90');
        $this->getJson("$base/{$ajena->id_tarifa}")->assertNotFound();

        $tarifa->delete();
        $this->getJson("$base/{$tarifa->id_tarifa}")->assertNotFound();
    });

    test('un plan borrado o inexistente da 404 y no hay listado global', function () {
        tarifaApi($this->plan, 2);
        $this->plan->delete();

        $this->getJson("/api/planes/{$this->plan->id_plan}/tarifas")->assertNotFound();
        $this->getJson('/api/planes/9999/tarifas')->assertNotFound();
        $this->getJson('/api/tarifas')->assertNotFound();
    });

    test('crear devuelve 201 con la tarifa y toma el plan de la ruta', function () {
        $otro = Plan::factory()->create();

        $respuesta = $this->postJson("/api/planes/{$this->plan->id_plan}/tarifas", [
            'id_modalidad' => 3, 'precio' => '120', 'id_plan' => $otro->id_plan, 'created_by' => 999,
        ])->assertCreated()->assertJsonPath('data.modalidad', 'Anual')->assertJsonPath('data.precio', '120.00');

        $tarifa = PlanTarifa::findOrFail($respuesta->json('data.id_tarifa'));
        expect($tarifa->id_plan)->toBe($this->plan->id_plan)->and($tarifa->created_by)->toBe($this->superadmin->id);
    });

    test('crear sin precio la deja por definir', function () {
        $this->postJson("/api/planes/{$this->plan->id_plan}/tarifas", ['id_modalidad' => 2])
            ->assertCreated()->assertJsonPath('data.precio', null);
    });

    test('crear aplica las mismas reglas que la web, con mensajes en español', function () {
        tarifaApi($this->plan, 2);
        $base = "/api/planes/{$this->plan->id_plan}/tarifas";

        $this->postJson($base, ['id_modalidad' => 2])
            ->assertUnprocessable()->assertJsonPath('errors.id_modalidad.0', 'Este plan ya tiene una tarifa en esa modalidad.');
        $this->postJson($base, ['id_modalidad' => 3, 'precio' => '-1'])->assertJsonValidationErrors('precio');
        $this->postJson($base, ['id_modalidad' => 999])->assertJsonValidationErrors('id_modalidad');
        $this->postJson($base, [])->assertJsonValidationErrors('id_modalidad');

        expect(PlanTarifa::count())->toBe(1);
    });

    test('una pareja en la papelera se rechaza con el mensaje que manda a restaurar', function () {
        tarifaApi($this->plan, 2)->delete();

        $this->postJson("/api/planes/{$this->plan->id_plan}/tarifas", ['id_modalidad' => 2])
            ->assertUnprocessable()
            ->assertJsonPath('errors.id_modalidad.0', 'Este plan ya tuvo una tarifa en esa modalidad y está en la papelera; restauralo en vez de crear otra.');
    });

    test('actualizar cambia solo el precio y registra al actor', function () {
        $tarifa = tarifaApi($this->plan, 3, null);

        $this->putJson("/api/planes/{$this->plan->id_plan}/tarifas/{$tarifa->id_tarifa}", ['precio' => '75', 'id_modalidad' => 1])
            ->assertOk()->assertJsonPath('data.precio', '75.00')->assertJsonPath('data.id_modalidad', 3);

        expect($tarifa->refresh()->updated_by)->toBe($this->superadmin->id);
    });

    test('actualizar con precio negativo da 422 y no cambia nada', function () {
        $tarifa = tarifaApi($this->plan, 3, '50');

        $this->putJson("/api/planes/{$this->plan->id_plan}/tarifas/{$tarifa->id_tarifa}", ['precio' => '-5'])->assertUnprocessable();

        expect($tarifa->refresh()->precio)->toBe('50.00');
    });

    test('borrar responde 204 y pasa a la papelera; restaurar la devuelve', function () {
        $tarifa = tarifaApi($this->plan, 2, '40');
        $base = "/api/planes/{$this->plan->id_plan}/tarifas";

        $this->deleteJson("$base/{$tarifa->id_tarifa}")->assertNoContent();

        expect(PlanTarifa::withTrashed()->find($tarifa->id_tarifa)->deleted_by)->toBe($this->superadmin->id);
        $this->getJson($base)->assertJsonCount(0, 'data');
        $this->getJson("$base/papelera")->assertJsonCount(1, 'data')->assertJsonPath('data.0.modalidad', 'Mensual');
        $this->deleteJson("$base/{$tarifa->id_tarifa}")->assertNotFound();

        $this->postJson("$base/{$tarifa->id_tarifa}/restaurar")->assertOk()->assertJsonPath('data.deleted_at', null)->assertJsonPath('data.precio', '40.00');
        $this->getJson($base)->assertJsonCount(1, 'data');
    });

    test('restaurar una tarifa que no estaba borrada, o ajena, da 404', function () {
        $tarifa = tarifaApi($this->plan, 2);
        $ajena = tarifaApi(Plan::factory()->create(), 3);
        $ajena->delete();
        $base = "/api/planes/{$this->plan->id_plan}/tarifas";

        $this->postJson("$base/{$tarifa->id_tarifa}/restaurar")->assertNotFound();
        $this->postJson("$base/{$ajena->id_tarifa}/restaurar")->assertNotFound();
        expect(PlanTarifa::withTrashed()->find($ajena->id_tarifa)->trashed())->toBeTrue();
    });

    test('la papelera busca y no mezcla otros planes', function () {
        tarifaApi($this->plan, 2)->delete();
        tarifaApi($this->plan, 3)->delete();
        tarifaApi(Plan::factory()->create(), 4)->delete();
        $base = "/api/planes/{$this->plan->id_plan}/tarifas/papelera";

        $this->getJson($base)->assertJsonCount(2, 'data');
        $this->getJson("$base?q=anu")->assertJsonCount(1, 'data')->assertJsonPath('data.0.modalidad', 'Anual');
    });

    test('ninguna ruta de tarifas de la API queda fuera de auth:sanctum y throttle', function () {
        $rutas = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($r) => str_contains($r->uri(), 'tarifas') && str_starts_with($r->uri(), 'api/'));

        expect($rutas)->toHaveCount(7);
        foreach ($rutas as $ruta) {
            expect($ruta->gatherMiddleware())->toContain('auth:sanctum')->toContain('throttle:60,1');
        }
    });
});
