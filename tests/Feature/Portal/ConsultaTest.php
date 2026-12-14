<?php

use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Pago;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Confirmación y consulta por código (RF-M6-07, 10, 11 y 12). */
beforeEach(function () {
    $superadmin = User::factory()->superadministrador()->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($superadmin);

    $this->org = Organizacion::factory()->create(['slug' => 'alfa', 'nombre_organizacion' => 'Club Alfa', 'correo_contacto' => 'hola@alfa.test', 'telefono' => '2222-3333']);
    Organizacion::factory()->create(['slug' => 'beta']);
    DB::table('planes')->update(['max_participantes' => null]);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['nombre_evento' => 'Retiro', 'costo' => 300, 'id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->inscripcion = Inquilino::como($this->org, fn () => Inscripcion::factory()->deEvento($this->evento)->create(['monto' => 300]));
    $this->url = '/org/alfa/inscripcion/'.$this->inscripcion->codigo_qr;
});

test('al terminar de inscribirse llega a una página con su enlace completo, listo para copiar', function () {
    Auth::forgetGuards();

    $respuesta = $this->post('/org/alfa/eventos/'.$this->evento->getKey().'/inscribirse', datosPublicos());
    $codigo = DB::table('inscripciones')->orderByDesc('id_inscripcion')->value('codigo_qr');
    $enlace = url('/org/alfa/inscripcion/'.$codigo);

    $respuesta->assertRedirect($enlace);
    $this->get($enlace)->assertOk()
        ->assertSee('Guardá tu enlace')
        ->assertSee('readonly>'.$enlace.'</textarea>', false)
        ->assertSee('data-copiar="enlace" hidden', false);
});

test('muestra estado, saldo y cómo pagar con el contacto de la organización', function () {
    Inquilino::como($this->org, fn () => Pago::factory()->deInscripcion($this->inscripcion)->create(['monto' => 100]));
    Auth::forgetGuards();

    $this->get($this->url)->assertOk()
        ->assertSee('Pendiente')->assertSee('Parcial')->assertSee('L 100.00')->assertSee('L 200.00')
        ->assertSee('Cómo pagar')->assertSee('hola@alfa.test')->assertSee('2222-3333');
});

test('no muestra ningún dato de la persona', function () {
    $persona = Inquilino::como($this->org, fn () => $this->inscripcion->participante);
    Auth::forgetGuards();

    $respuesta = $this->get($this->url)->assertOk();

    foreach (['nombres', 'apellidos', 'identidad', 'correo_electronico', 'telefono'] as $campo) {
        $respuesta->assertDontSee($persona->{$campo});
    }
});

test('la página no se cachea, no se indexa y no viaja como Referer', function () {
    Auth::forgetGuards();

    $this->get($this->url)
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    expect($this->get($this->url)->headers->get('Cache-Control'))->toContain('no-store');
});

test('en lista de espera o cancelada no pide pagar', function (int $estado) {
    Inquilino::como($this->org, fn () => $this->inscripcion->forceFill(['id_estado_inscripcion' => $estado])->save());
    Auth::forgetGuards();

    $this->get($this->url)->assertOk()->assertDontSee('Cómo pagar');
})->with([EstadoInscripcion::LISTA_ESPERA, EstadoInscripcion::CANCELADA]);

test('con el evento cancelado lo dice y no pide pagar; finalizado con deuda, sí', function () {
    Inquilino::como($this->org, fn () => $this->evento->forceFill(['id_estado_evento' => EstadoEvento::CANCELADO])->save());
    Auth::forgetGuards();
    $this->get($this->url)->assertOk()->assertSee('fue cancelado')->assertDontSee('Cómo pagar');

    $this->actingAs(User::query()->whereNull('id_organizacion')->firstOrFail());
    Inquilino::como($this->org, fn () => $this->evento->forceFill(['id_estado_evento' => EstadoEvento::FINALIZADO])->save());
    Auth::forgetGuards();
    $this->get($this->url)->assertOk()->assertSee('Cómo pagar');
});

test('un código de otra organización, borrado o inventado es un 404', function () {
    Auth::forgetGuards();

    $this->get(str_replace('alfa', 'beta', $this->url))->assertNotFound();
    $this->get('/org/alfa/inscripcion/'.str_repeat('a', 64))->assertNotFound();
    $this->get('/org/alfa/inscripcion/corto')->assertNotFound();

    $this->actingAs(User::query()->whereNull('id_organizacion')->firstOrFail());
    Inquilino::como($this->org, fn () => $this->inscripcion->delete());
    Auth::forgetGuards();
    $this->get($this->url)->assertNotFound();
});

test('con la organización suspendida el enlace deja de responder', function () {
    $this->org->update(['activa' => false]);
    Auth::forgetGuards();

    $this->get($this->url)->assertNotFound();
});

test('la simulación de pago no envía nada ni registra un pago', function () {
    Auth::forgetGuards();

    $html = $this->get($this->url)->assertOk()->assertSee('Simular pago de L 300.00')->assertSee('no se cobra nada')->getContent();
    $bloque = substr($html, strpos($html, 'data-pago-demo'), strpos($html, 'data-pago-aviso') - strpos($html, 'data-pago-demo'));

    // Sin `name` ni formulario no hay forma de que el número llegue al servidor.
    expect($bloque)->not->toContain('name=')->not->toContain('<form')
        ->and(substr_count($bloque, 'readonly'))->toBe(3)
        ->and(DB::table('pagos')->count())->toBe(0);
});
