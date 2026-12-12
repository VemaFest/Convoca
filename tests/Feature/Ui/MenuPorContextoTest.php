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

describe('el armazón del layout', function () {
    it('el aviso va dentro de la columna de contenido, después del riel, no sobre él', function () {
        entrarALaOrganizacion();

        $html = $this->get(route('inicio'))->getContent();
        $riel = strpos($html, '<aside');
        $finDelRiel = strpos($html, '</aside>');
        $columna = strpos($html, 'flex min-w-0 flex-1 flex-col gap-4');
        $aviso = strpos($html, 'data-actuando-como');
        $contenido = strpos($html, '<main id="contenido"');

        expect($riel)->not->toBeFalse()
            ->and($finDelRiel)->toBeGreaterThan($riel)
            ->and($columna)->toBeGreaterThan($finDelRiel)  // la columna empieza después del riel
            ->and($aviso)->toBeGreaterThan($columna)       // el aviso está dentro de la columna
            ->and($aviso)->toBeLessThan($contenido);       // y arriba del contenido
    });

    it('el aviso queda pegado al tope de su columna, con fondo opaco', function () {
        entrarALaOrganizacion();

        expect($this->get(route('inicio'))->getContent())->toMatch('#class="alert alert-warning alert-pegado[^"]*"[^>]*data-actuando-como#');
    });

    it('la columna de contenido ocupa todo el ancho que deja el riel: sin tope y sin centrado', function () {
        $html = $this->get(route('inicio'))->getContent();

        expect($html)->toContain('<div class="flex min-w-0 flex-1 flex-col gap-4">')
            ->and($html)->not->toContain('max-w-shell')
            ->and($html)->not->toContain('max-w-page')
            ->and($html)->not->toContain('mx-auto');
    });

    it('el armazón ocupa todo el ancho: ya no está centrado con ancho máximo', function () {
        $html = $this->get(route('inicio'))->getContent();

        expect($html)->not->toContain('mx-auto flex max-w-shell')
            ->and($html)->toContain('<div class="flex flex-col gap-4 p-4 lg:flex-row">');
    });
});

