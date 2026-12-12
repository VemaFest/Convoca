<?php

use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Listado de planes: contrato de isc305 (q, filtros, per_page, página 1 al
 * filtrar, parcial para AJAX). La denegación a usuarios de organización no se
 * prueba acá: ver las notas del módulo 0 en docs/plan-commits.md.
 */
beforeEach(function () {
    $this->superadmin = User::factory()->create();
    $this->actingAs($this->superadmin);
});

function crearPlanes(): void
{
    Plan::factory()->create(['nombre_plan' => 'Gratuito', 'incluye_gafetes' => false, 'incluye_informes' => false]);
    Plan::factory()->create(['nombre_plan' => 'Estándar', 'incluye_gafetes' => true, 'incluye_informes' => true]);
    Plan::factory()->create(['nombre_plan' => 'Por evento', 'incluye_gafetes' => true, 'incluye_informes' => false]);
}

test('un visitante no ve el listado', function () {
    auth()->logout();

    $this->get(route('planes.index'))->assertRedirect(route('login'));
});

test('el listado muestra los planes con sus límites y lo que incluyen', function () {
    Plan::factory()->create(['nombre_plan' => 'Gratuito', 'max_eventos' => 2, 'max_participantes' => 100]);
    Plan::factory()->sinLimites()->completo()->create(['nombre_plan' => 'Ilimitado']);

    $this->get(route('planes.index'))
        ->assertOk()
        ->assertSee('Gratuito')
        ->assertSee('Ilimitado')
        ->assertSee('Sin límite')
        ->assertSee('Gafetes, Informes')
        ->assertSee('Nada adicional')
        ->assertSee('Mostrando 1–2 de 2');
});

test('la búsqueda filtra por nombre sin distinguir mayúsculas', function () {
    crearPlanes();

    $this->get(route('planes.index', ['q' => 'estándar']))
        ->assertSee('Estándar')
        ->assertDontSee('Gratuito')
        ->assertSee('Mostrando 1–1 de 1');
});

test('buscar «0» filtra: un texto que PHP considera falso sigue siendo un texto', function () {
    Plan::factory()->create(['nombre_plan' => 'Alfa']);
    Plan::factory()->create(['nombre_plan' => 'Plan 10']);

    $this->get(route('planes.index', ['q' => '0']))
        ->assertSee('Plan 10')
        ->assertDontSee('Alfa')
        ->assertSee('Mostrando 1–1 de 1');
});

test('los comodines de la búsqueda se toman literales', function () {
    crearPlanes();

    $this->get(route('planes.index', ['q' => '%']))->assertSee('Ningún plan coincide con la búsqueda');
    $this->get(route('planes.index', ['q' => '_']))->assertSee('Ningún plan coincide con la búsqueda');
});

test('el filtro de gafetes e informes se combina con la búsqueda', function () {
    crearPlanes();

    $this->get(route('planes.index', ['incluye_gafetes' => '1']))
        ->assertSee('Estándar')->assertSee('Por evento')->assertDontSee('Gratuito');

    $this->get(route('planes.index', ['incluye_gafetes' => '1', 'incluye_informes' => '0']))
        ->assertSee('Por evento')->assertDontSee('Estándar')->assertDontSee('Gratuito');

    $this->get(route('planes.index', ['incluye_informes' => '1', 'q' => 'gratuito']))
        ->assertSee('Ningún plan coincide con la búsqueda');
});

test('los planes borrados no aparecen en el listado', function () {
    crearPlanes();
    Plan::where('nombre_plan', 'Gratuito')->first()->delete();

    $this->get(route('planes.index'))->assertDontSee('Gratuito')->assertSee('Mostrando 1–2 de 2');
});

test('el orden es estable por id', function () {
    Plan::factory()->create(['nombre_plan' => 'Zeta']);
    Plan::factory()->create(['nombre_plan' => 'Alfa']);

    $this->get(route('planes.index'))->assertSeeInOrder(['Zeta', 'Alfa']);
});

test('la consulta ordena por id para que la paginación sea estable', function () {
    // MySQL devuelve filas en orden de llave primaria casi siempre, así que el resultado no delata
    // un orderBy ausente: se comprueba el SQL.
    Plan::factory()->create(['nombre_plan' => 'Alfa']);
    DB::enableQueryLog();

    $this->get(route('planes.index', ['q' => 'a']));

    $listado = collect(DB::getQueryLog())->pluck('query')->first(fn (string $sql) => str_contains($sql, 'from `planes`') && str_contains($sql, 'limit'));
    expect($listado)->toContain('order by `id_plan` asc');
});

