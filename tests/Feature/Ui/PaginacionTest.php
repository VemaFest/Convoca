<?php

use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Pagina 45 elementos de 15 en 15 como si vinieran de /eventos?q=taller&estado=2.
 */
function paginadorDe(int $pagina): LengthAwarePaginator
{
    return new LengthAwarePaginator(
        range(1, 15),
        45,
        15,
        $pagina,
        ['path' => '/eventos', 'query' => ['q' => 'taller', 'estado' => 2]],
    );
}

test('la vista de paginación propia es la de omisión', function () {
    expect((string) paginadorDe(1)->render())->toContain('class="pagination"');
});

test('en la primera página Anterior está deshabilitado y la actual marca aria-current', function () {
    $html = (string) paginadorDe(1)->render();

    expect($html)
        ->toContain('<span aria-disabled="true">Anterior</span>')
        ->toContain('aria-current="page">1</span>')
        ->toContain('rel="next"');
});

test('en la última página Siguiente está deshabilitado y Anterior es un enlace', function () {
    $html = (string) paginadorDe(3)->render();

    expect($html)
        ->toContain('<span aria-disabled="true">Siguiente</span>')
        ->toContain('rel="prev"')
        ->not->toContain('rel="next"');
});

test('los enlaces conservan la búsqueda y los filtros', function () {
    $html = (string) paginadorDe(2)->render();

    expect($html)->toContain('q=taller')->toContain('estado=2')->toContain('page=3');
});

test('trae el resumen «Página X de Y» para móvil', function () {
    expect((string) paginadorDe(2)->render())->toContain('Página 2 de 3');
});

test('con una sola página no pinta la paginación', function () {
    $unica = new LengthAwarePaginator(range(1, 5), 5, 15, 1, ['path' => '/eventos']);

    expect(trim((string) $unica->render()))->toBe('');
});

test('el nav lleva role navigation, que es lo que intercepta el JS del listado', function () {
    expect((string) paginadorDe(2)->render())->toContain('<nav class="pagination" role="navigation"');
});
