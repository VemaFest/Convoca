<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('las rutas del andamio de moldes no están registrado fuera del entorno local', function () {
    expect(app()->isLocal())->toBeFalse();

    $this->actingAs(User::factory()->create());

    $this->get('/moldes/listado')->assertNotFound();
    $this->get('/moldes/formulario')->assertNotFound();
    $this->post('/moldes/formulario')->assertNotFound();
});

test('el enlace del riel no aparece fuera del entorno local', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/inicio')
        ->assertOk()
        ->assertDontSee('Catálogo de moldes')
        ->assertDontSee('moldes/listado');
});

test('el enlace del riel aparece en el entorno local cuando la ruta existe', function () {
    app()->detectEnvironment(fn () => 'local');
    Route::middleware('web')->get('/moldes/listado', fn () => 'ok')->name('moldes.listado');
    app('router')->getRoutes()->refreshNameLookups();

    $this->actingAs(User::factory()->create());

    $this->get('/inicio')->assertOk()->assertSee('Catálogo de moldes')->assertSee('/moldes/listado');
});

test('en el entorno local sin la ruta registrada el riel no se rompe', function () {
    app()->detectEnvironment(fn () => 'local');

    $this->actingAs(User::factory()->create());

    $this->get('/inicio')->assertOk()->assertDontSee('Catálogo de moldes');
});
