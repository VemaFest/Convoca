<?php

use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\User;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** RF-M6-09 y RNF-09. */
beforeEach(function () {
    $superadmin = User::factory()->superadministrador()->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($superadmin);
    $org = Organizacion::factory()->create(['slug' => 'alfa']);
    DB::table('planes')->update(['max_participantes' => null]);
    $evento = Evento::factory()->deOrganizacion($org)->create(['id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->url = '/org/alfa/eventos/'.$evento->getKey().'/inscribirse';
    Auth::forgetGuards();
});

test('con el campo trampa lleno no se escribe nada', function () {
    $this->post($this->url, datosPublicos(['sitio_web' => 'http://spam.test']))
        ->assertRedirect($this->url)->assertSessionHasErrors('sitio_web');

    expect(DB::table('participantes')->count())->toBe(0)->and(DB::table('inscripciones')->count())->toBe(0);
});

test('el campo trampa está oculto y fuera del tabulado', function () {
    $this->get($this->url)->assertSee('<div class="hidden" aria-hidden="true">', false)->assertSee('name="sitio_web" type="text" tabindex="-1"', false);
});

test('el undécimo envío del minuto desde una IP se rechaza, y otra IP sigue pudiendo', function () {
    foreach (range(1, 10) as $vez) {
        $this->post($this->url, [])->assertRedirect();
    }

    $this->post($this->url, datosPublicos())->assertTooManyRequests()->assertSee('Demasiados intentos');
    expect(DB::table('inscripciones')->count())->toBe(0);

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])->post($this->url, datosPublicos())->assertSessionHas('ok');
});

test('por hora no pasan más de 60 envíos desde una IP', function () {
    foreach (range(1, 60) as $vez) {
        if ($vez % 10 === 0) {
            $this->travel(61)->seconds();
        }
        $this->post($this->url, [])->assertRedirect();
    }

    $this->travel(61)->seconds();
    $this->post($this->url, [])->assertTooManyRequests();
});

test('mirar el formulario no gasta el límite de envíos', function () {
    foreach (range(1, 15) as $vez) {
        $this->get($this->url)->assertOk();
    }

    $this->post($this->url, datosPublicos())->assertSessionHas('ok');
});
