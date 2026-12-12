<?php

use App\Models\Organizacion;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Listado de organizaciones: contrato de isc305 (q, filtros, per_page, página 1
 * al filtrar, parcial para AJAX). La denegación a usuarios de organización no
 * se prueba acá: ver las notas del módulo 0 en docs/plan-commits.md.
 */
beforeEach(function () {
    $this->superadmin = User::factory()->create();
    $this->actingAs($this->superadmin);
    $this->tarifa = PlanTarifa::factory()->modalidad(2)->create();
});

function organizacion(PlanTarifa $tarifa, array $datos = []): Organizacion
{
    return Organizacion::factory()->deTarifa($tarifa)->create($datos);
}

test('un visitante no ve el listado', function () {
    auth()->logout();

    $this->get(route('organizaciones.index'))->assertRedirect(route('login'));
});

test('el listado muestra el nombre, el slug, el plan con su modalidad y el vencimiento', function () {
    organizacion($this->tarifa, ['nombre_organizacion' => 'Iglesia Central', 'slug' => 'iglesia-central', 'fecha_vencimiento' => '2027-03-05']);

    $this->get(route('organizaciones.index'))
        ->assertOk()
        ->assertSee('Iglesia Central')
        ->assertSee('iglesia-central')
        ->assertSee($this->tarifa->plan->nombre_plan)
        ->assertSee('Mensual')
        ->assertSee('05/03/2027')
        ->assertSee('Mostrando 1–1 de 1');
});

test('una organización sin fecha de vencimiento dice que no vence', function () {
    organizacion($this->tarifa);

    $this->get(route('organizaciones.index'))->assertSee('No vence');
});

test('sin logo se muestran las iniciales y con logo, la imagen', function () {
    organizacion($this->tarifa, ['nombre_organizacion' => 'Casa Luz', 'logo_path' => 'logos/abc.png']);
    organizacion($this->tarifa, ['nombre_organizacion' => 'Sin Logo', 'slug' => 'sin-logo']);

    $this->get(route('organizaciones.index'))
        ->assertSee('/storage/logos/abc.png', false)
        ->assertSee('Logo de Casa Luz')
        ->assertSee('SL');
});

test('el enlace Organizaciones aparece en el riel', function () {
    $this->get(route('organizaciones.index'))
        ->assertSee('data-tip="Organizaciones"', false);
});

describe('el estado', function () {
    beforeEach(function () {
        Carbon::setTestNow('2026-12-12 10:00:00');
    });

    afterEach(function () {
        Carbon::setTestNow();
    });

    test('se calcula con la fecha y el umbral de la modalidad', function (int $modalidad, ?string $vence, bool $activa, string $estado) {
        $tarifa = PlanTarifa::factory()->modalidad($modalidad)->create();
        $organizacion = organizacion($tarifa, ['fecha_vencimiento' => $vence, 'activa' => $activa]);

        expect($organizacion->estado())->toBe($estado);
    })->with([
        'activa sin fecha' => [2, null, true, 'Activa'],
        'inactiva' => [2, null, false, 'Inactiva'],
        'inactiva y además vencida: gana Inactiva' => [2, '2026-12-01', false, 'Inactiva'],
        'vencida ayer' => [2, '2026-12-11', true, 'Vencida'],
        'vence hoy: todavía no vencida' => [2, '2026-12-12', true, 'Plan por vencer'],
        'mensual, a 7 días: por vencer' => [2, '2026-12-19', true, 'Plan por vencer'],
        'mensual, a 8 días: activa' => [2, '2026-12-20', true, 'Activa'],
        'anual, a 30 días: por vencer' => [3, '2027-01-11', true, 'Plan por vencer'],
        'anual, a 31 días: activa' => [3, '2027-01-12', true, 'Activa'],
        'anual, a 8 días: por vencer (su umbral es 30)' => [3, '2026-12-20', true, 'Plan por vencer'],
        'gratuita con fecha próxima: no tiene umbral' => [1, '2026-12-13', true, 'Activa'],
        'por evento con fecha próxima: no tiene umbral' => [4, '2026-12-13', true, 'Activa'],
        'gratuita vencida: igual Vencida' => [1, '2026-12-01', true, 'Vencida'],
    ]);

    test('el listado pinta cada estado con su tono', function () {
        organizacion($this->tarifa, ['nombre_organizacion' => 'Uno', 'slug' => 'uno']);
        organizacion($this->tarifa, ['nombre_organizacion' => 'Dos', 'slug' => 'dos', 'activa' => false]);
        organizacion($this->tarifa, ['nombre_organizacion' => 'Tres', 'slug' => 'tres', 'fecha_vencimiento' => '2026-12-14']);
        organizacion($this->tarifa, ['nombre_organizacion' => 'Cuatro', 'slug' => 'cuatro', 'fecha_vencimiento' => '2026-12-01']);

        $html = $this->get(route('organizaciones.index'))->getContent();

        expect($html)->toMatch('/badge badge-success[^>]*>\s*Activa/')
            ->toMatch('/badge badge-neutral[^>]*>\s*Inactiva/')
            ->toMatch('/badge badge-warning[^>]*>\s*Plan por vencer/')
            ->toMatch('/badge badge-danger[^>]*>\s*Vencida/');
    });
});

