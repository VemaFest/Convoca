<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\User;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Cambiar el token de un gafete perdido o filtrado (RF-M7-07). */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->super = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($this->super);

    DB::table('planes')->update(['max_participantes' => null]);
    $this->org = Organizacion::factory()->create(['slug' => 'alfa']);
    $this->otra = Organizacion::factory()->create(['slug' => 'beta']);
    DB::table('planes')->update(['incluye_gafetes' => true]);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->inscripcion = Inquilino::como($this->org, fn () => Inscripcion::factory()->deEvento($this->evento)->create(['id_estado_inscripcion' => EstadoInscripcion::CONFIRMADA]));
    $this->usuario = fn (Rol $rol, ?Organizacion $org = null) => User::factory()->deOrganizacion($org ?? $this->org)->conRol($rol)->create();
    $this->url = "/inscripciones/{$this->inscripcion->id_inscripcion}/regenerar-qr";
    $this->token = fn (): string => DB::table('inscripciones')->where('id_inscripcion', $this->inscripcion->id_inscripcion)->value('codigo_qr');
});

test('el código cambia y el enlace anterior deja de servir', function () {
    $viejo = ($this->token)();
    $admin = ($this->usuario)(Rol::AdministradorOrganizacion);

    $this->actingAs($admin)->post($this->url)
        ->assertRedirect("/inscripciones/{$this->inscripcion->id_inscripcion}")->assertSessionHas('ok');

    $nuevo = ($this->token)();
    expect($nuevo)->not->toBe($viejo)->toMatch('/^[A-Za-z0-9]{64}$/')
        ->and((int) DB::table('inscripciones')->value('updated_by'))->toBe($admin->id);
    auth()->forgetGuards();
    $this->get("/org/alfa/inscripcion/{$viejo}")->assertNotFound();
    $this->get("/org/alfa/inscripcion/{$nuevo}")->assertOk();
});

test('queda en la auditoría quién y cuál, sin ningún token', function () {
    $lineas = [];
    Log::shouldReceive('channel')->with('auditoria')->andReturnSelf();
    Log::shouldReceive('info')->andReturnUsing(function (string $accion, array $datos) use (&$lineas) {
        $lineas[] = [$accion, $datos];
    });
    $viejo = ($this->token)();
    $admin = ($this->usuario)(Rol::AdministradorOrganizacion);

    $this->actingAs($admin)->post($this->url);

    expect($lineas)->toHaveCount(1)
        ->and($lineas[0][0])->toBe('inscripcion.qr_regenerado')
        ->and($lineas[0][1])->toMatchArray(['usuario' => $admin->id, 'organizacion' => $this->org->id_organizacion, 'inscripcion' => $this->inscripcion->id_inscripcion])
        ->and(json_encode($lineas))->not->toContain($viejo)->not->toContain(($this->token)());
});

test('solo el Administrador de la organización', function () {
    $viejo = ($this->token)();

    $this->actingAs(($this->usuario)(Rol::Organizador))->get($this->url)->assertForbidden();
    $this->actingAs(($this->usuario)(Rol::Organizador))->post($this->url)->assertForbidden();
    $this->actingAs(($this->usuario)(Rol::RegistroEntrada))->post($this->url)->assertForbidden();
    $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion, $this->otra))->post($this->url)->assertNotFound();
    expect(($this->token)())->toBe($viejo);
});

test('no se regenera lo cancelado', function (string $caso) {
    match ($caso) {
        'inscripción' => DB::table('inscripciones')->update(['id_estado_inscripcion' => EstadoInscripcion::CANCELADA]),
        'evento' => DB::table('eventos')->update(['id_estado_evento' => EstadoEvento::CANCELADO]),
    };
    $viejo = ($this->token)();
    $admin = ($this->usuario)(Rol::AdministradorOrganizacion);
    $detalle = "/inscripciones/{$this->inscripcion->id_inscripcion}";

    $this->actingAs($admin)->from('/eventos')->post($this->url)->assertRedirect('/eventos')->assertSessionHas('error');
    $this->actingAs($admin)->get($detalle)->assertDontSee($this->url);
    expect(($this->token)())->toBe($viejo);
})->with(['inscripción', 'evento']);

test('se pide confirmar antes, y el botón solo lo ve el Administrador', function () {
    $detalle = "/inscripciones/{$this->inscripcion->id_inscripcion}";
    $viejo = ($this->token)();

    $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion))->get($this->url)->assertOk()
        ->assertSee('dejan de funcionar')->assertDontSee($viejo);
    expect(($this->token)())->toBe($viejo);
    $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion))->get($detalle)->assertSee($this->url);
    $this->actingAs(($this->usuario)(Rol::Organizador))->get($detalle)->assertDontSee($this->url);
});
