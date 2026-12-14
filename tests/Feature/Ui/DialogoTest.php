<?php

use App\Enums\Rol;
use App\Http\Controllers\Web\PlanController;
use App\Models\Organizacion;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Route;

/**
 * Servidor del diálogo (App\Support\Dialogo y el middleware ResponderEnDialogo). El JS (resources/js/dialogo.js) no
 * tiene prueba automática: lo que SÍ se fija acá es el contrato del servidor, que es lo que el JS da por hecho.
 * La entidad modelo es `planes`; las demás repiten el patrón y suman su propia prueba.
 */
beforeEach(function () {
    $this->superadmin = User::factory()->superadministrador()->create();
    $this->actingAs($this->superadmin);
    $this->dialogo = fn (string $ruta) => ['X-Dialogo' => $ruta];
});

describe('la pantalla de formulario', function () {
    it('sin la cabecera es la página completa, como siempre', function () {
        $this->get(route('planes.create'))
            ->assertOk()
            ->assertSee('<main id="contenido">', false)
            ->assertSee('<h1 class="text-2xl font-bold">Nuevo plan</h1>', false)
            ->assertDontSee('data-dialogo-contenido', false);
    });

    it('con la cabecera es solo el fragmento: sin layout, con el título del diálogo y el mismo formulario', function () {
        $html = $this->withHeaders(($this->dialogo)('/planes/create'))->get(route('planes.create'))
            ->assertOk()
            ->assertSee('data-dialogo-contenido', false)
            ->assertSee('<h2 id="dialogo-titulo" class="text-xl font-bold">Nuevo plan</h2>', false)
            ->assertSee('name="nombre_plan"', false)
            ->assertSee('data-dialogo-cerrar', false)
            ->assertDontSee('<html', false)
            ->assertDontSee('<main id="contenido">', false)
            ->assertDontSee('<h1', false)
            ->getContent();

        // El formulario es el mismo en la página y en el diálogo: una sola parcial.
        $pagina = $this->get(route('planes.create'))->getContent();
        foreach (['name="nombre_plan"', 'name="max_eventos"', 'name="incluye_gafetes"', 'Guardar plan', 'action="'.route('planes.store').'"'] as $trozo) {
            expect($html)->toContain($trozo)->and($pagina)->toContain($trozo);
        }
    });

    it('la edición trae los valores del plan en el fragmento', function () {
        $plan = Plan::factory()->create(['nombre_plan' => 'Premium', 'max_eventos' => 7]);

        $this->withHeaders(($this->dialogo)('/planes/'.$plan->id_plan.'/edit'))->get(route('planes.edit', $plan))
            ->assertOk()
            ->assertSee('value="Premium"', false)
            ->assertSee('value="7"', false)
            ->assertSee('<input type="hidden" name="_method" value="PUT"', false);
    });

    it('lleva Vary: X-Dialogo, con y sin cabecera: la misma URL sirve dos cosas distintas', function () {
        expect($this->get(route('planes.create'))->headers->get('Vary'))->toContain('X-Dialogo')
            ->and($this->withHeaders(($this->dialogo)('/planes/create'))->get(route('planes.create'))->headers->get('Vary'))->toContain('X-Dialogo');
    });

    it('la autorización sigue siendo la de siempre: sin permiso no hay fragmento', function () {
        $this->seed(RolesSeeder::class);
        $organizacion = Organizacion::factory()->create();
        $organizador = User::factory()->deOrganizacion($organizacion)->conRol(Rol::Organizador)->create();
        $this->actingAs($organizador);

        $this->withHeaders(($this->dialogo)('/planes/create'))->get(route('planes.create'))->assertForbidden();
    });
});

