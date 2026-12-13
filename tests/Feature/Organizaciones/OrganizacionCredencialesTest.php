<?php

use App\Enums\Rol;
use App\Models\PlanTarifa;
use App\Models\User;
use App\Support\ContrasenaTemporal;
use Database\Seeders\RolesSeeder;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

/**
 * RN-32: la contraseña del primer administrador se genera, se muestra una sola vez (panel en la web, bloque `credenciales`
 * del 201 en la API) y no se guarda en claro en ningún lado.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->superadmin = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->actingAs($this->superadmin);
    $this->tarifa = PlanTarifa::factory()->modalidad(2)->create();

    // Todo lo que se escriba en el log durante la prueba, con su contexto (una excepción incluye su traza).
    $this->registrado = [];
    Event::listen(MessageLogged::class, function (MessageLogged $evento) {
        $this->registrado[] = $evento->message.' '.print_r($evento->context, true);
    });
});

function altaDeOrganizacion(PlanTarifa $tarifa, string $slug = 'iglesia-central'): array
{
    return [
        'nombre_organizacion' => 'Iglesia Central', 'slug' => $slug, 'id_plan' => $tarifa->id_plan,
        'id_modalidad' => $tarifa->id_modalidad, 'activa' => '1', 'admin_name' => 'Ana Administradora',
    ];
}

/** Todo lo que hay guardado en la base: cada fila de cada tabla, incluidas sesiones, caché y tokens. */
function todaLaBase(): string
{
    $contenido = '';

    foreach (DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"') as $fila) {
        $tabla = array_values((array) $fila)[0];
        $contenido .= json_encode(DB::table($tabla)->get(), JSON_UNESCAPED_UNICODE);
    }

    return $contenido;
}

describe('la contraseña generada', function () {
    it('tiene 14 caracteres del alfabeto sin ambiguos', function () {
        expect(ContrasenaTemporal::ALFABETO)->not->toContain('0', 'O', '1', 'l', 'I');

        foreach (range(1, 200) as $ignorado) {
            expect(ContrasenaTemporal::generar())->toMatch('/^['.ContrasenaTemporal::ALFABETO.']{14}$/');
        }
    });

    it('es distinta en cada organización', function () {
        $primera = $this->post(route('organizaciones.store'), altaDeOrganizacion($this->tarifa, 'una'))->viewData('creada')->password;
        $segunda = $this->post(route('organizaciones.store'), altaDeOrganizacion($this->tarifa, 'otra'))->viewData('creada')->password;

        expect($primera)->not->toBe($segunda)->toHaveLength(14);
    });

    it('la petición no la decide', function () {
        $creada = $this->post(route('organizaciones.store'), altaDeOrganizacion($this->tarifa) + [
            'admin_password' => 'elegida-por-mi', 'admin_password_confirmation' => 'elegida-por-mi', 'password' => 'elegida-por-mi',
        ])->viewData('creada');

        expect($creada->password)->not->toBe('elegida-por-mi')
            ->and(Hash::check('elegida-por-mi', User::where('username', $creada->usuario)->value('password')))->toBeFalse();
    });

    it('se guarda solo su hash, y con ella se entra', function () {
        $creada = $this->post(route('organizaciones.store'), altaDeOrganizacion($this->tarifa))->viewData('creada');
        $hash = User::where('username', 'iglesia-central-admin')->value('password');

        expect($hash)->not->toBe($creada->password)
            ->and(Hash::check($creada->password, $hash))->toBeTrue();

        $this->postJson('/api/login', ['username' => $creada->usuario, 'password' => $creada->password])->assertOk();
    });
});

