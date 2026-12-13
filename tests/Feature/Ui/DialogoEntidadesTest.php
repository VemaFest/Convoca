<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\Plan;
use App\Models\PlanTarifa;
use App\Models\TipoEvento;
use App\Models\User;
use Database\Factories\ParticipanteFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Storage;

/**
 * El diálogo en todas las entidades que lo usan. El patrón y su razón están en DialogoTest (planes, la entidad modelo);
 * acá se comprueba que cada entidad cumple el MISMO contrato del servidor: el fragmento con la cabecera, el 422 con el
 * fragmento ya dibujado, y el 204 con su mensaje. El JS no tiene prueba automática.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    Storage::fake('public');
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->superadmin);
    $this->org = Organizacion::factory()->create();
    $this->adminOrg = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->plan = Plan::factory()->create();
    PlanTarifa::factory()->modalidad(2)->create(['id_plan' => $this->plan->id_plan]);
    PlanTarifa::factory()->modalidad(3)->create(); // otro plan: deja la modalidad 3 en el catálogo, libre para el plan de la prueba
    auth()->logout();
});

/**
 * El evento necesita un tipo de la organización y el estado Borrador en el catálogo, que la suite no siembra.
 *
 * @return array<string, mixed>
 */
function datosDeEventoParaDialogo(): array
{
    if (! EstadoEvento::whereKey(EstadoEvento::BORRADOR)->exists()) {
        (new EstadoEvento)->forceFill(['id_estado_evento' => EstadoEvento::BORRADOR, 'nombre_estado_evento' => 'Borrador'])->save();
    }

    return [
        'nombre_evento' => 'Retiro', 'id_tipo_evento' => TipoEvento::factory()->deOrganizacion(test()->org)->create()->getKey(),
        'fecha_inicio' => '2027-03-10T08:00', 'fecha_fin' => '2027-03-10T12:00', 'costo' => '0',
    ];
}

/** Un único participante de la organización por prueba. */
function participanteParaDialogo(): Participante
{
    return Participante::first() ?? Participante::factory()->deOrganizacion(test()->org)->create();
}

/** Un único evento de la organización por prueba, con las fechas que usa el caso de actividades. */
function eventoParaDialogo(): Evento
{
    datosDeEventoParaDialogo();

    return Evento::first() ?? Evento::factory()->deOrganizacion(test()->org)->create(['fecha_inicio' => '2027-03-10 08:00', 'fecha_fin' => '2027-03-10 18:00']);
}

/**
 * Cada caso: quién entra, la pantalla de crear, qué se envía vacío (falla) y qué se envía bien (guarda).
 *
 * @return array<string, array<string, mixed>>
 */