describe('guardar desde el diálogo', function () {
    it('si sale bien responde 204 sin cuerpo, con el mensaje en una cabecera y sin dejar el flash para la página siguiente', function () {
        $respuesta = $this->withHeaders(($this->dialogo)('/planes/create'))
            ->post(route('planes.store'), ['nombre_plan' => 'Básico', 'max_eventos' => '5']);

        $respuesta->assertNoContent()
            ->assertSessionMissing('ok')
            ->assertHeader('X-Dialogo-Tipo', 'ok');
        expect(rawurldecode($respuesta->headers->get('X-Dialogo-Mensaje')))->toBe('Plan «Básico» creado.')
            ->and(Plan::where('nombre_plan', 'Básico')->exists())->toBeTrue();
    });

    it('la actualización también responde 204 con su mensaje', function () {
        $plan = Plan::factory()->create();

        $respuesta = $this->withHeaders(($this->dialogo)('/planes/'.$plan->id_plan.'/edit'))
            ->put(route('planes.update', $plan), ['nombre_plan' => 'Renombrado']);

        $respuesta->assertNoContent();
        expect(rawurldecode($respuesta->headers->get('X-Dialogo-Mensaje')))->toBe('Plan «Renombrado» actualizado.')
            ->and($plan->fresh()->nombre_plan)->toBe('Renombrado');
    });

    it('sin la cabecera, la redirección con mensaje flash de siempre', function () {
        $this->post(route('planes.store'), ['nombre_plan' => 'Básico'])
            ->assertRedirect(route('planes.tarifas.index', Plan::sole()))
            ->assertSessionHas('ok', 'Plan «Básico» creado.');
    });

    it('si la validación falla responde 422 con el mismo fragmento ya dibujado: errores, valores escritos y sin guardar', function () {
        $respuesta = $this->withHeaders(($this->dialogo)('/planes/create'))
            ->post(route('planes.store'), ['nombre_plan' => '', 'max_eventos' => 'abc', 'incluye_gafetes' => '1']);

        $respuesta->assertStatus(422)
            ->assertSee('data-dialogo-contenido', false)
            ->assertSee('Revisá 2 campos')
            ->assertSee('El nombre del plan es obligatorio.')
            ->assertSee('El máximo de eventos debe ser un número entero.')
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('value="abc"', false)                       // lo escrito se conserva
            ->assertDontSee('<html', false)
            ->assertDontSee('<main id="contenido">', false);
        expect($respuesta->getContent())->toMatch('#name="incluye_gafetes"[^>]*checked#');   // la casilla marcada sigue marcada
        expect(Plan::count())->toBe(0);
    });

    it('el 422 de una edición trae el plan que se estaba editando, no uno vacío', function () {
        $plan = Plan::factory()->create(['nombre_plan' => 'Original']);

        $respuesta = $this->withHeaders(($this->dialogo)('/planes/'.$plan->id_plan.'/edit'))
            ->put(route('planes.update', $plan), ['nombre_plan' => ''])
            ->assertStatus(422)
            ->assertSee('El nombre del plan es obligatorio.')
            ->assertSee('Editar plan');
        expect($respuesta->getContent())->toMatch('#action="[^"]*/planes/'.$plan->id_plan.'"#');
        expect($plan->fresh()->nombre_plan)->toBe('Original');
    });

    it('el 422 no deja los errores en la sesión para la página siguiente', function () {
        $this->withHeaders(($this->dialogo)('/planes/create'))->post(route('planes.store'), ['nombre_plan' => '']);

        // La petición siguiente es la página normal (sin la cabecera).
        $this->withoutHeader('X-Dialogo')->get(route('planes.create'))->assertOk()->assertDontSee('Revisá')->assertDontSee('El nombre del plan es obligatorio.');
    });

    it('sin la cabecera, la validación fallida redirige con errores, como siempre', function () {
        $this->from(route('planes.create'))->post(route('planes.store'), ['nombre_plan' => ''])
            ->assertRedirect(route('planes.create'))
            ->assertSessionHasErrors('nombre_plan');
    });
});

describe('la cabecera no es de confianza', function () {
    it('una ruta que no es del mismo controlador no se ejecuta: cae a la redirección de siempre', function (string $ruta) {
        $this->withHeaders(($this->dialogo)($ruta))->from(route('planes.create'))
            ->post(route('planes.store'), ['nombre_plan' => ''])
            ->assertRedirect()
            ->assertSessionHasErrors('nombre_plan');
    })->with([
        'otra entidad' => ['/organizaciones/create'],
        'un listado del mismo controlador' => ['/planes'],
        'otro servidor' => ['//ejemplo.com/planes/create'],
        'con esquema' => ['http://ejemplo.com/planes/create'],
        'sin barra' => ['planes/create'],
        'una ruta que no existe' => ['/planes/create/no-existe'],
        'solo POST' => ['/planes/papelera/no'],
    ]);
});

