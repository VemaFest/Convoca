<?php

use App\Enums\Rol;
use App\Models\Organizacion;
use App\Models\Plan;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Laravel\Sanctum\Sanctum;

/**
 * RF-MT-15. Al actuar dentro de una organización el menú cambia de contexto, y el aviso permanente
 * está en todas las pantallas. Cambia el MENÚ, no la AUTORIDAD: el Superadministrador sigue pudiendo
 * abrir una ruta de plataforma mientras actúa. Si alguien «arregla» esa ruta a 403 creyendo que es una
 * fuga, la prueba de ese caso cae.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->superadmin);
    $this->org = Organizacion::factory()->create(['nombre_organizacion' => 'Iglesia Central']);
    $this->plan = Plan::factory()->create();
    $this->admin = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();
});

/** Enlaces del menú: el href exacto, entre comillas, para no confundirlo con un texto o un enlace interno. */
function enlace(string $ruta): string
{
    return 'href="'.route($ruta).'"';
}

function entrarALaOrganizacion(): void
{
    test()->post(route('inquilino.entrar', test()->org))->assertRedirect();
}

describe('el menú', function () {
    it('en la plataforma ofrece Planes y Organizaciones, y no Usuarios (no hay organización de la que listarlos)', function () {
        $this->get(route('inicio'))->assertOk()
            ->assertSee(enlace('planes.index'), false)
            ->assertSee(enlace('organizaciones.index'), false)
            ->assertDontSee(enlace('usuarios.index'), false);
    });

    it('al actuar dentro de una organización oculta Planes y Organizaciones y ofrece las de esa organización', function () {
        entrarALaOrganizacion();

        $this->get(route('inicio'))->assertOk()
            ->assertDontSee(enlace('planes.index'), false)
            ->assertDontSee(enlace('organizaciones.index'), false)
            ->assertSee(enlace('usuarios.index'), false);
    });

    it('al actuar, el riel y el menú móvil llevan el nombre de la organización, no el de la plataforma', function () {
        entrarALaOrganizacion();

        $html = $this->get(route('inicio'))->getContent();

        expect(substr_count($html, 'Iglesia Central'))->toBeGreaterThanOrEqual(3); // aviso + riel + menú móvil
        expect($html)->toMatch('#class="rail-org">\s*Iglesia Central#');
    });

    it('al salir, el menú vuelve al de la plataforma', function () {
        entrarALaOrganizacion();
        $this->post(route('inquilino.salir'));

        $this->get(route('inicio'))
            ->assertSee(enlace('planes.index'), false)
            ->assertSee(enlace('organizaciones.index'), false)
            ->assertDontSee(enlace('usuarios.index'), false);
    });

    it('un Administrador de organización ve las secciones de su organización y nunca las de la plataforma', function () {
        $this->actingAs($this->admin)->get(route('inicio'))->assertOk()
            ->assertSee(enlace('usuarios.index'), false)
            ->assertDontSee(enlace('planes.index'), false)
            ->assertDontSee(enlace('organizaciones.index'), false);
    });

    it('un Organizador no ve Usuarios ni las secciones de la plataforma', function () {
        $organizador = User::factory()->deOrganizacion($this->org)->conRol(Rol::Organizador)->create();

        $this->actingAs($organizador)->get(route('inicio'))->assertOk()
            ->assertDontSee(enlace('usuarios.index'), false)
            ->assertDontSee(enlace('planes.index'), false);
    });
});

describe('el aviso permanente', function () {
    it('está en el layout: aparece en todas las pantallas, no solo en el panel', function (string $ruta) {
        entrarALaOrganizacion();

        $this->get(route($ruta))->assertOk()
            ->assertSee('data-actuando-como', false)
            ->assertSee('Estás actuando como «Iglesia Central».')
            ->assertSee('Salir de esta organización');
    })->with(['inicio', 'usuarios.index', 'usuarios.create', 'perfil.password', 'planes.index', 'organizaciones.index']);

    it('no aparece fuera de una organización, ni para el Superadministrador en la plataforma ni para un usuario de organización', function () {
        $this->get(route('inicio'))->assertDontSee('data-actuando-como', false);
        $this->actingAs($this->admin)->get(route('inicio'))->assertDontSee('data-actuando-como', false);
        $this->actingAs($this->admin)->get(route('usuarios.index'))->assertDontSee('data-actuando-como', false);
    });

    it('desaparece al salir', function () {
        entrarALaOrganizacion();
        $this->post(route('inquilino.salir'));

        $this->get(route('inicio'))->assertDontSee('data-actuando-como', false);
    });
});

describe('salir', function () {
    it('vuelve al listado de organizaciones, no a la página donde estaba', function () {
        entrarALaOrganizacion();

        $this->from(route('usuarios.index'))->post(route('inquilino.salir'))
            ->assertRedirect(route('organizaciones.index'));
    });

    it('vuelve al listado aunque venga de cualquier otra pantalla', function (string $ruta) {
        entrarALaOrganizacion();

        $this->from(route($ruta))->post(route('inquilino.salir'))->assertRedirect(route('organizaciones.index'));
    })->with(['inicio', 'usuarios.create', 'perfil.password']);

    it('deja de actuar: las pantallas con dueño piden entrar a una organización otra vez', function () {
        entrarALaOrganizacion();
        $this->post(route('inquilino.salir'));

        $this->get(route('usuarios.index'))->assertRedirect(route('organizaciones.index'));
    });
});

describe('cambia el menú, no la autoridad', function () {
    it('la ruta de un plan sigue respondiendo 200 al Superadministrador mientras actúa dentro de una organización', function () {
        entrarALaOrganizacion();

        $this->get(route('planes.index'))->assertOk();
        $this->get(route('planes.show', $this->plan))->assertOk();
        $this->get(route('planes.edit', $this->plan))->assertOk();
        $this->get(route('planes.create'))->assertOk();
    });

    it('las rutas de organizaciones también', function () {
        entrarALaOrganizacion();

        $this->get(route('organizaciones.index'))->assertOk();
        $this->get(route('organizaciones.edit', $this->org))->assertOk();
    });

    it('y puede cambiar un plan mientras actúa: no es solo lectura', function () {
        entrarALaOrganizacion();

        $this->put(route('planes.update', $this->plan), [
            'nombre_plan' => 'Renombrado desde dentro',
            'max_eventos' => $this->plan->max_eventos,
            'max_participantes' => $this->plan->max_participantes,
            'incluye_gafetes' => $this->plan->incluye_gafetes ? 1 : 0,
            'incluye_informes' => $this->plan->incluye_informes ? 1 : 0,
        ])->assertRedirect()->assertSessionHasNoErrors();

        expect($this->plan->fresh()->nombre_plan)->toBe('Renombrado desde dentro');
    });

    it('la API de planes también responde mientras la web actúa en una organización', function () {
        entrarALaOrganizacion();

        // En la API no hay sesión desde la que actuar: la ruta de plataforma no depende del contexto.
        Sanctum::actingAs($this->superadmin);
        $this->getJson('/api/planes')->assertOk();
    });

    it('al Administrador de una organización la ruta de plataforma le sigue respondiendo 403', function () {
        $this->actingAs($this->admin)->get(route('planes.index'))->assertForbidden();
        $this->actingAs($this->admin)->get(route('organizaciones.index'))->assertForbidden();
    });
});