function entidadesConDialogo(): array
{
    return [
        'tipos de evento' => [[
            'actor' => 'admin',
            'pantalla' => fn () => route('tipos-evento.create'),
            'envio' => fn () => route('tipos-evento.store'),
            'vacio' => ['nombre_tipo_evento' => ''],
            'bien' => ['nombre_tipo_evento' => 'Retiro'],
            'error' => 'El campo nombre del tipo de evento es obligatorio.',
            'titulo' => 'Nuevo tipo de evento',
            'mensaje' => 'creado',
        ]],
        'participantes' => [[
            'actor' => 'admin',
            'pantalla' => fn () => route('participantes.create'),
            'envio' => fn () => route('participantes.store'),
            'vacio' => ['nombres' => ''],
            'bien' => fn () => ['nombres' => 'Ana', 'apellidos' => 'Paz', 'id_sexo' => ParticipanteFactory::asegurarSexo(1)],
            'error' => 'El campo nombres es obligatorio.',
            'titulo' => 'Nuevo participante',
            'mensaje' => 'registrado',
        ]],
        'contactos' => [[
            'actor' => 'admin',
            'pantalla' => fn () => route('participantes.contactos.create', participanteParaDialogo()),
            'envio' => fn () => route('participantes.contactos.store', participanteParaDialogo()),
            'vacio' => ['nombre_contacto' => ''],
            'bien' => ['nombre_contacto' => 'Rosa Paz', 'telefono' => '9999-0000'],
            'error' => 'El campo nombre del contacto es obligatorio.',
            'titulo' => 'Nuevo contacto',
            'mensaje' => 'agregado',
        ]],
        'actividades' => [[
            'actor' => 'admin',
            'pantalla' => fn () => route('eventos.actividades.create', eventoParaDialogo()),
            'envio' => fn () => route('eventos.actividades.store', eventoParaDialogo()),
            'vacio' => ['titulo' => ''],
            'bien' => ['titulo' => 'Apertura', 'fecha_hora_inicio' => '2027-03-10T08:00', 'fecha_hora_fin' => '2027-03-10T09:00'],
            'error' => 'El campo título es obligatorio.',
            'titulo' => 'Nueva actividad',
            'mensaje' => 'agregada',
        ]],
        'eventos' => [[
            'actor' => 'admin',
            'pantalla' => fn () => route('eventos.create'),
            'envio' => fn () => route('eventos.store'),
            'vacio' => ['nombre_evento' => ''],
            'bien' => fn () => datosDeEventoParaDialogo(),
            'error' => 'El campo nombre del evento es obligatorio.',
            'titulo' => 'Nuevo evento',
            'mensaje' => 'creado',
        ]],
        'sedes' => [[
            'actor' => 'admin',
            'pantalla' => fn () => route('sedes.create'),
            'envio' => fn () => route('sedes.store'),
            'vacio' => ['nombre_sede' => ''],
            'bien' => ['nombre_sede' => 'Auditorio'],
            'error' => 'El campo nombre de la sede es obligatorio.',
            'titulo' => 'Nueva sede',
            'mensaje' => 'creada',
        ]],
        'usuarios' => [[
            'actor' => 'admin',
            'pantalla' => fn () => route('usuarios.create'),
            'envio' => fn () => route('usuarios.store'),
            'vacio' => ['name' => '', 'username' => ''],
            'bien' => ['name' => 'Nuevo Usuario', 'username' => 'nuevo.usuario', 'password' => 'clave-segura-1', 'password_confirmation' => 'clave-segura-1', 'roles' => [Rol::Organizador->value]],
            'error' => 'Revisá',
            'titulo' => 'Nuevo usuario',
            'mensaje' => 'creado',
        ]],
        'tarifas' => [[
            'actor' => 'super',
            'pantalla' => fn () => route('planes.tarifas.create', test()->plan),
            'envio' => fn () => route('planes.tarifas.store', test()->plan),
            'vacio' => ['id_modalidad' => ''],
            'bien' => ['id_modalidad' => '3', 'precio' => '49.90'],
            'error' => 'Revisá',
            'titulo' => 'Nueva tarifa',
            'mensaje' => 'agregada',
        ]],
        'organizaciones' => [[
            'actor' => 'super',
            'pantalla' => fn () => route('organizaciones.create'),
            'envio' => fn () => route('organizaciones.store'),
            'vacio' => ['nombre_organizacion' => ''],
            'bien' => fn () => [
                'nombre_organizacion' => 'Iglesia Central', 'slug' => 'iglesia-central', 'id_plan' => test()->plan->id_plan, 'id_modalidad' => '2',
                'activa' => '1', 'admin_name' => 'Ana Admin', 'admin_username' => 'ana.admin',
            ],
            'error' => 'El campo nombre de la organización es obligatorio.',
            'titulo' => 'Nueva organización',
            'mensaje' => 'creada',
            // El éxito trae el panel de credenciales (RN-32), no un 204 ni una redirección: se prueba en OrganizacionCredencialesTest.
            'panel' => true,
        ]],
    ];
}

/** Las que responden el éxito de la forma común: 204 en el diálogo, redirección sin él. */
function entidadesQueRedirigen(): array
{
    return array_filter(entidadesConDialogo(), fn (array $caso) => ! ($caso[0]['panel'] ?? false));
}

function entrarComo(string $actor): void
{
    test()->actingAs($actor === 'admin' ? test()->adminOrg : test()->superadmin);
}