test('per_page limita las filas y la paginación conserva búsqueda y filtros', function () {
    foreach (range(1, 12) as $n) {
        Plan::factory()->create(['nombre_plan' => "Plan $n", 'incluye_gafetes' => true]);
    }

    $html = $this->get(route('planes.index', ['q' => 'Plan', 'incluye_gafetes' => '1', 'per_page' => 10]))
        ->assertSee('Mostrando 1–10 de 12')
        ->getContent();

    preg_match('#<nav class="pagination".*?</nav>#s', $html, $nav);
    preg_match_all('#href="([^"]+)"#', $nav[0], $enlaces);

    expect($enlaces[1])->not->toBeEmpty();
    foreach ($enlaces[1] as $enlace) {
        $enlace = html_entity_decode($enlace);
        expect($enlace)->toContain('q=Plan')->toContain('incluye_gafetes=1')->toContain('per_page=10');
    }
});

test('la segunda página muestra el resto', function () {
    foreach (range(1, 12) as $n) {
        Plan::factory()->create(['nombre_plan' => "Plan $n"]);
    }

    $this->get(route('planes.index', ['per_page' => 10, 'page' => 2]))
        ->assertSee('Mostrando 11–12 de 12')
        ->assertSee('Plan 12')
        ->assertDontSee('Plan 1<', false);
});

test('los parámetros fuera de dominio se rechazan', function (array $parametros) {
    $this->from(route('planes.index'))->get(route('planes.index', $parametros))
        ->assertRedirect(route('planes.index'))
        ->assertSessionHasErrors();
})->with([
    'per_page fuera de la lista' => [['per_page' => 1000]],
    'per_page no numérico' => [['per_page' => 'todos']],
    'búsqueda demasiado larga' => [['q' => str_repeat('a', 101)]],
    'filtro de gafetes inválido' => [['incluye_gafetes' => 'quizás']],
    'página en cero' => [['page' => 0]],
]);

test('una petición AJAX con un parámetro inválido recibe 422, no una redirección', function () {
    $this->get(route('planes.index', ['per_page' => 1000]), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertStatus(422);

    $this->get(route('planes.index', ['q' => str_repeat('a', 101)]), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertStatus(422);
});

test('sin planes se invita a crear el primero', function () {
    $this->get(route('planes.index'))
        ->assertSee('Todavía no hay planes')
        ->assertSee(route('planes.create'));
});

test('una petición AJAX devuelve solo la parcial', function () {
    crearPlanes();

    $html = $this->get(route('planes.index', ['q' => 'Estándar']), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()->getContent();

    expect($html)->not->toContain('<html')->not->toContain('data-list-form')->not->toContain('data-list-status')
        ->toContain('<table')->toContain('Estándar')->not->toContain('Gratuito');
});

test('el listado cumple el contrato de estructura de isc305', function () {
    crearPlanes();

    $html = $this->get(route('planes.index'))->getContent();

    expect(substr_count($html, 'data-list-status'))->toBe(1)
        ->and($html)->toContain('data-region="lista-planes"')->toContain('id="lista-planes"');

    // El aviso va antes de la región y la región no lo contiene.
    expect(strpos($html, 'data-list-status'))->toBeLessThan(strpos($html, 'data-list-region'));
    expect(substr($html, strpos($html, 'data-list-region')))->not->toContain('data-list-status');
});

test('el detalle del plan muestra sus datos y un plan borrado da 404', function () {
    $plan = Plan::factory()->sinLimites()->create(['nombre_plan' => 'Estándar', 'incluye_gafetes' => true]);

    $this->get(route('planes.show', $plan))
        ->assertOk()->assertSee('Estándar')->assertSee('Sin límite')->assertSee('Incluye');

    $plan->delete();
    $this->get(route('planes.show', $plan->id_plan))->assertNotFound();
});

test('el enlace Planes aparece en el riel y la página actual queda marcada', function () {
    $this->get(route('planes.index'))
        ->assertSee('data-tip="Planes"', false)
        ->assertSee('aria-current="page"', false);
});
