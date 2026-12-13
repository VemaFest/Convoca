<?php

use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\User;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** API pública (ERS §6.8). */
beforeEach(function () {
    $superadmin = User::factory()->superadministrador()->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($superadmin);

    $this->org = Organizacion::factory()->create(['slug' => 'alfa']);
    $this->otra = Organizacion::factory()->create(['slug' => 'beta']);
    DB::table('planes')->update(['max_participantes' => null]);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['nombre_evento' => 'Retiro', 'cupo' => 5, 'costo' => 300, 'id_estado_evento' => EstadoEvento::ABIERTO]);
    Evento::factory()->deOrganizacion($this->org)->create(['nombre_evento' => 'Oculto', 'id_estado_evento' => EstadoEvento::BORRADOR]);
    Evento::factory()->deOrganizacion($this->otra)->create(['nombre_evento' => 'De Beta', 'id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->base = '/api/publico/alfa/eventos';
    Auth::forgetGuards();
});

/** Ninguna respuesta pública lleva campos del panel. */
const CAMPOS_INTERNOS = ['id_organizacion', 'created_by', 'updated_by', 'deleted_by', 'created_at', 'id_estado_evento', 'id_participante'];

test('lista sin token solo los eventos Abiertos de esa organización y sin campos internos', function () {
    $respuesta = $this->getJson($this->base)->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.nombre_evento', 'Retiro');

    foreach (CAMPOS_INTERNOS as $campo) {
        expect($respuesta->getContent())->not->toContain('"'.$campo.'"');
    }
});

test('el detalle trae cupos y agenda; el de otra organización es 404', function () {
    $this->getJson($this->base.'/'.$this->evento->getKey())->assertOk()
        ->assertJsonPath('data.costo', '300.00')->assertJsonPath('cupos_disponibles', 5)->assertJsonPath('agenda', []);

    $this->getJson('/api/publico/beta/eventos/'.$this->evento->getKey())->assertNotFound();
});

test('inscribe con 201 y devuelve código y enlace; la consulta por código responde sin datos de la persona', function () {
    $respuesta = $this->postJson($this->base.'/'.$this->evento->getKey().'/inscripcion', datosPublicos())
        ->assertCreated()->assertJsonPath('data.estado', 'Pendiente')->assertJsonPath('data.saldo', '300.00');

    $codigo = $respuesta->json('data.codigo');
    expect($respuesta->json('data.enlace'))->toEndWith('/org/alfa/inscripcion/'.$codigo)
        ->and(DB::table('inscripciones')->value('codigo_qr'))->toBe($codigo);

    $consulta = $this->getJson('/api/publico/inscripcion/'.$codigo)->assertOk()->assertJsonPath('data.evento', 'Retiro');

    expect($consulta->getContent())->not->toContain('Rosa')->not->toContain('rosa@ejemplo.test')->not->toContain('0801')
        ->and($consulta->headers->get('Cache-Control'))->toContain('no-store');
});

test('las reglas y la validación responden 422 en JSON, aun sin pedir JSON', function () {
    $url = $this->base.'/'.$this->evento->getKey().'/inscripcion';

    $this->post($url, [])->assertStatus(422)->assertJsonValidationErrors(['nombres', 'telefono']);
    $this->post($url, datosPublicos(['sitio_web' => 'x']))->assertStatus(422);

    $this->postJson($url, datosPublicos())->assertCreated();
    $this->post($url, datosPublicos())->assertStatus(422)->assertJsonPath('message', fn (string $m) => str_starts_with($m, 'Ya hay una inscripción'));

    $this->get($this->base.'?per_page=999')->assertStatus(422);
});

test('el código de una organización suspendida, o inventado, es 404', function () {
    $this->postJson($this->base.'/'.$this->evento->getKey().'/inscripcion', datosPublicos())->assertCreated();
    $codigo = DB::table('inscripciones')->value('codigo_qr');

    $this->getJson('/api/publico/inscripcion/'.str_repeat('z', 64))->assertNotFound();

    DB::table('organizaciones')->where('id_organizacion', $this->org->getKey())->update(['activa' => false]);
    $this->getJson('/api/publico/inscripcion/'.$codigo)->assertNotFound();
    $this->getJson($this->base)->assertNotFound();
});

test('el envío por la API tiene el mismo límite por IP', function () {
    $url = $this->base.'/'.$this->evento->getKey().'/inscripcion';

    foreach (range(1, 10) as $vez) {
        $this->postJson($url, [])->assertStatus(422);
    }

    $this->postJson($url, datosPublicos())->assertTooManyRequests();
});

test('las rutas públicas son exactamente estas y todas llevan límite', function () {
    $publicas = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn ($ruta) => str_starts_with($ruta->uri(), 'api/') && ! in_array('auth:sanctum', $ruta->gatherMiddleware(), true))
        ->mapWithKeys(fn ($ruta) => [$ruta->methods()[0].' '.$ruta->uri() => collect($ruta->gatherMiddleware())->contains(fn ($m) => str_starts_with((string) $m, 'throttle:'))]);

    expect($publicas->keys()->sort()->values()->all())->toBe([
        'GET api/publico/inscripcion/{codigo}',
        'GET api/publico/{slug}/eventos',
        'GET api/publico/{slug}/eventos/{evento}',
        'POST api/login',
        'POST api/publico/{slug}/eventos/{evento}/inscripcion',
    ])->and($publicas->every(fn (bool $limitada) => $limitada))->toBeTrue();
});
