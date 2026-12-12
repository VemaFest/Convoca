<?php

use App\Models\Organizacion;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\TipoEvento;
use App\Models\User;
use App\Policies\TipoEventoPolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\Facades\Gate;
use Laravel\Sanctum\Sanctum;

/**
 * El conjunto de métodos que lleva toda policy (CLAUDE.md §3.8). Es una prueba estructural: una policy
 * nueva que se olvide de `viewTrash` o de `view` falla acá y no cuando alguien autorice la papelera con
 * `viewAny` por comodidad.
 */
beforeEach(function () {
    $this->actingAs(User::factory()->superadministrador()->create());
});

const METODOS_DE_TODA_POLICY = ['viewAny', 'view', 'create', 'update', 'delete', 'viewTrash', 'restore'];

/**
 * @return array<string, class-string>
 */
function policiesDelProyecto(): array
{
    $policies = [];

    foreach (glob(dirname(__DIR__, 3).'/app/Policies/*Policy.php') as $archivo) {
        $clase = 'App\\Policies\\'.basename($archivo, '.php');
        $policies[class_basename($clase)] = $clase;
    }

    return $policies;
}

test('hay policies que revisar', function () {
    expect(policiesDelProyecto())->toHaveKeys(['OrganizacionPolicy', 'PlanPolicy', 'PlanTarifaPolicy', 'TipoEventoPolicy', 'UserPolicy']);
});

test('toda policy declara los siete métodos del conjunto, en la propia clase', function (string $clase) {
    $reflexion = new ReflectionClass($clase);

    foreach (METODOS_DE_TODA_POLICY as $metodo) {
        expect($reflexion->hasMethod($metodo) && $reflexion->getMethod($metodo)->getDeclaringClass()->getName() === $clase)
            ->toBeTrue("$clase no declara $metodo()");
    }
})->with(fn () => policiesDelProyecto());

test('los métodos de papelera son los mismos en todas: viewTrash recibe solo al usuario, restore al usuario y al modelo', function (string $clase) {
    $viewTrash = (new ReflectionClass($clase))->getMethod('viewTrash');
    $restore = (new ReflectionClass($clase))->getMethod('restore');

    expect($viewTrash->getNumberOfParameters())->toBe(1)->and($restore->getNumberOfParameters())->toBe(2);
})->with(fn () => policiesDelProyecto());

test('las policies de la plataforma y la de usuarios dicen no a la papelera de quien no es Superadministrador', function () {
    $organizacion = Organizacion::factory()->create();
    $comun = User::factory()->deOrganizacion($organizacion)->create();

    foreach ([Organizacion::class, Plan::class, PlanTarifa::class, User::class] as $modelo) {
        expect(Gate::forUser($comun)->allows('viewTrash', $modelo))->toBeFalse("$modelo permite la papelera a un usuario común");
    }
});

test('«users» no tiene papelera ni eliminación: sus tres métodos devuelven falso, sin pasar por Gate::before', function () {
    $policy = new UserPolicy;
    $organizacion = Organizacion::factory()->create();
    $admin = User::factory()->deOrganizacion($organizacion)->create();

    expect($policy->delete($admin, $admin))->toBeFalse()
        ->and($policy->viewTrash($admin))->toBeFalse()
        ->and($policy->restore($admin, $admin))->toBeFalse();
});

test('TipoEvento: view lo ven quienes gestionan tipos y nadie más, igual que viewAny', function () {
    $organizacion = Organizacion::factory()->create();
    $usuario = User::factory()->deOrganizacion($organizacion)->create();
    $tipo = TipoEvento::factory()->deOrganizacion($organizacion)->make();

    expect((new TipoEventoPolicy)->view($usuario, $tipo))->toBe((new TipoEventoPolicy)->viewAny($usuario));
});

/**
 * Policy de prueba: deja listar y todo lo demás, pero niega el detalle y la papelera. Si un controlador
 * autoriza la papelera con `viewAny` (o el detalle con otro método), con esta policy deja pasar: eso es
 * lo que la prueba detecta. Hoy `viewTrash` y `view` hacen lo mismo que `viewAny` en todas las entidades,
 * así que sin esta policy el método equivocado sería indistinguible.
 */
class PoliticaQueSoloDejaListar
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, mixed $modelo): bool
    {
        return false;
    }

    public function viewTrash(User $user): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, mixed $modelo): bool
    {
        return true;
    }

    public function delete(User $user, mixed $modelo): bool
    {
        return true;
    }

    public function restore(User $user, mixed $modelo): bool
    {
        return true;
    }
}

test('cada papelera pide viewTrash y no viewAny: con una policy que niega solo viewTrash responde 403', function (string $modelo, string $rutaWeb, string $rutaApi) {
    $organizacion = Organizacion::factory()->create();
    $usuario = User::factory()->deOrganizacion($organizacion)->create();
    $plan = Plan::factory()->create();
    Gate::policy($modelo, PoliticaQueSoloDejaListar::class);

    $this->actingAs($usuario);
    $this->get(route($rutaWeb, ['plan' => $plan]))->assertForbidden();

    Sanctum::actingAs($usuario);
    $this->getJson(route($rutaApi, ['plan' => $plan]))->assertForbidden();
})->with([
    'planes' => [Plan::class, 'planes.papelera', 'api.planes.papelera'],
    'tarifas' => [PlanTarifa::class, 'planes.tarifas.papelera', 'api.planes.tarifas.papelera'],
    'organizaciones' => [Organizacion::class, 'organizaciones.papelera', 'api.organizaciones.papelera'],
]);

test('el detalle de la API de tipos de evento pide view y no viewAny', function () {
    $organizacion = Organizacion::factory()->create();
    $usuario = User::factory()->deOrganizacion($organizacion)->create();
    $tipo = TipoEvento::factory()->deOrganizacion($organizacion)->create();
    Gate::policy(TipoEvento::class, PoliticaQueSoloDejaListar::class);

    Sanctum::actingAs($usuario);

    $this->getJson('/api/tipos-evento')->assertOk();
    $this->getJson('/api/tipos-evento/'.$tipo->getKey())->assertForbidden();
});