test('la pantalla de crear es el fragmento con la cabecera y la página completa sin ella', function (array $e) {
    entrarComo($e['actor']);
    $pantalla = $e['pantalla']();
    $ruta = parse_url($pantalla, PHP_URL_PATH);

    $this->withHeaders(['X-Dialogo' => $ruta])->get($pantalla)
        ->assertOk()
        ->assertSee('data-dialogo-contenido', false)
        ->assertSee('<h2 id="dialogo-titulo" class="text-xl font-bold">'.$e['titulo'].'</h2>', false)
        ->assertSee('data-dialogo-cerrar', false)
        ->assertDontSee('<html', false)
        ->assertDontSee('<h1', false);

    $this->withoutHeader('X-Dialogo')->get($pantalla)->assertOk()->assertSee('<main id="contenido">', false)->assertDontSee('data-dialogo-contenido', false);
})->with(fn () => entidadesConDialogo());

test('enviar vacío devuelve 422 con el mismo fragmento ya dibujado y sin guardar nada', function (array $e) {
    entrarComo($e['actor']);
    $ruta = parse_url($e['pantalla'](), PHP_URL_PATH);

    $this->withHeaders(['X-Dialogo' => $ruta])->post($e['envio'](), $e['vacio'])
        ->assertStatus(422)
        ->assertSee('data-dialogo-contenido', false)
        ->assertSee($e['error'])
        ->assertSee('aria-invalid="true"', false)
        ->assertDontSee('<html', false);
})->with(fn () => entidadesConDialogo());

test('enviar bien responde 204 con el mensaje en la cabecera y sin dejar el flash para la página siguiente', function (array $e) {
    entrarComo($e['actor']);
    $ruta = parse_url($e['pantalla'](), PHP_URL_PATH);
    $datos = $e['bien'] instanceof Closure ? ($e['bien'])() : $e['bien'];

    $respuesta = $this->withHeaders(['X-Dialogo' => $ruta])->post($e['envio'](), $datos);

    $respuesta->assertNoContent()->assertSessionMissing('ok')->assertHeader('X-Dialogo-Tipo', 'ok');
    expect(rawurldecode($respuesta->headers->get('X-Dialogo-Mensaje')))->toContain($e['mensaje']);
})->with(fn () => entidadesQueRedirigen());

test('sin la cabecera cada entidad sigue redirigiendo con su mensaje flash', function (array $e) {
    entrarComo($e['actor']);
    $datos = $e['bien'] instanceof Closure ? ($e['bien'])() : $e['bien'];

    $this->post($e['envio'](), $datos)->assertRedirect()->assertSessionHas('ok');
})->with(fn () => entidadesQueRedirigen());

