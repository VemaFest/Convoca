<?php

use App\Enums\Rol;
use App\Exceptions\ReglaDeNegocio;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Services\EstadoInscripcionService;
use App\Services\RegenerarQrService;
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
    $this->actingAs(User::factory()->deOrganizacion($org)->conRol(Rol::AdministradorOrganizacion)->create());
});

it('cancelar mientras otra petición regenera el código espera al bloqueo', function () {
    mientrasOtraPeticion(
        fn () => app(EstadoInscripcionService::class)->cambiar(Inscripcion::findOrFail($this->inscripcion->getKey()), EstadoInscripcion::CANCELADA),
        fn () => app(RegenerarQrService::class)->regenerar(Inscripcion::findOrFail($this->inscripcion->getKey())),
    );

    expect(DB::table('inscripciones')->value('id_estado_inscripcion'))->toBe(EstadoInscripcion::CONFIRMADA)
        ->and(DB::table('inscripciones')->value('codigo_qr'))->not->toBe($this->inscripcion->codigo_qr);
});

it('cancelada justo antes de regenerar, el código no cambia', function () {
    // Sin releer bajo el bloqueo se decidiría sobre el estado que se leyó antes.
    $leida = Inscripcion::findOrFail($this->inscripcion->getKey());
    app(EstadoInscripcionService::class)->cambiar(Inscripcion::findOrFail($this->inscripcion->getKey()), EstadoInscripcion::CANCELADA);

    expect(fn () => app(RegenerarQrService::class)->regenerar($leida))->toThrow(ReglaDeNegocio::class)
        ->and(DB::table('inscripciones')->value('codigo_qr'))->toBe($this->inscripcion->codigo_qr);
});
