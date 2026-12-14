<?php

use App\Models\User;

test('el riel nace expandido y el botón lo contrae y lo vuelve a expandir', function () {
    $this->actingAs(User::factory()->superadministrador()->create());

    $this->get('/inicio')->assertOk()->assertSee('data-collapsed="false"', false);

    $this->from('/inicio')->post(route('preferencias.menu'))->assertRedirect('/inicio');
    expect(session('menu_contraido'))->toBeTrue();
    $this->get('/inicio')->assertSee('data-collapsed="true"', false);

    $this->from('/inicio')->post(route('preferencias.menu'));
    expect(session('menu_contraido'))->toBeFalse();
});

test('un visitante no puede cambiar la preferencia', function () {
    $this->post(route('preferencias.menu'))->assertRedirect(route('login'));

    expect(session()->has('menu_contraido'))->toBeFalse();
});

test('el formulario del riel lleva el token CSRF y apunta a la ruta de preferencias', function () {
    $this->actingAs(User::factory()->superadministrador()->create());

    $this->get('/inicio')
        ->assertSee('action="'.route('preferencias.menu').'"', false)
        ->assertSeeInOrder(['action="'.route('preferencias.menu').'"', 'name="_token"'], false);
});

test('las dos plantillas declaran el idioma español', function () {
    $this->get('/login')->assertSee('<html lang="es">', false);

    $this->actingAs(User::factory()->superadministrador()->create())
        ->get('/inicio')->assertSee('<html lang="es">', false);
});

test('la tipografía es Barlow, servida desde el propio proyecto y declarada en app.css', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain("--font-sans: 'Barlow'")->not->toContain('[data-tema');
    foreach (['barlow-latin-400', 'barlow-latin-700', 'barlow-semi-condensed-latin-700'] as $fuente) {
        expect($css)->toContain("../fonts/{$fuente}-normal.woff2")
            ->and(resource_path("fonts/{$fuente}-normal.woff2"))->toBeFile();
    }
});