describe('búsqueda y filtros', function () {
    beforeEach(function () {
        $this->otraTarifa = PlanTarifa::factory()->modalidad(3)->create();
        organizacion($this->tarifa, ['nombre_organizacion' => 'Iglesia Central', 'slug' => 'central']);
        organizacion($this->otraTarifa, ['nombre_organizacion' => 'Colegio Norte', 'slug' => 'norte', 'activa' => false]);
    });

    test('la búsqueda mira el nombre y el slug sin distinguir mayúsculas', function () {
        $this->get(route('organizaciones.index', ['q' => 'IGLESIA']))->assertSee('Iglesia Central')->assertDontSee('Colegio Norte');
        $this->get(route('organizaciones.index', ['q' => 'norte']))->assertSee('Colegio Norte')->assertDontSee('Iglesia Central');
    });

    test('la búsqueda también encuentra por el slug, aunque el nombre no lo contenga', function () {
        organizacion($this->tarifa, ['nombre_organizacion' => 'Fundación Esperanza', 'slug' => 'xyz-unico']);

        $this->get(route('organizaciones.index', ['q' => 'xyz']))
            ->assertSee('Fundación Esperanza')->assertDontSee('Iglesia Central')->assertSee('Mostrando 1–1 de 1');
    });

    test('buscar «0» filtra: un texto que PHP considera falso sigue siendo un texto', function () {
        organizacion($this->tarifa, ['nombre_organizacion' => 'Sede 10', 'slug' => 'sede-10']);

        $this->get(route('organizaciones.index', ['q' => '0']))
            ->assertSee('Sede 10')->assertDontSee('Iglesia Central')->assertSee('Mostrando 1–1 de 1');
    });

    test('los comodines de la búsqueda se toman literales', function () {
        $this->get(route('organizaciones.index', ['q' => '%']))->assertSee('Ninguna organización coincide con la búsqueda');
        $this->get(route('organizaciones.index', ['q' => '_']))->assertSee('Ninguna organización coincide con la búsqueda');
    });

    test('el OR de la búsqueda no escapa de los demás filtros', function () {
        // «central» está en el nombre y en el slug de la activa; el filtro de inactivas la excluye.
        $this->get(route('organizaciones.index', ['q' => 'central', 'activa' => '0']))
            ->assertSee('Ninguna organización coincide con la búsqueda');
    });

    test('se filtra por plan', function () {
        $this->get(route('organizaciones.index', ['id_plan' => $this->otraTarifa->id_plan]))
            ->assertSee('Colegio Norte')->assertDontSee('Iglesia Central');
    });

    test('se filtra por activas e inactivas, y el cero es un filtro, no la ausencia de filtro', function () {
        $this->get(route('organizaciones.index', ['activa' => '1']))->assertSee('Iglesia Central')->assertDontSee('Colegio Norte');
        $this->get(route('organizaciones.index', ['activa' => '0']))->assertSee('Colegio Norte')->assertDontSee('Iglesia Central');
        $this->get(route('organizaciones.index', ['activa' => '']))->assertSee('Mostrando 1–2 de 2');
    });
});

test('las organizaciones borradas no aparecen en el listado', function () {
    organizacion($this->tarifa, ['nombre_organizacion' => 'Fantasma', 'slug' => 'fantasma'])->delete();
    organizacion($this->tarifa, ['nombre_organizacion' => 'Visible', 'slug' => 'visible']);

    $this->get(route('organizaciones.index'))->assertSee('Visible')->assertDontSee('Fantasma')->assertSee('Mostrando 1–1 de 1');
});

test('el orden es estable por id', function () {
    organizacion($this->tarifa, ['nombre_organizacion' => 'Zeta', 'slug' => 'zeta']);
    organizacion($this->tarifa, ['nombre_organizacion' => 'Alfa', 'slug' => 'alfa']);

    $this->get(route('organizaciones.index'))->assertSeeInOrder(['Zeta', 'Alfa']);
});

test('la consulta ordena por id para que la paginación sea estable', function () {
    // MySQL devuelve filas en orden de llave primaria casi siempre, así que el resultado no delata
    // un orderBy ausente: se comprueba el SQL.
    organizacion($this->tarifa);
    DB::enableQueryLog();

    $this->get(route('organizaciones.index', ['q' => 'a']));

    $listado = collect(DB::getQueryLog())->pluck('query')->first(fn (string $sql) => str_contains($sql, 'from `organizaciones`') && str_contains($sql, 'limit'));
    expect($listado)->toContain('order by `id_organizacion` asc');
});