describe('el panel en la web', function () {
    it('es la respuesta del propio envío, con usuario y contraseña, y el navegador no la guarda', function () {
        $respuesta = $this->post(route('organizaciones.store'), altaDeOrganizacion($this->tarifa))->assertOk();
        $creada = $respuesta->viewData('creada');

        $respuesta->assertSee('<main id="contenido">', false)->assertSee('iglesia-central-admin')->assertSee($creada->password)
            ->assertSee('se muestra una sola vez')->assertSee('Restablecer contraseña')->assertSessionMissing('ok')->assertHeaderMissing('X-Dialogo-Panel');
        expect($respuesta->headers->get('Cache-Control'))->toContain('no-store');
    });

    it('en el diálogo es un 200 con el fragmento del panel y el mensaje en la cabecera, no un 204', function () {
        $respuesta = $this->withHeaders(['X-Dialogo' => '/organizaciones/create'])
            ->post(route('organizaciones.store'), altaDeOrganizacion($this->tarifa))->assertOk();

        $respuesta->assertSee('data-dialogo-contenido', false)->assertDontSee('<html', false)
            ->assertSee($respuesta->viewData('creada')->password)->assertSee('data-dialogo-cerrar', false)
            ->assertHeader('X-Dialogo-Panel', '1')->assertHeader('X-Dialogo-Tipo', 'ok')->assertSessionMissing('ok');
        expect(rawurldecode($respuesta->headers->get('X-Dialogo-Mensaje')))->toBe('Organización «Iglesia Central» creada.')
            ->and($respuesta->headers->get('Cache-Control'))->toContain('no-store');
    });

    it('no queda guardada en ningún lado: ni base, ni sesión, ni log, ni en la pantalla siguiente', function (array $cabeceras) {
        $password = $this->withHeaders($cabeceras)->post(route('organizaciones.store'), altaDeOrganizacion($this->tarifa))
            ->viewData('creada')->password;

        expect(print_r(session()->all(), true))->not->toContain($password)
            ->and(todaLaBase())->toContain('iglesia-central-admin')->not->toContain($password)
            ->and(implode("\n", $this->registrado))->not->toContain($password);

        $this->withoutHeader('X-Dialogo')->get(route('organizaciones.index'))->assertDontSee($password);
        $this->get(route('organizaciones.create'))->assertDontSee($password);
    })->with(['con diálogo' => [['X-Dialogo' => '/organizaciones/create']], 'sin JavaScript' => [[]]]);
});

describe('las credenciales en la API', function () {
    beforeEach(function () {
        Sanctum::actingAs($this->superadmin);
    });

    it('el 201 las trae en un bloque propio, fuera del recurso, y sin caché', function () {
        $respuesta = $this->postJson('/api/organizaciones', altaDeOrganizacion($this->tarifa))->assertCreated();
        $password = $respuesta->json('credenciales.password');

        expect($respuesta->json('credenciales'))->toHaveKeys(['username', 'password'])
            ->and($respuesta->json('credenciales.username'))->toBe('iglesia-central-admin')
            ->and(Hash::check($password, User::where('username', 'iglesia-central-admin')->value('password')))->toBeTrue()
            ->and(json_encode($respuesta->json('data')))->not->toContain($password)->not->toContain('iglesia-central-admin')
            ->and($respuesta->headers->get('Cache-Control'))->toContain('no-store')
            ->and(todaLaBase())->not->toContain($password)
            ->and(implode("\n", $this->registrado))->not->toContain($password);
    });

    it('ninguna otra ruta la devuelve: ni el detalle, ni el listado, ni la edición, ni los usuarios', function () {
        $creada = $this->postJson('/api/organizaciones', altaDeOrganizacion($this->tarifa))->assertCreated();
        $password = $creada->json('credenciales.password');
        $id = $creada->json('data.id_organizacion');

        $otras = [
            $this->getJson("/api/organizaciones/{$id}"),
            $this->getJson('/api/organizaciones'),
            $this->putJson("/api/organizaciones/{$id}", ['nombre_organizacion' => 'Otra', 'id_plan' => $this->tarifa->id_plan, 'id_modalidad' => 2]),
            $this->patchJson("/api/organizaciones/{$id}/estado", ['activa' => false]),
        ];

        foreach ($otras as $respuesta) {
            $respuesta->assertOk();
            expect($respuesta->getContent())->not->toContain($password)->not->toContain('credenciales');
        }
    });
});
