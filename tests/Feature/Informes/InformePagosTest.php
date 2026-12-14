<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\MetodoPago;
use App\Models\Organizacion;
use App\Models\Pago;
use App\Models\Participante;
use App\Models\User;
use App\Services\Informes\InformePagos;
use App\Support\Inquilino;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

/** El informe de pagos por método y fechas (RF-M8-06). */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $super = User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create();
    $this->seed(CatalogosSeeder::class);
    $this->actingAs($super);

    DB::table('planes')->update(['max_participantes' => null]);
    $this->org = Organizacion::factory()->create();
    $this->otra = Organizacion::factory()->create();
    DB::table('planes')->update(['max_participantes' => null, 'incluye_informes' => true]);
    $this->pagar = fn (Organizacion $org, float $monto, string $fecha, int $metodo = MetodoPago::EFECTIVO, ?Evento $evento = null) => Inquilino::como($org, function () use ($org, $monto, $fecha, $metodo, $evento) {
        $inscripcion = Inscripcion::factory()->deEvento($evento ?? Evento::factory()->deOrganizacion($org)->create(['costo' => 1000, 'id_estado_evento' => EstadoEvento::ABIERTO]))
            ->deParticipante(Participante::factory()->deOrganizacion($org)->create())->create(['monto' => 1000]);

        return Pago::factory()->deInscripcion($inscripcion)->create(['monto' => $monto, 'fecha_pago' => $fecha, 'id_metodo_pago' => $metodo, 'referencia' => "R{$monto}"]);
    });
    $this->totales = fn (array $filtros = []) => Inquilino::como($this->org, fn () => app(InformePagos::class)->totales($filtros));
    $this->usuario = fn (Rol $rol) => User::factory()->deOrganizacion($this->org)->conRol($rol)->create();
});

test('totales por método y general, dentro del rango con las dos puntas, sin anulados ni ajenos', function () {
    ($this->pagar)($this->org, 0.10, '2027-03-01');
    ($this->pagar)($this->org, 0.20, '2027-03-31');
    ($this->pagar)($this->org, 50, '2027-03-15', 2);
    ($this->pagar)($this->org, 7, '2027-02-28');
    ($this->pagar)($this->org, 8, '2027-04-01');
    $anulado = ($this->pagar)($this->org, 99, '2027-03-10');
    Inquilino::como($this->org, fn () => $anulado->delete());
    ($this->pagar)($this->otra, 1000, '2027-03-10');

    $marzo = ($this->totales)(['desde' => '2027-03-01', 'hasta' => '2027-03-31']);

    expect(array_values($marzo))->toBe([0.3, 50.0, 50.3])
        ->and(array_keys($marzo))->toHaveCount(3)
        ->and(array_key_last($marzo))->toBe('Total')
        ->and(($this->totales)()['Total'])->toBe(65.3);
});

test('filtra por evento y por método', function () {
    $evento = Evento::factory()->deOrganizacion($this->org)->create(['costo' => 1000, 'id_estado_evento' => EstadoEvento::ABIERTO]);
    ($this->pagar)($this->org, 10, '2027-03-01', evento: $evento);
    ($this->pagar)($this->org, 20, '2027-03-01', 2);

    expect(($this->totales)(['evento' => $evento->id_evento])['Total'])->toBe(10.0)
        ->and(($this->totales)(['metodo' => 2])['Total'])->toBe(20.0);
});

test('solo el Administrador, y el Organizador no ve ni la pestaña', function () {
    ($this->pagar)($this->org, 10, '2027-03-01');

    $this->actingAs(($this->usuario)(Rol::AdministradorOrganizacion))->get('/informes/pagos')->assertOk()->assertSee('R10')->assertSee('Total');
    $this->actingAs(($this->usuario)(Rol::Organizador))->get('/informes/pagos')->assertForbidden();
    $this->actingAs(($this->usuario)(Rol::Organizador))->get('/informes/pagos?formato=pdf')->assertForbidden();
    $this->actingAs(($this->usuario)(Rol::Organizador))->get('/informes/inscripciones')->assertOk()->assertDontSee(route('informes.pagos'));
});

test('por la API, los mismos roles', function () {
    auth()->forgetGuards();

    Sanctum::actingAs(($this->usuario)(Rol::Organizador));
    $this->getJson('/api/informes/pagos')->assertForbidden();
    $this->get('/api/informes/pagos?formato=xlsx', ['Accept' => 'application/json'])->assertForbidden();

    Sanctum::actingAs(($this->usuario)(Rol::AdministradorOrganizacion));
    $this->getJson('/api/informes/pagos')->assertOk();
});
