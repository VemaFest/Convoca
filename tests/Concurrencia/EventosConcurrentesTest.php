<?php

use App\Enums\Rol;
use App\Exceptions\ReglaDeNegocio;
use App\Models\ActividadEvento;
use App\Models\EstadoEvento;
use App\Models\Evento;
use App\Models\Organizacion;
use App\Models\Sede;
use App\Models\TipoEvento;
use App\Models\User;
use App\Services\ActividadService;
use App\Services\EventoEstadoService;
use App\Services\EventoService;
use App\Services\SedeService;
use App\Services\TipoEventoService;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    $this->org = Organizacion::factory()->create();
    DB::table('planes')->update(['max_eventos' => null]);
    foreach ([1, 2, 3, 4, 5] as $estado) {
        Evento::factory()->deOrganizacion($this->org)->enEstado($estado)->create();
    }
    $this->sede = Sede::factory()->deOrganizacion($this->org)->create();
    $this->tipo = TipoEvento::factory()->deOrganizacion($this->org)->create();
    $this->actingAs(User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create());
    $this->evento = fn (int $estado) => Evento::query()->where('id_estado_evento', $estado)->firstOrFail();
    $this->eliminarCatalogo = fn (string $cual) => $cual === 'sede'
        ? app(SedeService::class)->eliminar(Sede::findOrFail($this->sede->getKey()))
        : app(TipoEventoService::class)->eliminar(TipoEvento::findOrFail($this->tipo->getKey()));
    $this->datos = fn () => [
        'nombre_evento' => 'Nuevo', 'id_tipo_evento' => $this->tipo->getKey(), 'id_sede' => $this->sede->getKey(),
        'fecha_inicio' => '2027-05-01 08:00', 'fecha_fin' => '2027-05-02 08:00', 'costo' => '0', 'cupo' => 10,
    ];
});

/** Ningún evento sin terminar y fuera de la papelera usa una sede o un tipo borrados (RN-36). */
function sinCatalogosBorradosEnUso(): void
{
    $rotos = DB::table('eventos as e')
        ->join('catalogo_tipos_evento as t', 't.id_tipo_evento', '=', 'e.id_tipo_evento')
        ->leftJoin('sedes as s', 's.id_sede', '=', 'e.id_sede')
        ->whereNull('e.deleted_at')->whereNotIn('e.id_estado_evento', EstadoEvento::TERMINALES)
        ->where(fn ($q) => $q->whereNotNull('t.deleted_at')->orWhereNotNull('s.deleted_at'))
        ->count();

    expect($rotos)->toBe(0);
}

it('cambiar estado: no revive un evento que otra petición ya canceló', function () {
    $comoLlego = ($this->evento)(EstadoEvento::CERRADO);
    app(EventoEstadoService::class)->cambiar(Evento::findOrFail($comoLlego->getKey()), EstadoEvento::CANCELADO);

    expect(fn () => app(EventoEstadoService::class)->cambiar($comoLlego, EstadoEvento::FINALIZADO))->toThrow(ReglaDeNegocio::class);
    expect(DB::table('eventos')->where('id_evento', $comoLlego->getKey())->value('id_estado_evento'))->toBe(EstadoEvento::CANCELADO);
});

it('editar: no escribe en un evento que otra petición ya canceló', function () {
    $comoLlego = ($this->evento)(EstadoEvento::ABIERTO);
    app(EventoEstadoService::class)->cambiar(Evento::findOrFail($comoLlego->getKey()), EstadoEvento::CANCELADO);

    expect(fn () => app(EventoService::class)->actualizar($comoLlego, ['nombre_evento' => 'Tarde']))->toThrow(ReglaDeNegocio::class);
    expect(DB::table('eventos')->where('id_evento', $comoLlego->getKey())->value('nombre_evento'))->not->toBe('Tarde');
});

