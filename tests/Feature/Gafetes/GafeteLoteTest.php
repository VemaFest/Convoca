<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Pago;
use App\Models\Participante;
use App\Models\User;
use App\Queries\GafeteQuery;
use App\Services\GafetePdfService;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

/** Los gafetes de un evento completo (RF-M7-03 y 04, y el criterio de aceptación del módulo). */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $super = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($super);

    DB::table('planes')->update(['max_participantes' => null]);
    $this->org = Organizacion::factory()->create(['slug' => 'alfa']);
    $this->otra = Organizacion::factory()->create(['slug' => 'beta']);
    DB::table('planes')->update(['incluye_gafetes' => true]); // después: cada organización trae su plan
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['costo' => 100, 'cupo' => 100, 'id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->inscribir = fn (string $apellidos, int $estado = EstadoInscripcion::CONFIRMADA, ?Evento $evento = null, string $nombres = 'Ana') => Inquilino::como($this->org, fn () => Inscripcion::factory()
        ->deEvento($evento ?? $this->evento)
        ->deParticipante(Participante::factory()->deOrganizacion($this->org)->create(['apellidos' => $apellidos, 'nombres' => $nombres]))
        ->create(['id_estado_inscripcion' => $estado, 'monto' => 100]));
    $this->usuario = fn (Rol $rol, ?Organizacion $org = null) => User::factory()->deOrganizacion($org ?? $this->org)->conRol($rol)->create();
    $this->url = "/eventos/{$this->evento->id_evento}/gafetes";
    $this->nombres = fn (string $filtro) => Inquilino::como($this->org, fn () => app(GafeteQuery::class)->delEvento($this->evento, $filtro)->with('participante')->get()->pluck('participante.apellidos')->all());
});

test('cada filtro elige a quiénes, por apellido, sin canceladas ni lista de espera ni otros eventos', function () {
    ($this->inscribir)('Zelaya');
    $pagada = ($this->inscribir)('Andino', EstadoInscripcion::PENDIENTE);
    Inquilino::como($this->org, fn () => Pago::factory()->deInscripcion($pagada)->create(['monto' => 100]));
    ($this->inscribir)('Cancelado', EstadoInscripcion::CANCELADA);
    ($this->inscribir)('Espera', EstadoInscripcion::LISTA_ESPERA);
    $otro = Evento::factory()->deOrganizacion($this->org)->create(['id_estado_evento' => EstadoEvento::ABIERTO]);
    ($this->inscribir)('Ajeno', EstadoInscripcion::CONFIRMADA, $otro);

    expect(($this->nombres)('confirmadas'))->toBe(['Zelaya'])
        ->and(($this->nombres)('todas'))->toBe(['Andino', 'Zelaya'])
        ->and(($this->nombres)('sin_saldo'))->toBe(['Andino']);
});

test('se ordena por apellido, luego nombre, y no por llegada', function () {
    ($this->inscribir)('Zelaya', nombres: 'Ana');
    ($this->inscribir)('Andino', nombres: 'Zoe');
    ($this->inscribir)('Andino', nombres: 'Beto');

    $orden = Inquilino::como($this->org, fn () => app(GafeteQuery::class)->delEvento($this->evento, 'todas')->with('participante')->get()
        ->map(fn (Inscripcion $i) => $i->participante->apellidos.' '.$i->participante->nombres)->all());

    expect($orden)->toBe(['Andino Beto', 'Andino Zoe', 'Zelaya Ana']);
});

test('cincuenta confirmadas dan cincuenta gafetes con QR distintos, dos por hoja', function () {
    foreach (range(1, 50) as $i) {
        ($this->inscribir)("Persona {$i}");
    }

    $datos = Inquilino::como($this->org, fn () => app(GafetePdfService::class)->datos(app(GafeteQuery::class)->delEvento($this->evento, 'confirmadas')->get()));
    expect($datos)->toHaveCount(50)->and($datos->pluck('qr')->unique())->toHaveCount(50);

    $respuesta = $this->actingAs(($this->usuario)(Rol::Organizador))->get($this->url.'/descargar?formato=media_carta');
    $respuesta->assertOk()->assertHeader('content-type', 'application/pdf');
    expect(preg_match_all('#/Type /Page\b#', $respuesta->getContent()))->toBe(25);
});

test('la pantalla dice cuántos son y parte los lotes grandes', function () {
    foreach (range(1, GafetePdfService::POR_ARCHIVO + 1) as $i) {
        ($this->inscribir)("Persona {$i}");
    }
    $admin = ($this->usuario)(Rol::AdministradorOrganizacion);

    $this->actingAs($admin)->get($this->url)->assertOk()
        ->assertSee('<strong>101</strong>', false)->assertSee('Entradas, parte 1')->assertSee('Entradas, parte 2')->assertDontSee('parte 3');
    // La segunda parte trae solo el que sobra: una hoja.
    expect(preg_match_all('#/Type /Page\b#', $this->actingAs($admin)->get($this->url.'/descargar?parte=2')->getContent()))->toBe(1);
});

test('sin nadie que imprimir avisa en vez de bajar un PDF vacío', function () {
    $admin = ($this->usuario)(Rol::AdministradorOrganizacion);

    $this->actingAs($admin)->get($this->url)->assertOk()->assertSee('No hay ninguna inscripción');
    $this->actingAs($admin)->from($this->url)->get($this->url.'/descargar')->assertRedirect($this->url)->assertSessionHas('error');
});

test('en un evento cancelado no se imprimen', function () {
    ($this->inscribir)('Zelaya');
    DB::table('eventos')->update(['id_estado_evento' => EstadoEvento::CANCELADO]);
    $admin = ($this->usuario)(Rol::AdministradorOrganizacion);

    $this->actingAs($admin)->from('/eventos')->get($this->url)->assertRedirect('/eventos')->assertSessionHas('error');
    $this->actingAs($admin)->from('/eventos')->get($this->url.'/descargar')->assertRedirect('/eventos')->assertSessionHas('error');
    $this->actingAs($admin)->get("/eventos/{$this->evento->id_evento}")->assertDontSee($this->url);
});

test('solo Administrador y Organizador, y solo en su organización', function () {
    ($this->inscribir)('Zelaya');

    $this->actingAs(($this->usuario)(Rol::Organizador))->get("/eventos/{$this->evento->id_evento}")->assertSee($this->url);
    $this->actingAs(($this->usuario)(Rol::RegistroEntrada))->get($this->url)->assertForbidden();
    $this->actingAs(($this->usuario)(Rol::RegistroEntrada))->get($this->url.'/descargar')->assertForbidden();
    $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion, $this->otra))->get($this->url)->assertNotFound();
    $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion, $this->otra))->get($this->url.'/descargar')->assertNotFound();
});
