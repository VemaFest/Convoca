<?php

use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Borrado suave y papelera de tarifas, anidada en el plan. La denegación a un
 * usuario de organización se prueba en Base/AutorizacionPlataformaTest.
 */
beforeEach(function () {
    $this->superadmin = User::factory()->superadministrador()->create();
    $this->actingAs($this->superadmin);
    $this->plan = Plan::factory()->create(['nombre_plan' => 'Estándar']);

    foreach ([1, 2, 3, 4] as $modalidad) {
        PlanTarifa::factory()->modalidad($modalidad)->make();
    }
});

function tarifaDelPlan(Plan $plan, int $modalidad, ?string $precio = null): PlanTarifa
{
    return PlanTarifa::factory()->modalidad($modalidad)->create(['id_plan' => $plan->id_plan, 'precio' => $precio]);
}

test('un visitante no puede borrar ni restaurar', function () {
    $tarifa = tarifaDelPlan($this->plan, 2);
    auth()->logout();

    $this->get(route('planes.tarifas.eliminar', [$this->plan, $tarifa]))->assertRedirect(route('login'));
    $this->delete(route('planes.tarifas.destroy', [$this->plan, $tarifa]))->assertRedirect(route('login'));
    $this->post(route('planes.tarifas.restaurar', [$this->plan, $tarifa]))->assertRedirect(route('login'));
    expect($tarifa->refresh()->trashed())->toBeFalse();
});

test('la confirmación pregunta antes de borrar y no borra', function () {
    $tarifa = tarifaDelPlan($this->plan, 2);

    $this->get(route('planes.tarifas.eliminar', [$this->plan, $tarifa]))
        ->assertOk()
        ->assertSee('¿Eliminar la tarifa «Mensual»?')
        ->assertSee('Pasa a la papelera')
        ->assertSee(route('planes.tarifas.destroy', [$this->plan, $tarifa]))
        ->assertSee('name="_method" value="DELETE"', false);

    expect($tarifa->refresh()->trashed())->toBeFalse();
});

test('borrar manda la tarifa a la papelera y registra quién lo hizo', function () {
    $tarifa = tarifaDelPlan($this->plan, 2, '40');
    $otro = User::factory()->superadministrador()->create();

    $this->actingAs($otro)->delete(route('planes.tarifas.destroy', [$this->plan, $tarifa]))
        ->assertRedirect(route('planes.tarifas.index', $this->plan))
        ->assertSessionHas('ok');

    $tarifa = PlanTarifa::withTrashed()->findOrFail($tarifa->id_tarifa);
    expect($tarifa->trashed())->toBeTrue()->and($tarifa->deleted_by)->toBe($otro->id);
    $this->assertDatabaseHas('plan_tarifas', ['id_tarifa' => $tarifa->id_tarifa]);
});

test('el cliente no puede atribuir el borrado a otro usuario', function () {
    $tarifa = tarifaDelPlan($this->plan, 2);

    $this->delete(route('planes.tarifas.destroy', [$this->plan, $tarifa]), ['deleted_by' => 999]);

    expect(PlanTarifa::withTrashed()->find($tarifa->id_tarifa)->deleted_by)->toBe($this->superadmin->id);
});

test('una tarifa borrada sale del listado, y borrar una no toca a las demás ni al plan', function () {
    $a = tarifaDelPlan($this->plan, 2);
    $b = tarifaDelPlan($this->plan, 3);

    $this->delete(route('planes.tarifas.destroy', [$this->plan, $a]));

    // El aviso de borrado menciona «Mensual»: se mira solo la región de la tabla.
    $html = $this->get(route('planes.tarifas.index', $this->plan))->getContent();
    $region = substr($html, strpos($html, 'data-list-region'));
    expect($region)->toContain('Anual')->not->toContain('Mensual');
    expect($b->refresh()->trashed())->toBeFalse()->and($this->plan->refresh()->trashed())->toBeFalse();
});

test('una tarifa de otro plan no se borra por este plan', function () {
    $ajena = tarifaDelPlan(Plan::factory()->create(), 2);

    $this->get(route('planes.tarifas.eliminar', [$this->plan, $ajena]))->assertNotFound();
    $this->delete(route('planes.tarifas.destroy', [$this->plan, $ajena]))->assertNotFound();
    $this->post(route('planes.tarifas.restaurar', [$this->plan, $ajena]))->assertNotFound();

    expect($ajena->refresh()->trashed())->toBeFalse();
});

test('una tarifa ya borrada no se puede borrar de nuevo ni confirmar', function () {
    $tarifa = tarifaDelPlan($this->plan, 2);
    $tarifa->delete();

    $this->get(route('planes.tarifas.eliminar', [$this->plan, $tarifa->id_tarifa]))->assertNotFound();
    $this->delete(route('planes.tarifas.destroy', [$this->plan, $tarifa->id_tarifa]))->assertNotFound();
});

test('la papelera lista solo las tarifas borradas del plan, anidada bajo él', function () {
    tarifaDelPlan($this->plan, 2, '10');
    tarifaDelPlan($this->plan, 3, null)->delete();
    tarifaDelPlan(Plan::factory()->create(), 4)->delete();

    $html = $this->get(route('planes.tarifas.papelera', $this->plan))
        ->assertOk()
        ->assertSee('Papelera de tarifas')
        ->assertSee('Anual')
        ->assertDontSee('Mensual')
        ->assertDontSee('Por evento')
        ->assertSee('Mostrando 1–1 de 1')
        ->assertSee('Restaurar')
        ->assertSee('Por definir')
        ->getContent();

    expect(substr_count($html, '<h1'))->toBe(1);
});

