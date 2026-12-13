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
use App\Services\EventoService;
use App\Services\InscripcionService;
use App\Services\ParticipanteService;
use Database\Factories\InscripcionFactory;
use Database\Seeders\RolesSeeder;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    foreach ([1, 2, 3, 4] as $estado) {
        InscripcionFactory::asegurarEstado($estado);
    }
    $org = Organizacion::factory()->create();
    $org->plan->update(['max_eventos' => null, 'max_participantes' => null]);
    $this->admin = User::factory()->deOrganizacion($org)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->ana = Participante::factory()->deOrganizacion($org)->create(['nombres' => 'Ana', 'apellidos' => 'Paz']);
    $this->evento = fn (int $estado = EstadoEvento::ABIERTO) => Evento::factory()->deOrganizacion($org)->enEstado($estado)->create(['cupo' => 10]);
    $this->inscribir = fn (Evento $evento, int $estado = EstadoInscripcion::PENDIENTE) => Inscripcion::factory()->deEvento($evento)->deParticipante($this->ana)->enEstado($estado)->create();
    $this->actingAs($this->admin);
    $this->borrado = fn () => Participante::withTrashed()->findOrFail($this->ana->getKey())->trashed();
});

it('no se borra con una inscripción activa en un evento sin terminar', function (int $estadoEvento, int $estadoInscripcion) {
    ($this->inscribir)(($this->evento)($estadoEvento), $estadoInscripcion);

    $this->from(route('participantes.index'))->delete(route('participantes.destroy', $this->ana))
        ->assertRedirect(route('participantes.index'))
        ->assertSessionHas('error', 'No se puede eliminar a Ana Paz: tiene 1 inscripción activa en eventos sin terminar. Cancelala o mandala a la papelera primero.');
    expect(($this->borrado)())->toBeFalse();
})->with([
    'borrador' => [EstadoEvento::BORRADOR, EstadoInscripcion::PENDIENTE],
    'abierto, confirmada' => [EstadoEvento::ABIERTO, EstadoInscripcion::CONFIRMADA],
    'cerrado, en espera' => [EstadoEvento::CERRADO, EstadoInscripcion::LISTA_ESPERA],
]);

it('sí se borra si lo que queda no está activo', function (Closure $preparar) {
    $preparar->call($this);

    $this->delete(route('participantes.destroy', $this->ana))->assertSessionHas('ok');
    expect(($this->borrado)())->toBeTrue();
})->with([
    'cancelada' => [function () {
        ($this->inscribir)(($this->evento)(), EstadoInscripcion::CANCELADA);
    }],
    'evento finalizado' => [function () {
        ($this->inscribir)(($this->evento)(EstadoEvento::FINALIZADO), EstadoInscripcion::CONFIRMADA);
    }],
    'evento cancelado' => [function () {
        ($this->inscribir)(($this->evento)(EstadoEvento::CANCELADO));
    }],
    'inscripción en la papelera' => [function () {
        ($this->inscribir)(($this->evento)())->delete();
    }],
    'evento en la papelera' => [function () {
        $evento = ($this->evento)();
        ($this->inscribir)($evento);
        $evento->delete();
    }],
]);

it('la API responde 422 con el motivo y el plural', function () {
    ($this->inscribir)(($this->evento)());
    ($this->inscribir)(($this->evento)());
    Sanctum::actingAs($this->admin);

    $this->deleteJson(route('api.participantes.destroy', $this->ana))->assertStatus(422)
        ->assertJson(['message' => 'No se puede eliminar a Ana Paz: tiene 2 inscripciones activas en eventos sin terminar. Cancelalas o mandalas a la papelera primero.']);
});

it('borrado el participante, nada vuelve a ponerlo activo', function (string $camino) {
    $evento = ($this->evento)();
    $inscripcion = null;
    if ($camino !== 'inscribir') {
        $inscripcion = ($this->inscribir)($evento, $camino === 'reactivar' ? EstadoInscripcion::CANCELADA : EstadoInscripcion::PENDIENTE);
    }
    match ($camino) {
        'restaurar la inscripción' => $inscripcion->delete(),
        'restaurar el evento' => $evento->delete(),
        default => null,
    };
    $comoLlego = Participante::findOrFail($this->ana->getKey());
    app(ParticipanteService::class)->eliminar(Participante::findOrFail($this->ana->getKey()));

    expect(fn () => match ($camino) {
        'inscribir' => app(InscripcionService::class)->inscribir($evento, $comoLlego, []),
        'reactivar' => app(EstadoInscripcionService::class)->cambiar(Inscripcion::findOrFail($inscripcion->getKey()), EstadoInscripcion::PENDIENTE),
        'restaurar la inscripción' => app(InscripcionService::class)->restaurar(Inscripcion::withTrashed()->findOrFail($inscripcion->getKey())),
        'restaurar el evento' => app(EventoService::class)->restaurar(Evento::withTrashed()->findOrFail($evento->getKey())),
    })->toThrow(ReglaDeNegocio::class, 'Ana Paz');
})->with(['inscribir', 'reactivar', 'restaurar la inscripción', 'restaurar el evento']);

it('un evento terminado se restaura aunque el participante ya no esté', function () {
    $evento = ($this->evento)(EstadoEvento::FINALIZADO);
    ($this->inscribir)($evento, EstadoInscripcion::CONFIRMADA);
    $evento->delete();
    app(ParticipanteService::class)->eliminar(Participante::findOrFail($this->ana->getKey()));

    app(EventoService::class)->restaurar(Evento::withTrashed()->findOrFail($evento->getKey()));

    expect(Evento::find($evento->getKey()))->not->toBeNull();
});
