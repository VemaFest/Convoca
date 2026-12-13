<?php

use App\Enums\Rol;
use App\Models\AsistenciaEvento;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Services\AsistenciaService;
use App\Services\EstadoInscripcionService;
use App\Services\EventoEstadoService;
use Database\Factories\InscripcionFactory;
use Database\Seeders\CatalogosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    $this->seed(CatalogosSeeder::class);
    // El sembrador deja la sesión cerrada.
    $this->actingAs(User::whereNull('id_organizacion')->firstOrFail());
    foreach ([1, 2, 3, 4] as $estado) {
        InscripcionFactory::asegurarEstado($estado);
    }
    $org = Organizacion::factory()->create();
    DB::table('planes')->update(['max_eventos' => null, 'max_participantes' => null]);
    $evento = Evento::factory()->deOrganizacion($org)->enEstado(EstadoEvento::ABIERTO)->create(['costo' => 0]);
    $this->inscripcion = Inscripcion::factory()->deEvento($evento)->deParticipante(Participante::factory()->deOrganizacion($org)->create())
        ->enEstado(EstadoInscripcion::CONFIRMADA)->create();
    $this->actingAs(User::factory()->deOrganizacion($org)->conRol(Rol::RegistroEntrada)->create());
    $this->registrar = fn () => app(AsistenciaService::class)->registrar(Inscripcion::findOrFail($this->inscripcion->getKey()));
    $this->quitar = function (string $camino): Closure {
        return $camino === 'cancelar el evento'
            ? fn () => app(EventoEstadoService::class)->cambiar(Evento::findOrFail($this->inscripcion->id_evento), EstadoEvento::CANCELADO)
            : fn () => app(EstadoInscripcionService::class)->cambiar(Inscripcion::findOrFail($this->inscripcion->getKey()), EstadoInscripcion::CANCELADA);
    };
});

it('dos lecturas a la vez dejan una sola entrada y ninguna falla', function () {
    mientrasOtraPeticion($this->registrar, $this->registrar);

    expect(DB::table('asistencias_evento')->count())->toBe(1);
});

it('registrar mientras otra petición le quita el derecho a entrar', function (string $camino) {
    $quitar = ($this->quitar)($camino);

    mientrasOtraPeticion($quitar, $this->registrar);

    // La otra tuvo que esperar al bloqueo del evento: nada cambió debajo de quien registraba.
    expect(DB::table('asistencias_evento')->count())->toBe(1)
        ->and(DB::table('inscripciones')->value('id_estado_inscripcion'))->toBe(EstadoInscripcion::CONFIRMADA)
        ->and(DB::table('eventos')->value('id_estado_evento'))->toBe(EstadoEvento::ABIERTO);
})->with(['cancelar la inscripción', 'cancelar el evento']);

it('quitarle el derecho mientras otra petición registra', function (string $camino) {
    $quitar = ($this->quitar)($camino);

    mientrasOtraPeticion($this->registrar, $quitar);

    expect(DB::table('asistencias_evento')->count())->toBe(0);
})->with(['cancelar la inscripción', 'cancelar el evento']);

it('cancelada justo después de leer el código, ya no entra', function () {
    // Sin releer la inscripción bajo el bloqueo se decidiría sobre el estado que se leyó antes.
    mientrasOtraPeticion(($this->quitar)('cancelar la inscripción'), $this->registrar, 'from `inscripciones`');

    expect(DB::table('asistencias_evento')->count())->toBe(0);
});

it('anular mientras otra petición cancela el evento', function () {
    ($this->registrar)();
    $anular = fn () => app(AsistenciaService::class)->anular(AsistenciaEvento::findOrFail(DB::table('asistencias_evento')->value('id_asistencia')));

    mientrasOtraPeticion(($this->quitar)('cancelar el evento'), $anular);

    // La cancelación tuvo que esperar: no se anuló en un evento que ya no dejaba volver a registrar.
    expect(DB::table('asistencias_evento')->value('deleted_at'))->not->toBeNull()
        ->and(DB::table('eventos')->value('id_estado_evento'))->toBe(EstadoEvento::ABIERTO);
});