describe('el middleware de la ruta de la pantalla', function () {
    /*
     * La pantalla del 422 se ejecuta sin volver a pasar por el middleware de su ruta (ya pasó el de la petición en curso).
     * Por eso solo se acepta una ruta con EXACTAMENTE el mismo middleware que la que recibió el envío; si no, un valor
     * falso en la cabecera serviría para ejecutar la acción de una ruta sin su middleware. Hoy ninguna ruta de planes
     * difiere de las demás, así que se registran dos rutas de prueba que comparten controlador y no el middleware.
     */
    it('no ejecuta la pantalla de una ruta con otro middleware, aunque sea del mismo controlador', function () {
        Route::middleware('web')->get('/prueba-dialogo/pantalla', [PlanController::class, 'create']);
        Route::middleware(['web', 'auth'])->post('/prueba-dialogo/enviar', [PlanController::class, 'store']);

        $this->withHeaders(($this->dialogo)('/prueba-dialogo/pantalla'))->from('/prueba-dialogo/pantalla')
            ->post('/prueba-dialogo/enviar', ['nombre_plan' => ''])
            ->assertRedirect('/prueba-dialogo/pantalla')
            ->assertSessionHasErrors('nombre_plan');
    });

    it('la misma pareja de rutas con el mismo middleware sí se dibuja (la prueba anterior falla por el middleware, no por otra cosa)', function () {
        Route::middleware(['web', 'auth'])->get('/prueba-dialogo/pantalla', [PlanController::class, 'create']);
        Route::middleware(['web', 'auth'])->post('/prueba-dialogo/enviar', [PlanController::class, 'store']);

        $this->withHeaders(($this->dialogo)('/prueba-dialogo/pantalla'))
            ->post('/prueba-dialogo/enviar', ['nombre_plan' => ''])
            ->assertStatus(422)
            ->assertSee('data-dialogo-contenido', false);
    });
});

describe('lo que el JS da por hecho (el JS no tiene prueba automática: esto fija su contrato estático)', function () {
    it('los enlaces del listado que abren el formulario llevan data-dialogo y un href real', function () {
        $plan = Plan::factory()->create();

        $html = $this->get(route('planes.index'))->assertOk()->getContent();

        expect($html)->toContain('href="'.route('planes.create').'" class="btn btn-primary" data-dialogo')
            ->and($html)->toContain('href="'.route('planes.edit', $plan).'" class="btn-link" data-dialogo');
    });

    it('el JS del diálogo se inicia antes que el del listado: su popstate tiene que correr primero', function () {
        $app = file_get_contents(resource_path('js/app.js'));

        expect($app)->toContain("from './dialogo'")
            ->and(strpos($app, 'iniciarDialogo();'))->toBeLessThan(strpos($app, "querySelectorAll('[data-list-form]')"));
    });

    it('el JS de isc305 no se tocó: el diálogo vive en su propio archivo', function () {
        expect(file_get_contents(resource_path('js/listado-dinamico.js')))->not->toContain('dialogo');
    });

    it('el clic en el fondo no cierra el diálogo: el manejador de clics no compara el destino con el propio <dialog>', function () {
        $js = file_get_contents(resource_path('js/dialogo.js'));
        preg_match('#function alHacerClic\(.*?\n\}\n#s', $js, $manejador);

        // Cerrar por clic en el fondo se escribe comparando el destino del clic con el <dialog> o midiendo su caja.
        expect($manejador)->not->toBeEmpty()
            ->and($manejador[0])->not->toMatch('#target\s*===?\s*dialogo#')
            ->and($js)->not->toContain('getBoundingClientRect');
    });

    it('el fragmento lleva lo que el JS busca: título enlazado, contenido, botón de cancelar y formulario', function () {
        $html = $this->withHeaders(['X-Dialogo' => '/planes/create'])->get(route('planes.create'))->getContent();

        expect($html)->toContain('id="dialogo-titulo"')->and($html)->toContain('data-dialogo-contenido')
            ->and($html)->toContain('data-dialogo-cerrar')->and($html)->toContain('<form method="POST"');
    });

    it('el CSS define el diálogo con su propio ancho, centrado y con scroll interno', function () {
        $css = file_get_contents(resource_path('css/app.css'));
        preg_match('#\.dialogo\s*\{(.*?)\n  \}#s', $css, $regla);

        expect($regla)->not->toBeEmpty()
            ->and($regla[1])->toContain('m-auto')->and($regla[1])->toContain('overflow-y-auto')
            ->and($regla[1])->toContain('backdrop:bg-ink/40')->and($regla[1])->toContain('var(--container-form)')
            ->and($regla[1])->toContain('max-height');
    });
});
