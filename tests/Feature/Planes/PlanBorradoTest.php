<?php

use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Borrado suave y papelera de planes. La denegación a un usuario de organización se prueba en
 * Base/AutorizacionPlataformaTest.
 */
beforeEach(function () {
    $this->superadmin = User::factory()->superadministrador()->create();
    $this->actingAs($this->superadmin);
});

test('la pantalla de confirmación pregunta antes de borrar y no borra', function () {
    $plan = Plan::factory()->create(['nombre_plan' => 'Estándar']);

    $this->get(route('planes.eliminar', $plan))
        ->assertOk()
        ->assertSee('¿Eliminar «Estándar»?')
        ->assertSee('Pasa a la papelera')
        ->assertSee(route('planes.destroy', $plan))
        ->assertSee('name="_method" value="DELETE"', false);

    expect($plan->refresh()->trashed())->toBeFalse();
});

test('un visitante no puede borrar ni restaurar', function () {
    $plan = Plan::factory()->create();
    auth()->logout();

    $this->get(route('planes.eliminar', $plan))->assertRedirect(route('login'));
    $this->delete(route('planes.destroy', $plan))->assertRedirect(route('login'));
    $this->post(route('planes.restaurar', $plan))->assertRedirect(route('login'));
    expect($plan->refresh()->trashed())->toBeFalse();
});

test('borrar manda el plan a la papelera y registra quién lo hizo', function () {
    $plan = Plan::factory()->create(['nombre_plan' => 'Estándar']);
    $otro = User::factory()->superadministrador()->create();

    $this->actingAs($otro)->delete(route('planes.destroy', $plan))
        ->assertRedirect(route('planes.index'))
        ->assertSessionHas('ok');

    $plan = Plan::withTrashed()->findOrFail($plan->id_plan);
    expect($plan->trashed())->toBeTrue()
        ->and($plan->deleted_by)->toBe($otro->id)
        ->and($plan->deleted_at)->not->toBeNull();
});

test('el borrado es suave: la fila sigue en la base', function () {
    $plan = Plan::factory()->create();

    $this->delete(route('planes.destroy', $plan));

    $this->assertDatabaseHas('planes', ['id_plan' => $plan->id_plan]);
    expect(Plan::count())->toBe(0);
});

test('el cliente no puede atribuir el borrado a otro usuario', function () {
    $plan = Plan::factory()->create();

    $this->delete(route('planes.destroy', $plan), ['deleted_by' => 999]);

    expect(Plan::withTrashed()->find($plan->id_plan)->deleted_by)->toBe($this->superadmin->id);
});

test('un plan borrado deja de ser alcanzable por su dirección', function () {
    $plan = Plan::factory()->create();
    $plan->delete();

    $this->get(route('planes.show', $plan->id_plan))->assertNotFound();
    $this->get(route('planes.eliminar', $plan->id_plan))->assertNotFound();
    $this->delete(route('planes.destroy', $plan->id_plan))->assertNotFound();
});

test('la papelera lista solo los planes borrados', function () {
    Plan::factory()->create(['nombre_plan' => 'Activo']);
    Plan::factory()->create(['nombre_plan' => 'Borrado'])->delete();

    $this->get(route('planes.papelera'))
        ->assertOk()
        ->assertSee('Borrado')
        ->assertDontSee('Activo')
        ->assertSee('Mostrando 1–1 de 1')
        ->assertSee('Restaurar');
});

test('la papelera vacía lo dice', function () {
    $this->get(route('planes.papelera'))->assertSee('La papelera está vacía');
});

test('la papelera busca, filtra y pagina como el listado', function () {
    Plan::factory()->create(['nombre_plan' => 'Alfa', 'incluye_gafetes' => true])->delete();
    Plan::factory()->create(['nombre_plan' => 'Beta 0', 'incluye_gafetes' => false])->delete();

    $this->get(route('planes.papelera', ['q' => 'alf']))->assertSee('Alfa')->assertDontSee('Beta 0');
    $this->get(route('planes.papelera', ['q' => '0']))->assertSee('Beta 0')->assertDontSee('Alfa');
    $this->get(route('planes.papelera', ['incluye_gafetes' => '1']))->assertSee('Alfa')->assertDontSee('Beta 0');
    $this->get(route('planes.papelera', ['q' => 'zzz']))->assertSee('Ningún plan de la papelera coincide');

    foreach (range(1, 12) as $n) {
        Plan::factory()->create(['nombre_plan' => "Extra $n"])->delete();
    }
    $this->get(route('planes.papelera', ['per_page' => 10, 'page' => 2]))->assertSee('Mostrando 11–14 de 14');
});

test('la papelera cumple el contrato de listado con su propia región', function () {
    Plan::factory()->create()->delete();

    $html = $this->get(route('planes.papelera'))->getContent();

    expect($html)->toContain('data-region="lista-planes-papelera"')->toContain('id="lista-planes-papelera"')
        ->and(substr_count($html, 'data-list-status'))->toBe(1);

    $parcial = $this->get(route('planes.papelera'), ['X-Requested-With' => 'XMLHttpRequest'])->getContent();
    expect($parcial)->not->toContain('<html')->not->toContain('data-list-form')->toContain('<table');

    $this->get(route('planes.papelera', ['per_page' => 1000]), ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
});

test('la consulta de la papelera ordena por id', function () {
    Plan::factory()->create(['nombre_plan' => 'Alfa'])->delete();
    DB::enableQueryLog();

    $this->get(route('planes.papelera', ['q' => 'a']));

    $sql = collect(DB::getQueryLog())->pluck('query')->first(fn (string $s) => str_contains($s, 'limit'));
    expect($sql)->toContain('order by `id_plan` asc')->toContain('`deleted_at` is not null');
});

test('restaurar devuelve el plan al listado y limpia deleted_by', function () {
    $plan = Plan::factory()->create(['nombre_plan' => 'Estándar']);
    $plan->delete();

    $this->post(route('planes.restaurar', $plan->id_plan))
        ->assertRedirect(route('planes.show', $plan->id_plan))
        ->assertSessionHas('ok');

    $plan = Plan::findOrFail($plan->id_plan);
    expect($plan->trashed())->toBeFalse()->and($plan->deleted_by)->toBeNull();
    assertEnLista($this->get(route('planes.index')), 'Estándar');
});

test('restaurar un plan activo no hace nada y avisa', function () {
    $plan = Plan::factory()->create();

    $this->post(route('planes.restaurar', $plan))
        ->assertRedirect(route('planes.show', $plan))
        ->assertSessionHas('aviso');
});

test('el listado y el detalle ofrecen Eliminar y la Papelera', function () {
    $plan = Plan::factory()->create();

    $this->get(route('planes.index'))->assertSee(route('planes.papelera'));
    $this->get(route('planes.show', $plan))->assertSee(route('planes.eliminar', $plan));
});

test('borrar un plan no toca a los demás', function () {
    $a = Plan::factory()->create();
    $b = Plan::factory()->create();

    $this->delete(route('planes.destroy', $a));

    expect($b->refresh()->trashed())->toBeFalse()->and($b->updated_by)->toBeNull();
});