describe('editar y restablecer contraseña', function () {
    it('el tipo de evento se edita en el diálogo: fragmento con su valor, 422 con el valor escrito, 204 al guardar', function () {
        $this->actingAs($this->superadmin);
        $tipo = TipoEvento::factory()->deOrganizacion($this->org)->create(['nombre_tipo_evento' => 'Retiro']);
        $this->actingAs($this->adminOrg);
        $ruta = '/configuracion/tipos-evento/'.$tipo->id_tipo_evento.'/edit';

        $this->withHeaders(['X-Dialogo' => $ruta])->get(route('tipos-evento.edit', $tipo))->assertOk()->assertSee('value="Retiro"', false)->assertSee('Editar tipo de evento');
        $this->withHeaders(['X-Dialogo' => $ruta])->put(route('tipos-evento.update', $tipo), ['nombre_tipo_evento' => ''])->assertStatus(422)->assertSee('El campo nombre del tipo de evento es obligatorio.');
        $this->withHeaders(['X-Dialogo' => $ruta])->put(route('tipos-evento.update', $tipo), ['nombre_tipo_evento' => 'Congreso'])->assertNoContent();
        expect($tipo->fresh()->nombre_tipo_evento)->toBe('Congreso');
    });

    it('la tarifa se edita en el diálogo con el nombre del plan como subtítulo', function () {
        $tarifa = $this->plan->tarifas()->firstOrFail();
        $this->actingAs($this->superadmin);
        $ruta = '/planes/'.$this->plan->id_plan.'/tarifas/'.$tarifa->id_tarifa.'/edit';

        $this->withHeaders(['X-Dialogo' => $ruta])->get(route('planes.tarifas.edit', [$this->plan, $tarifa]))
            ->assertOk()->assertSee('Editar tarifa')->assertSee('Plan «'.$this->plan->nombre_plan.'».');
        $this->withHeaders(['X-Dialogo' => $ruta])->put(route('planes.tarifas.update', [$this->plan, $tarifa]), ['precio' => '-5'])
            ->assertStatus(422)->assertSee('Revisá');
        $this->withHeaders(['X-Dialogo' => $ruta])->put(route('planes.tarifas.update', [$this->plan, $tarifa]), ['precio' => '12.50'])->assertNoContent();
    });

    it('la organización se edita en el diálogo y conserva su enctype multipart (el logo viaja)', function () {
        $this->actingAs($this->superadmin);
        $ruta = '/organizaciones/'.$this->org->id_organizacion.'/edit';

        $this->withHeaders(['X-Dialogo' => $ruta])->get(route('organizaciones.edit', $this->org))
            ->assertOk()->assertSee('enctype="multipart/form-data"', false)->assertSee('type="file"', false)->assertSee('class="input-file"', false);
        $this->withHeaders(['X-Dialogo' => $ruta])->put(route('organizaciones.update', $this->org), ['nombre_organizacion' => ''])
            ->assertStatus(422)->assertSee('enctype="multipart/form-data"', false);
    });

    it('restablecer la contraseña de un usuario es una pantalla de diálogo: 422 si no coinciden, 204 al guardar', function () {
        $this->actingAs($this->superadmin);
        $usuario = User::factory()->deOrganizacion($this->org)->conRol(Rol::Organizador)->create();
        $this->actingAs($this->adminOrg);
        $ruta = '/usuarios/'.$usuario->id.'/password';

        $this->withHeaders(['X-Dialogo' => $ruta])->get(route('usuarios.password', $usuario))
            ->assertOk()->assertSee('Restablecer la contraseña de «'.$usuario->name.'»')->assertDontSee('<h1', false);
        $this->withHeaders(['X-Dialogo' => $ruta])->patch(route('usuarios.restablecer', $usuario), ['password' => 'clave-segura-1', 'password_confirmation' => 'otra'])
            ->assertStatus(422)->assertSee('Revisá');
        $this->withHeaders(['X-Dialogo' => $ruta])->patch(route('usuarios.restablecer', $usuario), ['password' => 'clave-segura-1', 'password_confirmation' => 'clave-segura-1'])->assertNoContent();
    });

    it('el usuario se edita en el diálogo: fragmento con su nombre, 422 con errores, 204 al guardar', function () {
        $this->actingAs($this->superadmin);
        $usuario = User::factory()->deOrganizacion($this->org)->conRol(Rol::Organizador)->create(['name' => 'Olga Organizadora']);
        $this->actingAs($this->adminOrg);
        $ruta = '/usuarios/'.$usuario->id.'/edit';

        $this->withHeaders(['X-Dialogo' => $ruta])->get(route('usuarios.edit', $usuario))
            ->assertOk()->assertSee('value="Olga Organizadora"', false)->assertSee('Editar usuario')->assertDontSee('<h1', false);
        $this->withHeaders(['X-Dialogo' => $ruta])->put(route('usuarios.update', $usuario), ['name' => '', 'roles' => [Rol::Organizador->value]])
            ->assertStatus(422)->assertSee('Revisá');
        $this->withHeaders(['X-Dialogo' => $ruta])->put(route('usuarios.update', $usuario), ['name' => 'Olga Renombrada', 'roles' => [Rol::Organizador->value]])->assertNoContent();
        expect($usuario->fresh()->name)->toBe('Olga Renombrada');
    });

    it('un usuario de otra organización no se abre en el diálogo: el aislamiento es el de siempre', function () {
        $this->actingAs($this->superadmin);
        $otra = Organizacion::factory()->create();
        $ajeno = User::factory()->deOrganizacion($otra)->conRol(Rol::Organizador)->create();
        $this->actingAs($this->adminOrg);

        $this->withHeaders(['X-Dialogo' => '/usuarios/'.$ajeno->id.'/edit'])->get(route('usuarios.edit', $ajeno))->assertNotFound();
        $this->withHeaders(['X-Dialogo' => '/usuarios/'.$ajeno->id.'/edit'])->put(route('usuarios.update', $ajeno), ['name' => 'X', 'roles' => [Rol::Organizador->value]])->assertNotFound();
    });
});

