<?php

use App\Enums\Rol;
use App\Exceptions\ReglaDeNegocio;
use App\Models\ComiteEvento;
use App\Models\ComiteMiembro;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Participante;
use App\Models\RolComite;
use App\Models\TareaComite;
use App\Models\User;
use App\Services\ComiteMiembroService;
use App\Services\ComiteService;
use App\Services\EventoEstadoService;
use App\Services\EventoService;
use App\Services\ParticipanteService;
use App\Services\TareaService;
use Database\Factories\ComiteMiembroFactory;
use Database\Factories\TareaComiteFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    $this->org = Organizacion::factory()->create();
    // Deja en el catálogo el estado al que la otra petición va a pasar el evento.
    Evento::factory()->deOrganizacion($this->org)->enEstado(EstadoEvento::CANCELADO)->create();
    $this->evento = Evento::factory()->deOrganizacion($this->org)->enEstado(EstadoEvento::ABIERTO)->create();
    $this->actingAs(User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create());
});

it('comités: no se crea en un evento que otra petición ya canceló', function () {
    $comoLlego = Evento::findOrFail($this->evento->getKey());
    app(EventoEstadoService::class)->cambiar(Evento::findOrFail($this->evento->getKey()), EstadoEvento::CANCELADO);

    expect(fn () => app(ComiteService::class)->crear($comoLlego, ['nombre_comite' => 'Tarde']))->toThrow(ReglaDeNegocio::class)
        ->and(DB::table('comites_evento')->count())->toBe(0);
});

it('comités: el evento no se cancela entre que se comprueba y se crea', function () {
    mientrasOtraPeticion(
        fn () => app(EventoEstadoService::class)->cambiar(Evento::findOrFail($this->evento->getKey()), EstadoEvento::CANCELADO),
        fn () => app(ComiteService::class)->crear(Evento::findOrFail($this->evento->getKey()), ['nombre_comite' => 'A la vez']),
    );

    expect(DB::table('comites_evento')->count())->toBe(1)
        ->and(DB::table('eventos')->where('id_evento', $this->evento->getKey())->value('id_estado_evento'))->toBe(EstadoEvento::ABIERTO);
});

it('comités: no se edita ni se borra en un evento que otra petición ya canceló', function (string $verbo) {
    $comite = app(ComiteService::class)->crear(Evento::findOrFail($this->evento->getKey()), ['nombre_comite' => 'Original']);
    $comite->load('evento');
    app(EventoEstadoService::class)->cambiar(Evento::findOrFail($this->evento->getKey()), EstadoEvento::CANCELADO);
    $servicio = app(ComiteService::class);

    expect(fn () => $verbo === 'editar' ? $servicio->actualizar($comite, ['nombre_comite' => 'Tarde']) : $servicio->eliminar($comite))->toThrow(ReglaDeNegocio::class)
        ->and(DB::table('comites_evento')->where('nombre_comite', 'Original')->whereNull('deleted_at')->count())->toBe(1);
})->with(['editar', 'borrar']);

it('miembros: no se suma a un comité que otra petición ya mandó a la papelera, ni a quien ya se eliminó', function (string $que) {
    ComiteMiembroFactory::asegurarRol(RolComite::MIEMBRO);
    $comite = app(ComiteService::class)->crear(Evento::findOrFail($this->evento->getKey()), ['nombre_comite' => 'Original']);
    $persona = Participante::factory()->deOrganizacion($this->org)->create();
    $comoLlego = ComiteEvento::findOrFail($comite->getKey());

    if ($que === 'comité') {
        app(ComiteService::class)->eliminar(ComiteEvento::findOrFail($comite->getKey()));
    } else {
        $persona->delete();
    }

    expect(fn () => app(ComiteMiembroService::class)->agregar($comoLlego, $persona->getKey(), RolComite::MIEMBRO))
        ->toThrow($que === 'comité' ? ReglaDeNegocio::class : ValidationException::class)
        ->and(DB::table('comite_miembros')->count())->toBe(0);
})->with(['comité', 'persona']);

it('miembros: no queda en un comité alguien que se elimina a la vez', function (string $primero) {
    ComiteMiembroFactory::asegurarRol(RolComite::MIEMBRO);
    $comite = app(ComiteService::class)->crear(Evento::findOrFail($this->evento->getKey()), ['nombre_comite' => 'Original']);
    $persona = Participante::factory()->deOrganizacion($this->org)->create();
    $sumar = fn () => app(ComiteMiembroService::class)->agregar(ComiteEvento::findOrFail($comite->getKey()), $persona->getKey(), RolComite::MIEMBRO);
    $eliminar = fn () => app(ParticipanteService::class)->eliminar(Participante::findOrFail($persona->getKey()));

    $primero === 'sumar'
        ? mientrasOtraPeticion($eliminar, $sumar, 'from `participantes`')
        : mientrasOtraPeticion($sumar, $eliminar);

    $eliminada = DB::table('participantes')->where('id_participante', $persona->getKey())->value('deleted_at') !== null;
    expect($eliminada && DB::table('comite_miembros')->whereNull('deleted_at')->count() > 0)->toBeFalse();
})->with(['sumar', 'eliminar']);

