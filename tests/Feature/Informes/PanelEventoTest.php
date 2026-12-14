<?php

use App\Enums\Rol;
use App\Models\AsistenciaEvento;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Pago;
use App\Models\Participante;
use App\Models\User;
use App\Services\DashboardService;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/** El panel de un evento (RF-M8-02). */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $super = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($super);

    DB::table('planes')->update(['max_participantes' => null]);
    $this->org = Organizacion::factory()->create();
    $this->otra = Organizacion::factory()->create();
    DB::table('planes')->update(['max_participantes' => null]);
    $this->evento = Evento::factory()->deOrganizacion($this->org)->create(['cupo' => 10, 'costo' => 100, 'id_estado_evento' => EstadoEvento::ABIERTO]);
    $this->inscribir = fn (int $estado, float $abono = 0, ?Evento $evento = null) => Inquilino::como($this->org, function () use ($estado, $abono, $evento) {
        $inscripcion = Inscripcion::factory()->deEvento($evento ?? $this->evento)->deParticipante(Participante::factory()->deOrganizacion($this->org)->create())
            ->create(['id_estado_inscripcion' => $estado, 'monto' => 100]);
        if ($abono > 0) {
            Pago::factory()->deInscripcion($inscripcion)->create(['monto' => $abono]);
        }

        return $inscripcion;
    });
    $this->panel = fn () => Inquilino::como($this->org, fn () => app(DashboardService::class)->evento(Evento::findOrFail($this->evento->id_evento)));
    $this->usuario = fn (Rol $rol, ?Organizacion $org = null) => User::factory()->deOrganizacion($org ?? $this->org)->conRol($rol)->create();
    $this->url = "/eventos/{$this->evento->id_evento}/dashboard";
});

test('cupo, pagos y asistencia de ese evento y de ningún otro', function () {
    $entro = ($this->inscribir)(EstadoInscripcion::CONFIRMADA, 100);
    ($this->inscribir)(EstadoInscripcion::CONFIRMADA, 25);
    ($this->inscribir)(EstadoInscripcion::CONFIRMADA);
    ($this->inscribir)(EstadoInscripcion::PENDIENTE);
    ($this->inscribir)(EstadoInscripcion::LISTA_ESPERA);
    $otro = Evento::factory()->deOrganizacion($this->org)->create(['costo' => 100, 'id_estado_evento' => EstadoEvento::ABIERTO]);
    ($this->inscribir)(EstadoInscripcion::CONFIRMADA, 40, $otro);
    Inquilino::como($this->org, fn () => AsistenciaEvento::factory()->deInscripcion($entro)->create());

    $datos = ($this->panel)();

    expect($datos['confirmadas'])->toBe(3)
        ->and($datos['disponibles'])->toBe(7)
        ->and((float) $datos['pagado'])->toBe(125.0)
        // 75 + 100 + 100 de las confirmadas y pendientes; la lista de espera no debe nada todavía.
        ->and((float) $datos['pagos']['por_cobrar'])->toBe(275.0)
        ->and($datos['asistencia'])->toBe(33);
});

test('sin confirmados el porcentaje no es cero: no hay', function () {
    expect(($this->panel)()['asistencia'])->toBeNull();
});

test('Administrador y Organizador, en su organización', function () {
    $this->actingAs(($this->usuario)(Rol::Organizador))->get($this->url)->assertOk()->assertSee('Inscripciones confirmadas');
    $this->actingAs(($this->usuario)(Rol::Organizador))->get("/eventos/{$this->evento->id_evento}")->assertSee($this->url);
    $this->actingAs(($this->usuario)(Rol::RegistroEntrada))->get($this->url)->assertForbidden();
    $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion, $this->otra))->get($this->url)->assertNotFound();
});

test('por la API, igual', function () {
    ($this->inscribir)(EstadoInscripcion::CONFIRMADA, 25);
    auth()->forgetGuards();
    $url = "/api/eventos/{$this->evento->id_evento}/dashboard";

    Sanctum::actingAs(($this->usuario)(Rol::AdministradorOrganizacion));
    $this->getJson($url)->assertOk()->assertJsonPath('data.inscripciones_confirmadas', 1)->assertJsonPath('data.cupos_disponibles', 9)->assertJsonPath('data.porcentaje_asistencia', 0);

    Sanctum::actingAs(($this->usuario)(Rol::AdministradorOrganizacion, $this->otra));
    $this->getJson($url)->assertNotFound();
});