describe('la tarjeta del formulario y del detalle', function () {
    /*
     * Moldes F1, F2 y D1: la tarjeta mide lo que mide su contenido (`max-w-form`, el mismo tope de la rejilla de campos) y
     * se queda a la izquierda, con su encabezado. Si llenara la columna, a 1920 px quedaría un vacío blanco dentro de la
     * tarjeta, que no se lee como margen sino como error. Nunca se centra (`mx-auto`) ni usa `max-w-xl`. Los listados sí
     * llenan la columna. Los diálogos de confirmación (`max-w-md`) y el inicio de sesión (`auth/`) no son estos moldes.
     */
    it('toda tarjeta de formulario o detalle lleva max-w-form y ninguna se centra', function () {
        $mal = [];
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path('views'))) as $archivo) {
            $ruta = str_replace('\\', '/', $archivo->getPathname());
            if (! str_ends_with($ruta, '.blade.php') || str_contains($ruta, '/auth/') || str_contains($ruta, '/vendor/') || str_ends_with($ruta, 'welcome.blade.php')) {
                continue;
            }
            foreach (file($archivo->getPathname()) as $n => $linea) {
                $esTarjeta = str_contains($linea, 'class="card card-body');
                $esFormularioODetalle = str_contains($linea, '<form') || str_contains($linea, 'max-w-form');
                if ($esTarjeta && $esFormularioODetalle && (preg_match('#\\bmx-auto\\b|\\bmax-w-xl\\b#', $linea) || ! str_contains($linea, 'max-w-form'))) {
                    $mal[] = basename(dirname($ruta)).'/'.basename($ruta).':'.($n + 1);
                }
            }
        }

        expect($mal)->toBe([]);
    });

    it('la tarjeta mide lo de la rejilla y los campos van dentro, en las pantallas renderizadas', function (string $ruta, array $parametros) {
        $this->actingAs($this->superadmin);
        if (str_starts_with($ruta, 'usuarios')) {
            entrarALaOrganizacion();
        }
        $html = $this->get(route($ruta, $parametros))->assertOk()->getContent();

        expect($html)->toMatch('#<form[^>]*class="card card-body w-full max-w-form"#')
            ->and($html)->toContain('class="field-grid"');
    })->with([
        'plan nuevo' => ['planes.create', []],
        'organización nueva' => ['organizaciones.create', []],
        'usuario nuevo' => ['usuarios.create', []],
        'mi contraseña' => ['perfil.password', []],
    ]);

    it('el detalle del plan (D1) mide lo de la rejilla y sus datos van dentro', function () {
        $plan = Plan::factory()->create();
        $this->actingAs($this->superadmin);

        $html = $this->get(route('planes.show', $plan))->assertOk()->getContent();

        expect($html)->toContain('<section class="card card-body max-w-form" aria-labelledby="datos-plan">')
            ->and($html)->toContain('<dl class="field-grid">');
    });

    /*
     * Las dos restricciones técnicas de la rejilla, fijadas en la fuente del CSS: en teléfono es UNA columna (las dos
     * columnas solo desde `sm`) y a pantalla muy ancha tiene su propio tope. Sin el tope, dos columnas sobre una tarjeta
     * de 2400 px medirían 1200 px cada campo; sin el prefijo `sm:`, a 375 px quedan dos campos apretados.
     */
    it('la rejilla es de una columna en teléfono y tiene su propio tope de ancho', function () {
        $css = file_get_contents(resource_path('css/app.css'));
        preg_match('#\.field-grid\s*\{\s*@apply ([^;]+);#', $css, $regla);

        expect($regla)->not->toBeEmpty();
        $utilidades = preg_split('#\s+#', trim($regla[1]));
        expect($utilidades)->toContain('max-w-form')
            ->and($utilidades)->toContain('sm:grid-cols-2')
            ->and($utilidades)->not->toContain('grid-cols-2');
    });

    it('un campo que empieza fila nueva y uno de dos columnas se declaran como utilidades de la rejilla', function () {
        $css = file_get_contents(resource_path('css/app.css'));

        expect($css)->toMatch('#\.field-row\s*\{\s*@apply sm:col-start-1;#')
            ->and($css)->toMatch('#\.field-wide\s*\{\s*@apply sm:col-span-2;#');
    });
});

describe('entrar y salir', function () {
    it('entrar no muestra mensaje: el aviso permanente ya confirma que se está actuando', function () {
        $this->followingRedirects()->post(route('inquilino.entrar', $this->org))
            ->assertOk()
            ->assertSee('data-actuando-como', false)
            ->assertDontSee('Ahora actuás');
    });

    it('entrar vuelve al inicio sin dejar nada en la sesión para mostrar', function () {
        $this->post(route('inquilino.entrar', $this->org))->assertRedirect(route('inicio'))->assertSessionMissing('ok');
    });

    it('salir sí conserva su mensaje: ya no queda aviso que confirme la acción', function () {
        entrarALaOrganizacion();

        $this->followingRedirects()->post(route('inquilino.salir'))
            ->assertOk()
            ->assertSee('Saliste de la organización.')
            ->assertDontSee('data-actuando-como', false);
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

describe('el campo de archivo', function () {
    it('es un input type="file" real con la clase .input-file, no el control nativo sin estilo', function () {
        $this->actingAs($this->superadmin);
        $html = $this->get(route('organizaciones.create'))->assertOk()->getContent();

        expect($html)->toMatch('#<input id="logo" name="logo" type="file" class="input-file"#');
    });

    /*
     * La clase solo existe si el CSS la define con la variante `file:` (el botón nativo) y la altura táctil; si alguien
     * la borra del CSS, la vista sigue diciendo `input-file` pero el control vuelve a verse nativo, en silencio.
     */
    it('el CSS define el botón del archivo y la altura táctil', function () {
        $css = file_get_contents(resource_path('css/app.css'));
        preg_match('#\.input-file\s*\{\s*@apply ([^;]+);#', $css, $regla);

        expect($regla)->not->toBeEmpty();
        $utilidades = preg_split('#\s+#', trim($regla[1]));
        expect($utilidades)->toContain('min-h-control')
            ->and($utilidades)->toContain('file:h-control')
            ->and($utilidades)->toContain('file:bg-surface-sunken');
    });
});
