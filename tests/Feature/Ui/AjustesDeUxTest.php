<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;

test('los filtros van plegados en teléfono y abiertos si hay alguno puesto', function (string $url, bool $abierto) {
    Route::get('/_filtros', fn () => Blade::render('<x-ui.mas-filtros />'));

    $html = $this->get($url)->assertOk()->getContent();

    expect(str_contains($html, 'class="mas-filtros" open'))->toBe($abierto);
})->with([
    ['/_filtros', false],
    ['/_filtros?q=ana&per_page=25&page=2', false],
    ['/_filtros?estado=', false],
    ['/_filtros?estado=0', true],
]);

test('una serie de un solo día no dibuja una gráfica vacía', function () {
    $uno = Blade::render('<x-grafica.linea :serie="$serie" titulo="T" id="t" />', ['serie' => ['2026-12-13' => 10]]);
    $dos = Blade::render('<x-grafica.linea :serie="$serie" titulo="T" id="t" />', ['serie' => ['2026-12-13' => 10, '2026-12-14' => 2]]);

    expect($uno)->toContain('10 inscripciones, todas el 13/12')->not->toContain('<svg')
        ->and($dos)->toContain('<svg')->toContain('Entre 13/12 y 14/12');
});