describe('el diálogo sobre la pestaña Tarifas de un plan', function () {
    /*
     * Nueva tarifa y Editar viven dentro del detalle del plan (planes/show, pestaña Tarifas). El diálogo se abre sobre esa
     * página, y al guardar refresca la región del listado ANIDADO de la pestaña, no una de nivel superior. El refresco lo
     * hace el listado de isc305 (su `popstate` vuelve a pedir la URL actual), así que sale solo siempre que la página
     * tenga UNA región de listado: eso es lo que se fija acá. Que el refresco ocurra de verdad lo comprueba Victor a mano.
     */
    it('la pestaña tiene una sola región de listado, enlazada a su formulario, y sus enlaces abren el diálogo', function () {
        $tarifa = $this->plan->tarifas()->firstOrFail();
        $this->actingAs($this->superadmin);

        $html = $this->get(route('planes.tarifas.index', $this->plan))->assertOk()->getContent();

        expect(substr_count($html, 'data-list-form'))->toBe(1)
            ->and(substr_count($html, 'data-list-region'))->toBe(1)
            ->and(substr_count($html, 'data-list-status'))->toBe(1)
            ->and($html)->toMatch('#data-region="([^"]+)"#')
            ->and($html)->toContain('/planes/'.$this->plan->id_plan.'/tarifas/create" class="btn btn-primary" data-dialogo')
            ->and($html)->toContain('/planes/'.$this->plan->id_plan.'/tarifas/'.$tarifa->id_tarifa.'/edit" class="btn-link" data-dialogo');
        preg_match('#data-region="([^"]+)"#', $html, $region);
        expect($html)->toContain('id="'.$region[1].'"');
    });

    it('el detalle del plan sigue siendo una página: su enlace Editar no abre diálogo, su Eliminar sí', function () {
        $this->actingAs($this->superadmin);

        $html = $this->get(route('planes.show', $this->plan))->getContent();

        expect($html)->not->toContain('/edit" class="btn btn-secondary" data-dialogo')
            ->and($html)->toContain('/eliminar" class="btn btn-secondary" data-dialogo'); // lo que entra en diálogo son las confirmaciones
    });

    it('un plan con una tarifa en cada modalidad muestra el aviso en el diálogo, con su salida que lo cierra', function () {
        $this->actingAs($this->superadmin);
        $completo = Plan::factory()->create();
        PlanTarifa::factory()->modalidad(2)->create(['id_plan' => $completo->id_plan]);
        PlanTarifa::factory()->modalidad(3)->create(['id_plan' => $completo->id_plan]);

        $this->withHeaders(['X-Dialogo' => '/planes/'.$completo->id_plan.'/tarifas/create'])->get(route('planes.tarifas.create', $completo))
            ->assertOk()->assertSee('Este plan ya tiene una tarifa en cada modalidad de cobro.')->assertSee('data-dialogo-cerrar', false);
    });
});