test('el listado carga el plan y la modalidad de una vez, sin una consulta por fila', function () {
    foreach (range(1, 5) as $n) {
        organizacion($this->tarifa, ['nombre_organizacion' => "Org $n", 'slug' => "org-$n"]);
    }
    DB::enableQueryLog();

    $this->get(route('organizaciones.index'))->assertOk();

    $consultas = collect(DB::getQueryLog())->pluck('query');
    expect($consultas->filter(fn ($sql) => str_contains($sql, 'from `planes`'))->count())->toBeLessThanOrEqual(2) // la del listado y la del filtro
        ->and($consultas->filter(fn ($sql) => str_contains($sql, 'from `catalogo_modalidades_cobro`'))->count())->toBe(1);
});

test('per_page limita las filas y la paginación conserva búsqueda y filtros', function () {
    foreach (range(1, 12) as $n) {
        organizacion($this->tarifa, ['nombre_organizacion' => "Org $n", 'slug' => "org-$n"]);
    }

    $html = $this->get(route('organizaciones.index', ['q' => 'Org', 'activa' => '1', 'per_page' => 10]))
        ->assertSee('Mostrando 1–10 de 12')
        ->getContent();

    preg_match('#<nav class="pagination".*?</nav>#s', $html, $nav);
    preg_match_all('#href="([^"]+)"#', $nav[0], $enlaces);

    expect($enlaces[1])->not->toBeEmpty();
    foreach ($enlaces[1] as $enlace) {
        $enlace = html_entity_decode($enlace);
        expect($enlace)->toContain('q=Org')->toContain('activa=1')->toContain('per_page=10');
    }
});

test('la segunda página muestra el resto', function () {
    foreach (range(1, 12) as $n) {
        organizacion($this->tarifa, ['nombre_organizacion' => "Org $n", 'slug' => "org-$n"]);
    }

    $this->get(route('organizaciones.index', ['per_page' => 10, 'page' => 2]))
        ->assertSee('Mostrando 11–12 de 12')->assertSee('Org 12');
});

test('los parámetros fuera de dominio se rechazan', function (array $parametros) {
    $this->from(route('organizaciones.index'))->get(route('organizaciones.index', $parametros))
        ->assertRedirect(route('organizaciones.index'))
        ->assertSessionHasErrors();
})->with([
    'per_page fuera de la lista' => [['per_page' => 1000]],
    'per_page no numérico' => [['per_page' => 'todos']],
    'búsqueda demasiado larga' => [['q' => str_repeat('a', 101)]],
    'activa inválido' => [['activa' => 'quizás']],
    'plan no numérico' => [['id_plan' => 'x']],
    'página en cero' => [['page' => 0]],
]);

test('una petición AJAX con un parámetro inválido recibe 422, no una redirección', function () {
    $this->get(route('organizaciones.index', ['per_page' => 1000]), ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
    $this->get(route('organizaciones.index', ['activa' => 'x']), ['X-Requested-With' => 'XMLHttpRequest'])->assertStatus(422);
});

test('sin organizaciones se invita a crear la primera', function () {
    $this->get(route('organizaciones.index'))
        ->assertSee('Todavía no hay organizaciones')
        ->assertSee(route('organizaciones.create'));
});

test('una petición AJAX devuelve solo la parcial', function () {
    organizacion($this->tarifa, ['nombre_organizacion' => 'Iglesia Central', 'slug' => 'central']);
    organizacion($this->tarifa, ['nombre_organizacion' => 'Colegio Norte', 'slug' => 'norte']);

    $html = $this->get(route('organizaciones.index', ['q' => 'Iglesia']), ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()->getContent();

    expect($html)->not->toContain('<html')->not->toContain('data-list-form')->not->toContain('data-list-status')
        ->toContain('<table')->toContain('Iglesia Central')->not->toContain('Colegio Norte');
});

test('el listado cumple el contrato de estructura de isc305', function () {
    organizacion($this->tarifa);

    $html = $this->get(route('organizaciones.index'))->getContent();

    expect(substr_count($html, 'data-list-status'))->toBe(1)
        ->and($html)->toContain('data-region="lista-organizaciones"')->toContain('id="lista-organizaciones"');

    expect(strpos($html, 'data-list-status'))->toBeLessThan(strpos($html, 'data-list-region'));
    expect(substr($html, strpos($html, 'data-list-region')))->not->toContain('data-list-status');
});

test('la lista de planes del filtro no incluye los borrados', function () {
    Plan::factory()->create(['nombre_plan' => 'Plan Fantasma'])->delete();

    $this->get(route('organizaciones.index'))->assertDontSee('Plan Fantasma');
});