it('tareas: no queda a cargo de alguien a quien se quita a la vez', function (string $primero) {
    ComiteMiembroFactory::asegurarRol(RolComite::MIEMBRO);
    TareaComiteFactory::asegurarEstado(1);
    $comite = app(ComiteService::class)->crear(Evento::findOrFail($this->evento->getKey()), ['nombre_comite' => 'Original']);
    $miembro = app(ComiteMiembroService::class)->agregar($comite, Participante::factory()->deOrganizacion($this->org)->create()->getKey(), RolComite::MIEMBRO);
    $crear = fn () => app(TareaService::class)->crear(ComiteEvento::findOrFail($comite->getKey()), ['titulo' => 'X'], $miembro->getKey());
    $quitar = fn () => app(ComiteMiembroService::class)->eliminar(ComiteMiembro::findOrFail($miembro->getKey()));

    $primero === 'crear'
        ? mientrasOtraPeticion($quitar, $crear, 'from `comite_miembros`')
        : mientrasOtraPeticion($crear, $quitar, 'from `tareas_comite`');

    $quitado = DB::table('comite_miembros')->where('id_miembro', $miembro->getKey())->value('deleted_at') !== null;
    expect($quitado && DB::table('tareas_comite')->whereNotNull('id_miembro')->count() > 0)->toBeFalse();
})->with(['crear', 'quitar']);

it('tareas: completar no pisa una cancelación hecha a la vez', function () {
    ComiteMiembroFactory::asegurarRol(RolComite::MIEMBRO);
    foreach ([1, 2, 3, 4] as $estado) {
        TareaComiteFactory::asegurarEstado($estado);
    }
    $comite = app(ComiteService::class)->crear(Evento::findOrFail($this->evento->getKey()), ['nombre_comite' => 'Original']);
    $tarea = app(TareaService::class)->crear($comite, ['titulo' => 'X'], null);
    app(TareaService::class)->cambiarEstado($tarea, 2);
    $cancelada = false;

    mientrasOtraPeticion(
        function () use ($tarea, &$cancelada): void {
            app(TareaService::class)->cambiarEstado(TareaComite::findOrFail($tarea->getKey()), 4);
            $cancelada = true;
        },
        fn () => app(TareaService::class)->cambiarEstado(TareaComite::findOrFail($tarea->getKey()), 3),
        'from `tareas_comite` where `tareas_comite`.`id_tarea` = ? and exists',
    );

    // Si la cancelación llegó a escribirse, completar no puede haberla pisado.
    expect(DB::table('tareas_comite')->value('id_estado_tarea'))->toBe($cancelada ? 4 : 3);
});

it('tareas: no se cambia el estado de una que se elimina a la vez', function () {
    foreach ([1, 2] as $estado) {
        TareaComiteFactory::asegurarEstado($estado);
    }
    $comite = app(ComiteService::class)->crear(Evento::findOrFail($this->evento->getKey()), ['nombre_comite' => 'Original']);
    $tarea = app(TareaService::class)->crear($comite, ['titulo' => 'X'], null);
    $leida = TareaComite::findOrFail($tarea->getKey());
    app(TareaService::class)->eliminar(TareaComite::findOrFail($tarea->getKey()));

    expect(fn () => app(TareaService::class)->cambiarEstado($leida, 2))->toThrow(ReglaDeNegocio::class, 'Esa tarea ya no está')
        ->and(DB::table('tareas_comite')->value('id_estado_tarea'))->toBe(1);
});

it('duplicar: no copia a alguien que se elimina a la vez', function (string $tras) {
    ComiteMiembroFactory::asegurarRol(RolComite::MIEMBRO);
    // De origen Finalizado, para que estar en su comité no impida eliminar a la persona. La copia nace en Borrador:
    // los dos estados tienen que estar en el catálogo.
    Evento::factory()->deOrganizacion($this->org)->enEstado(EstadoEvento::FINALIZADO)->create();
    Evento::factory()->deOrganizacion($this->org)->create();
    $comite = app(ComiteService::class)->crear(Evento::findOrFail($this->evento->getKey()), ['nombre_comite' => 'Original']);
    $persona = Participante::factory()->deOrganizacion($this->org)->create();
    app(ComiteMiembroService::class)->agregar($comite, $persona->getKey(), RolComite::MIEMBRO);
    DB::table('eventos')->where('id_evento', $this->evento->getKey())->update(['id_estado_evento' => EstadoEvento::FINALIZADO]);

    mientrasOtraPeticion(
        fn () => app(ParticipanteService::class)->eliminar(Participante::findOrFail($persona->getKey())),
        fn () => app(EventoService::class)->duplicar(Evento::findOrFail($this->evento->getKey())),
        $tras,
    );

    $borrada = DB::table('participantes')->where('id_participante', $persona->getKey())->value('deleted_at') !== null;
    $enLaCopia = DB::table('comite_miembros')->join('comites_evento', 'comites_evento.id_comite', '=', 'comite_miembros.id_comite')
        ->where('id_evento', '!=', $this->evento->getKey())->where('id_participante', $persona->getKey())->exists();
    expect($borrada && $enLaCopia)->toBeFalse();
})->with(['antes de bloquear a la gente' => 'from `comite_miembros`', 'después' => 'from `participantes`']);