describe('los campos de contraseña vaciados se avisan', function () {
    /*
     * Una contraseña escrita nunca vuelve al formulario (NO_REFLEJAR). Sin un aviso junto al campo, quien corrige lo que ve y
     * vuelve a guardar choca otra vez con la contraseña vacía y el botón parece no responder.
     */
    it('un 422 al crear un usuario devuelve las contraseñas vacías y con su aviso', function () {
        $this->actingAs($this->adminOrg);

        $respuesta = $this->withHeaders(['X-Dialogo' => '/usuarios/create'])->post(route('usuarios.store'), [
            'name' => '', 'password' => 'clave-segura-1', 'password_confirmation' => 'clave-segura-1',
        ])->assertStatus(422);

        $respuesta->assertDontSee('clave-segura-1', false)
            ->assertSee('id="password-vaciado"', false)
            ->assertSee('id="password_confirmation-vaciado"', false)
            ->assertSee('Por seguridad este campo se vació. Volvé a escribirlo.');
        expect(substr_count($respuesta->getContent(), 'class="field-aviso"'))->toBe(2);
        $this->assertDatabaseMissing('users', ['name' => '']);
    });

    it('solo avisa de lo que la persona había escrito: un campo que dejó vacío no lleva aviso', function () {
        $this->actingAs($this->adminOrg);

        $this->withHeaders(['X-Dialogo' => '/usuarios/create'])->post(route('usuarios.store'), ['name' => ''])
            ->assertStatus(422)->assertDontSee('field-aviso', false);
    });

    it('el aviso no queda para la pantalla siguiente', function () {
        $this->actingAs($this->adminOrg);

        $this->withHeaders(['X-Dialogo' => '/usuarios/create'])->post(route('usuarios.store'), ['name' => '', 'password' => 'clave-segura-1']);

        $this->withoutHeader('X-Dialogo')->get(route('usuarios.create'))->assertDontSee('field-aviso', false);
    });

    it('sin diálogo, la página tras la redirección también lo avisa', function () {
        $this->actingAs($this->adminOrg);

        $this->from(route('usuarios.create'))->post(route('usuarios.store'), ['name' => '', 'password' => 'clave-segura-1'])
            ->assertRedirect(route('usuarios.create'));

        $this->get(route('usuarios.create'))->assertSee('id="password-vaciado"', false);
    });

    it('restablecer la contraseña de un usuario avisa de los dos campos', function () {
        $this->actingAs($this->superadmin);
        $usuario = User::factory()->deOrganizacion($this->org)->conRol(Rol::Organizador)->create();
        $this->actingAs($this->adminOrg);

        $this->withHeaders(['X-Dialogo' => '/usuarios/'.$usuario->id.'/password'])
            ->patch(route('usuarios.restablecer', $usuario), ['password' => 'clave-segura-1', 'password_confirmation' => 'otra'])
            ->assertStatus(422)->assertSee('id="password-vaciado"', false)->assertSee('id="password_confirmation-vaciado"', false);
    });

    it('el JS lleva el primer campo inválido a la vista, no solo el foco', function () {
        $js = file_get_contents(resource_path('js/dialogo.js'));

        expect($js)->toContain("invalido.scrollIntoView({ block: 'center' })");
    });
});

describe('el host de la petición se respeta en el fragmento del 422', function () {
    /*
     * ESTA PRUEBA NO PUEDE ESCRIBIRSE COMO LAS DEMÁS. El cliente de pruebas de Laravel usa `localhost` como host, y la
     * petición interna que dibuja el fragmento del 422 también tomaba `localhost`: coincidían, y el defecto (el `action`
     * del formulario apuntaba a otro origen cuando se navega por 127.0.0.1:8000) era invisible para toda la suite por
     * construcción. Acá se FUERZA un host distinto y se afirma que el `action` devuelto apunta a ese mismo host.
     */
    it('el action del formulario del 422 apunta al host por el que se navega, no a localhost', function () {
        $this->actingAs($this->superadmin);

        $respuesta = $this->withServerVariables(['HTTP_HOST' => '127.0.0.1:8000'])
            ->withHeaders(['X-Dialogo' => '/organizaciones/create'])
            ->post('http://127.0.0.1:8000/organizaciones', ['nombre_organizacion' => ''])
            ->assertStatus(422);

        $respuesta->assertSee('action="http://127.0.0.1:8000/organizaciones"', false)
            ->assertDontSee('http://localhost', false);
    });

    it('lo mismo con otro esquema y puerto (https)', function () {
        $this->actingAs($this->superadmin);

        $this->withServerVariables(['HTTP_HOST' => 'convoca.test', 'HTTPS' => 'on'])
            ->withHeaders(['X-Dialogo' => '/organizaciones/create'])
            ->post('https://convoca.test/organizaciones', ['nombre_organizacion' => ''])
            ->assertStatus(422)
            ->assertSee('action="https://convoca.test/organizaciones"', false);
    });
});
