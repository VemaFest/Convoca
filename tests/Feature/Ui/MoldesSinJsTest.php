<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

/*
 * El camino sin JS de los moldes L1 y F1: todo es comportamiento HTTP del servidor.
 * Las rutas del andamio solo se registran en local, así que cada prueba carga el
 * mismo archivo de rutas que usa la aplicación.
 *
 * Datos del andamio (MoldesDemoController): 42 eventos. «Taller…» son los #6, #12,
 * … #42 (7); el estado 2 (Abierto) son los #1, #6, #11 … #41 (9); en común, #6 y #36.
 */
beforeEach(function () {
    Route::middleware('web')->group(base_path('routes/moldes.php'));
    app('router')->getRoutes()->refreshNameLookups();

    $this->actingAs(User::factory()->create());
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
    $html = $this->get('/moldes/listado?q=taller&id_estado_evento=2')
        ->assertOk()
        ->assertSee('<html lang="es">', false)
        ->assertSee('Taller de Intercesión 2025 #6')
        ->assertSee('Taller de Intercesión 2028 #36')
        ->assertSee('Mostrando 1–2 de 2')
        ->assertDontSee('Retiro de Jóvenes')
        ->getContent();

    expect(substr_count($html, '<tr>'))->toBe(3); // encabezado + 2 filas
});

test('el formulario de filtros conserva lo que se escribió y se eligió', function () {
    $html = $this->get('/moldes/listado?q=taller&id_estado_evento=2&per_page=25')->getContent();

    expect($html)
        ->toContain('name="q" value="taller"')
        ->toMatch('#<option value="2"\s+selected>#')
        ->toMatch('#<option value="25"\s+selected>#');
});

test('los enlaces de paginación conservan la búsqueda y los filtros', function () {
    $html = $this->get('/moldes/listado?q=e&id_estado_evento=&per_page=10')->getContent();
    $enlaces = enlacesDePaginacion($html);

    expect($enlaces)->not->toBeEmpty();
    foreach ($enlaces as $enlace) {
        expect($enlace)->toContain('q=e')->toContain('per_page=10');
    }
    expect(implode(' ', $enlaces))->toContain('page=2')->toContain('page=5');
});

test('Limpiar es un enlace a la ruta sin parámetros', function () {
    $html = $this->get('/moldes/listado?q=taller&id_estado_evento=2&page=1')->getContent();

    preg_match('#<a href="([^"]*)" class="btn btn-secondary">Limpiar</a>#', $html, $m);

    expect($m[1] ?? null)->toBe(route('moldes.listado'))->not->toContain('?');
    expect($html)->not->toContain('type="reset"');
});

test('cambiar un filtro vuelve a la página 1 porque el formulario no envía page', function () {
    $this->get('/moldes/listado?page=3')->assertSee('Mostrando 31–42 de 42');

    $html = $this->get('/moldes/listado?page=3')->getContent();
    preg_match('#<form data-list-form.*?</form>#s', $html, $form);
    expect($form[0])->not->toContain('name="page"');

    // Lo que manda el navegador al aplicar un filtro desde la página 3: el formulario sin page.
    $this->get('/moldes/listado?q=&id_estado_evento=2&per_page=15')->assertSee('Mostrando 1–9 de 9');
});

test('sin resultados con filtros se ofrece limpiar, y sin filtros se ofrece crear', function () {
    $this->get('/moldes/listado?q=zzzz')
        ->assertSee('Ningún evento coincide con la búsqueda')
        ->assertSee('Limpiar filtros')
        ->assertDontSee('Todavía no hay eventos');
});

test('una petición AJAX devuelve solo la parcial, sin página ni formulario ni status', function () {
    $html = $this->get('/moldes/listado?q=e&page=2', ['X-Requested-With' => 'XMLHttpRequest'])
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

    $this->get('/moldes/listado')->assertRedirect(route('login'));
});

test('el formulario con datos inválidos devuelve los errores por campo y conserva lo escrito', function () {
    $this->from('/moldes/formulario')->post('/moldes/formulario', [
        'nombre_evento' => 'Retiro de prueba',
        'fecha_inicio' => '2026-05-10',
        'fecha_fin' => '2026-05-01',
        'cupo' => '0',
        'costo' => '-5',
    ])->assertRedirect('/moldes/formulario');

    $html = $this->get('/moldes/formulario')
        ->assertOk()
        ->assertSee('Revisá 3 campos')
        ->getContent();

    expect($html)
        ->toContain('value="Retiro de prueba"')   // old() de un campo válido
        ->toContain('value="2026-05-10"')
        ->toContain('value="0"')                   // old() de un campo inválido
        ->toContain('id="fecha_fin-error"')
        ->toContain('id="cupo-error"')
        ->toContain('id="costo-error"')
        ->not->toContain('id="nombre_evento-error"');
});

test('el formulario válido redirige al listado con el aviso de éxito', function () {
    $this->post('/moldes/formulario', [
        'nombre_evento' => 'Retiro de prueba',
        'fecha_inicio' => '2026-05-10',
        'fecha_fin' => '2026-05-12',
    ])->assertRedirect(route('moldes.listado'))->assertSessionHas('ok');
});