test('la papelera vacía lo dice, y un plan borrado o inexistente da 404', function () {
    $this->get(route('planes.tarifas.papelera', $this->plan))->assertSee('La papelera está vacía');
    $this->get('/planes/9999/tarifas/papelera')->assertNotFound();

    $this->plan->delete();
    $this->get(route('planes.tarifas.papelera', $this->plan->id_plan))->assertNotFound();
});

test('la papelera busca, filtra y pagina como el listado', function () {
    tarifaDelPlan($this->plan, 2, null)->delete();
    tarifaDelPlan($this->plan, 3, '10')->delete();

    $this->get(route('planes.tarifas.papelera', [$this->plan, 'q' => 'anu']))->assertSee('Anual')->assertDontSee('Mensual');
    $this->get(route('planes.tarifas.papelera', [$this->plan, 'con_precio' => '0']))->assertSee('Mensual')->assertDontSee('Anual');
    $this->get(route('planes.tarifas.papelera', [$this->plan, 'con_precio' => '1']))->assertSee('Anual')->assertDontSee('Mensual');
    $this->get(route('planes.tarifas.papelera', [$this->plan, 'q' => 'zzz']))->assertSee('Ninguna tarifa de la papelera coincide');
    $this->get(route('planes.tarifas.papelera', [$this->plan, 'per_page' => 10]))->assertSee('Mostrando 1–2 de 2');
});

test('la papelera cumple el contrato de listado con su propia región y ordena por id', function () {
    tarifaDelPlan($this->plan, 2)->delete();
    DB::enableQueryLog();

    $html = $this->get(route('planes.tarifas.papelera', [$this->plan, 'q' => 'a']))->getContent();

    expect($html)->toContain('data-region="lista-tarifas-papelera"')->toContain('id="lista-tarifas-papelera"')
        ->and(substr_count($html, 'data-list-status'))->toBe(1);

    $sql = collect(DB::getQueryLog())->pluck('query')->first(fn (string $s) => str_contains($s, 'from `plan_tarifas`') && str_contains($s, 'limit'));
    expect($sql)->toContain('order by `id_tarifa` asc')->toContain('`deleted_at` is not null');

    $parcial = $this->get(route('planes.tarifas.papelera', $this->plan), ['X-Requested-With' => 'XMLHttpRequest'])->getContent();
    expect($parcial)->not->toContain('<html')->not->toContain('data-list-form')->toContain('<table');

    $this->get(route('planes.tarifas.papelera', [$this->plan, 'per_page' => 1000]), ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
});

test('restaurar devuelve la tarifa al listado, con su precio, y limpia deleted_by', function () {
    $tarifa = tarifaDelPlan($this->plan, 2, '40');
    $tarifa->delete();

    $this->post(route('planes.tarifas.restaurar', [$this->plan, $tarifa->id_tarifa]))
        ->assertRedirect(route('planes.tarifas.index', $this->plan))
        ->assertSessionHas('ok');

    $tarifa = PlanTarifa::findOrFail($tarifa->id_tarifa);
    expect($tarifa->trashed())->toBeFalse()->and($tarifa->deleted_by)->toBeNull()->and($tarifa->precio)->toBe('40.00');
    $this->get(route('planes.tarifas.index', $this->plan))->assertSee('L 40.00');
});

test('restaurar una tarifa activa no hace nada y avisa', function () {
    $tarifa = tarifaDelPlan($this->plan, 2);

    $this->post(route('planes.tarifas.restaurar', [$this->plan, $tarifa]))
        ->assertRedirect(route('planes.tarifas.index', $this->plan))
        ->assertSessionHas('aviso');
});

test('borrar y restaurar es un camino de ida y vuelta: la pareja no queda quemada', function () {
    $tarifa = tarifaDelPlan($this->plan, 2);
    $this->delete(route('planes.tarifas.destroy', [$this->plan, $tarifa]));

    // Borrada: la pareja sigue ocupada y no se ofrece en el alta, pero la papelera la tiene.
    $this->get(route('planes.tarifas.create', $this->plan))->assertDontSee('>Mensual<', false);
    $this->get(route('planes.tarifas.papelera', $this->plan))->assertSee('Mensual');

    $this->post(route('planes.tarifas.restaurar', [$this->plan, $tarifa->id_tarifa]));

    $this->get(route('planes.tarifas.index', $this->plan))->assertSee('Mensual');
    expect(PlanTarifa::where('id_plan', $this->plan->id_plan)->where('id_modalidad', 2)->count())->toBe(1);
});

test('el listado ofrece Eliminar y la Papelera, y la papelera ofrece volver', function () {
    $tarifa = tarifaDelPlan($this->plan, 2);

    $this->get(route('planes.tarifas.index', $this->plan))
        ->assertSee(route('planes.tarifas.papelera', $this->plan))
        ->assertSee(route('planes.tarifas.eliminar', [$this->plan, $tarifa]));
    $this->get(route('planes.tarifas.papelera', $this->plan))->assertSee(route('planes.tarifas.index', $this->plan));
});