it('restaurar: no vuelve con un catálogo que se borra a la vez', function (string $cual) {
    $evento = app(EventoService::class)->crear(($this->datos)());
    $evento->delete();

    mientrasOtraPeticion(
        fn () => ($this->eliminarCatalogo)($cual),
        fn () => app(EventoService::class)->restaurar(Evento::withTrashed()->findOrFail($evento->getKey())),
        $cual === 'sede' ? 'from `sedes`' : 'from `catalogo_tipos_evento`',
    );

    sinCatalogosBorradosEnUso();
})->with(['sede', 'tipo']);

it('crear: no usa un catálogo que se borra a la vez', function (string $cual) {
    mientrasOtraPeticion(
        fn () => ($this->eliminarCatalogo)($cual),
        fn () => app(EventoService::class)->crear(($this->datos)()),
    );

    sinCatalogosBorradosEnUso();
})->with(['sede', 'tipo']);

it('editar: no cambia a un catálogo que se borra a la vez', function (string $cual) {
    DB::table('eventos')->update(['cupo' => 10]);
    $evento = ($this->evento)(EstadoEvento::ABIERTO);

    mientrasOtraPeticion(
        fn () => ($this->eliminarCatalogo)($cual),
        fn () => app(EventoService::class)->actualizar($evento, ($this->datos)()),
    );

    sinCatalogosBorradosEnUso();
})->with(['sede', 'tipo']);

it('crear y editar: rechazan una sede o un tipo borrados después de validar el formulario', function (string $operacion, string $cual) {
    $comoLlego = ($this->evento)(EstadoEvento::ABIERTO);
    ($this->eliminarCatalogo)($cual);

    expect(fn () => $operacion === 'editar'
        ? app(EventoService::class)->actualizar($comoLlego, ($this->datos)())
        : app(EventoService::class)->crear(($this->datos)()))
        ->toThrow(ValidationException::class);

    sinCatalogosBorradosEnUso();
})->with(['crear', 'editar'])->with(['sede', 'tipo']);

it('actividades: no se escriben en un evento que otra petición ya canceló', function (string $operacion) {
    $comoLlego = ($this->evento)(EstadoEvento::ABIERTO);
    $datos = ['titulo' => 'Charla', 'fecha_hora_inicio' => '2027-05-01 09:00', 'fecha_hora_fin' => '2027-05-01 10:00'];
    $actividad = app(ActividadService::class)->crear($comoLlego, $datos);
    if ($operacion === 'restaurar') {
        app(ActividadService::class)->eliminar($actividad);
    }
    $actividad = ActividadEvento::withTrashed()->with('evento')->findOrFail($actividad->getKey());
    app(EventoEstadoService::class)->cambiar(Evento::findOrFail($comoLlego->getKey()), EstadoEvento::CANCELADO);
    $antes = DB::table('actividades_evento')->orderBy('id_actividad')->get()->toArray();

    expect(fn () => match ($operacion) {
        'crear' => app(ActividadService::class)->crear($comoLlego, $datos),
        'actualizar' => app(ActividadService::class)->actualizar($actividad, ['titulo' => 'Tarde']),
        'eliminar' => app(ActividadService::class)->eliminar($actividad),
        'restaurar' => app(ActividadService::class)->restaurar($actividad),
    })->toThrow(ReglaDeNegocio::class);
    expect(DB::table('actividades_evento')->orderBy('id_actividad')->get()->toArray())->toEqual($antes);
})->with(['crear', 'actualizar', 'eliminar', 'restaurar']);

it('crear y editar: la sede y el tipo ya comprobados no se pueden borrar antes de guardar', function (string $operacion, string $cual) {
    DB::table('eventos')->update(['cupo' => 10]);
    $comoLlego = ($this->evento)(EstadoEvento::ABIERTO);

    mientrasOtraPeticion(
        fn () => ($this->eliminarCatalogo)($cual),
        fn () => $operacion === 'editar'
            ? app(EventoService::class)->actualizar($comoLlego, ($this->datos)())
            : app(EventoService::class)->crear(($this->datos)()),
        $cual === 'sede' ? 'from `sedes`' : 'from `catalogo_tipos_evento`',
    );

    sinCatalogosBorradosEnUso();
})->with(['crear', 'editar'])->with(['sede', 'tipo']);
