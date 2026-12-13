<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\User;
use App\Services\EstadoInscripcionService;
use App\Services\EventoService;
use App\Services\InscripcionService;
use App\Services\ParticipanteService;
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
    $this->ana = Participante::factory()->deOrganizacion($org)->create();
    $this->evento = Evento::factory()->deOrganizacion($org)->enEstado(EstadoEvento::ABIERTO)->create(['cupo' => 10, 'costo' => 0]);
    $this->actingAs(User::factory()->deOrganizacion($org)->conRol(Rol::AdministradorOrganizacion)->create());

    // Deja todo como estaba antes de «ponerlo activo» por ese camino, y devuelve la acción que lo pone.
    $this->preparar = function (string $camino): Closure {
        if ($camino === 'inscribir') {
            return fn () => app(InscripcionService::class)->inscribir(Evento::findOrFail($this->evento->getKey()), Participante::withTrashed()->findOrFail($this->ana->getKey()), []);
        }

        $inscripcion = Inscripcion::factory()->deEvento($this->evento)->deParticipante($this->ana)
            ->enEstado($camino === 'reactivar' ? EstadoInscripcion::CANCELADA : EstadoInscripcion::PENDIENTE)->create();

        if ($camino === 'restaurar la inscripción') {
            $inscripcion->delete();

            return fn () => app(InscripcionService::class)->restaurar(Inscripcion::withTrashed()->findOrFail($inscripcion->getKey()));
        }

        if ($camino === 'restaurar el evento') {
            Evento::findOrFail($this->evento->getKey())->delete();

            return fn () => app(EventoService::class)->restaurar(Evento::withTrashed()->findOrFail($this->evento->getKey()));
        }

        return fn () => app(EstadoInscripcionService::class)->cambiar(Inscripcion::findOrFail($inscripcion->getKey()), EstadoInscripcion::PENDIENTE);
    };
    $this->borrar = fn () => app(ParticipanteService::class)->eliminar(Participante::findOrFail($this->ana->getKey()));
});

/** Nunca un participante en la papelera con una inscripción activa en un evento sin terminar (RN-47). */
function sinBorradosActivos(): void
{
    $rotos = DB::table('inscripciones as i')
        ->join('participantes as p', 'p.id_participante', '=', 'i.id_participante')
        ->join('eventos as e', 'e.id_evento', '=', 'i.id_evento')
        ->whereNotNull('p.deleted_at')->whereNull('i.deleted_at')->whereNull('e.deleted_at')
        ->where('i.id_estado_inscripcion', '!=', EstadoInscripcion::CANCELADA)
        ->whereNotIn('e.id_estado_evento', EstadoEvento::TERMINALES)
        ->count();

    expect($rotos)->toBe(0);
}

it('borrar mientras otra petición lo pone activo', function (string $camino) {
    $activar = ($this->preparar)($camino);

    mientrasOtraPeticion($activar, $this->borrar, 'count(*)');

    sinBorradosActivos();
})->with(['inscribir', 'reactivar', 'restaurar la inscripción', 'restaurar el evento']);

it('ponerlo activo mientras otra petición lo borra', function (string $camino) {
    $activar = ($this->preparar)($camino);

    mientrasOtraPeticion($this->borrar, $activar);

    sinBorradosActivos();
})->with(['inscribir', 'reactivar', 'restaurar la inscripción', 'restaurar el evento']);

it('ya comprobado, no se puede borrar antes de que se guarde', function (string $camino) {
    $activar = ($this->preparar)($camino);

    mientrasOtraPeticion($this->borrar, $activar, 'from `participantes`');

    sinBorradosActivos();
})->with(['inscribir', 'reactivar', 'restaurar la inscripción', 'restaurar el evento']);
