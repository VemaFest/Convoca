<?php

use Illuminate\Support\Facades\Route;

test('las páginas de error salen en español', function (int $codigo, string $titulo) {
    Route::get('/_error', fn () => abort($codigo))->middleware('web');

    $this->get('/_error')->assertStatus($codigo)->assertSee($titulo);
})->with([
    [403, 'No tenés permiso'],
    [404, 'No encontramos esa página'],
    [419, 'La página venció'],
    [500, 'Algo falló'],
    [503, 'En mantenimiento'],
]);

test('una dirección que no existe responde 404 en español y ofrece volver al inicio', function () {
    $this->get('/no-existe')->assertNotFound()->assertSee('No encontramos esa página')->assertSee('Ir al inicio');
});
