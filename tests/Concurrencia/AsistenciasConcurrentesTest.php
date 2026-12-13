<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Services\AsistenciaService;
use Database\Factories\InscripcionFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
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
});

it('dos lecturas a la vez dejan una sola entrada y ninguna falla', function () {
    mientrasOtraPeticion($this->registrar, $this->registrar);

    expect(DB::table('asistencias_evento')->count())->toBe(1);
});
