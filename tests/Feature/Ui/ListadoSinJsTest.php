<?php

use App\Models\Plan;
use App\Models\User;

/*
 * El camino sin JS de los moldes L1 y F1, sobre las pantallas reales de planes:
 * todo es comportamiento HTTP del servidor.
 *
 * Datos: 42 planes. «Taller N» son los #6, #12, … #42 (7); los que incluyen gafetes
 * son los #1, #6, #11 … #41 (9); en común, #6 y #36. El resto se llama «Plan N».
 */
beforeEach(function () {
    $this->actingAs(User::factory()->superadministrador()->create());

    foreach (range(1, 42) as $n) {
        Plan::factory()->create([
            'nombre_plan' => ($n % 6 === 0 ? 'Taller ' : 'Plan ').$n,
            'incluye_gafetes' => $n % 5 === 1,
        ]);
    }
});

/**
 * @return array<int, string> los href del nav de paginación, ya decodificados.
 */
function enlacesDePaginacion(string $html): array
{
    preg_match('#<nav class="pagination".*?</nav>#s', $html, $nav);
    preg_match_all('#href="([^"]+)"#', $nav[0] ?? '', $hrefs);

    return array_map('html_entity_decode', $hrefs[1]);
}

test('una petición con búsqueda y filtro devuelve la página completa con las filas correctas', function () {
    $html = $this->get('/planes?q=taller&incluye_gafetes=1')
        ->assertOk()
        ->assertSee('<html lang="es">', false)
        ->assertSee('Taller 6')
        ->assertSee('Taller 36')
        ->assertSee('Mostrando 1–2 de 2')
        ->assertDontSee('Plan 1')
        ->getContent();

    expect(substr_count($html, '<tr>'))->toBe(3); // encabezado + 2 filas
});

test('el formulario de filtros conserva lo que se escribió y se eligió', function () {
    $html = $this->get('/planes?q=taller&incluye_gafetes=1&per_page=25')->getContent();

    expect($html)
        ->toContain('name="q" value="taller"')
        ->toMatch('#<option value="1"\s+selected>#')
        ->toMatch('#<option value="25"\s+selected>#');
});

test('los enlaces de paginación conservan la búsqueda y los filtros', function () {
    $html = $this->get('/planes?q=a&incluye_gafetes=&per_page=10')->getContent();
    $enlaces = enlacesDePaginacion($html);

    expect($enlaces)->not->toBeEmpty();
    foreach ($enlaces as $enlace) {
        expect($enlace)->toContain('q=a')->toContain('per_page=10');
    }
    expect(implode(' ', $enlaces))->toContain('page=2')->toContain('page=5');
});

test('Limpiar es un enlace a la ruta sin parámetros', function () {
    $html = $this->get('/planes?q=taller&incluye_gafetes=1&page=1')->getContent();

    preg_match('#<a href="([^"]*)" class="btn btn-secondary">Limpiar</a>#', $html, $m);

    expect($m[1] ?? null)->toBe(route('planes.index'))->not->toContain('?');
    expect($html)->not->toContain('type="reset"');
});

test('cambiar un filtro vuelve a la página 1 porque el formulario no envía page', function () {
    $this->get('/planes?page=3')->assertSee('Mostrando 31–42 de 42');

    $html = $this->get('/planes?page=3')->getContent();
    preg_match('#<form data-list-form.*?</form>#s', $html, $form);
    expect($form[0])->not->toContain('name="page"');

    // Lo que manda el navegador al aplicar un filtro desde la página 3: el formulario sin page.
    $this->get('/planes?q=&incluye_gafetes=1&per_page=15')->assertSee('Mostrando 1–9 de 9');
});

test('sin resultados con filtros se ofrece limpiar, y sin filtros se ofrece crear', function () {
    $this->get('/planes?q=zzzz')
        ->assertSee('Ningún plan coincide con la búsqueda')
        ->assertSee('Limpiar filtros')
        ->assertDontSee('Todavía no hay planes');
});

test('una petición AJAX devuelve solo la parcial, sin página ni formulario ni status', function () {
    $html = $this->get('/planes?q=a&page=2', ['X-Requested-With' => 'XMLHttpRequest'])
        ->assertOk()
        ->assertSee('Mostrando 16–30 de 42')
        ->getContent();

    expect($html)
        ->not->toContain('<html')
        ->not->toContain('data-list-form')
        ->not->toContain('data-list-status')
        ->toContain('<table');
});

test('el listado exige sesión', function () {
    auth()->logout();

    $this->get('/planes')->assertRedirect(route('login'));
});

test('el formulario con datos inválidos devuelve los errores por campo y conserva lo escrito', function () {
    $plan = Plan::first();
    $ruta = '/planes/'.$plan->id_plan.'/edit';

    $this->from($ruta)->put('/planes/'.$plan->id_plan, [
        'nombre_plan' => str_repeat('a', 61),
        'max_eventos' => '0',
        'max_participantes' => '-5',
    ])->assertRedirect($ruta);

    $html = $this->get($ruta)
        ->assertOk()
        ->assertSee('Revisá 3 campos')
        ->getContent();

    expect($html)
        ->toContain('value="'.str_repeat('a', 61).'"') // old() de un campo inválido
        ->toContain('value="0"')
        ->toContain('value="-5"')
        ->toContain('id="nombre_plan-error"')
        ->toContain('id="max_eventos-error"')
        ->toContain('id="max_participantes-error"')
        ->not->toContain('id="incluye_gafetes-error"');
});

test('el formulario válido redirige al detalle con el aviso de éxito', function () {
    $plan = Plan::first();

    $this->put('/planes/'.$plan->id_plan, ['nombre_plan' => 'Renombrado'])
        ->assertRedirect(route('planes.show', $plan))->assertSessionHas('ok');
});
