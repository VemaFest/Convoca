<?php

use App\Enums\Rol;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Pago;
use App\Models\Participante;
use App\Models\User;
use App\Services\EstadoInscripcionService;
use App\Services\InscripcionService;
use App\Services\PagoService;
use Database\Factories\InscripcionFactory;
use Database\Factories\PagoFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

/**
 * En REPEATABLE READ, la primera lectura sin bloqueo de una transacción fija lo que se ve después. Si se lee algo
 * antes de bloquear el evento, el cupo y el saldo que se consultan luego pueden ser viejos y dos peticiones a la
 * vez se llevan el mismo lugar. Con una sola conexión no se simula la carrera: se exige el orden que la evita.
 */
beforeEach(function () {
    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    foreach ([1, 2, 3, 4] as $estado) {
        InscripcionFactory::asegurarEstado($estado);
    }
    PagoFactory::asegurarMetodo(1);
    $org = Organizacion::factory()->create();
    $this->participante = Participante::factory()->deOrganizacion($org)->create();
    $this->evento = Evento::factory()->deOrganizacion($org)->enEstado(EstadoEvento::ABIERTO)->create(['costo' => 500]);
    $this->inscripcion = Inscripcion::factory()->deEvento($this->evento)->enEstado(EstadoInscripcion::PENDIENTE)->create();
    DB::table('inscripciones')->update(['monto' => 500]);
    $this->actingAs(User::factory()->deOrganizacion($org)->conRol(Rol::AdministradorOrganizacion)->create());
});

/** @return list<string> la primera consulta de cada transacción que abre la operación */
function primeraConsultaDeCadaTransaccion(Closure $operacion): array
{
    $nivel = DB::transactionLevel();
    $esperando = false;
    $primeras = [];

    Event::listen(TransactionBeginning::class, function () use ($nivel, &$esperando): void {
        $esperando = $esperando || DB::transactionLevel() === $nivel + 1;
    });
    DB::listen(function ($consulta) use (&$esperando, &$primeras): void {
        if ($esperando) {
            $primeras[] = $consulta->sql;
            $esperando = false;
        }
    });

    $operacion();

    return $primeras;
}

it('lo primero de la transacción es bloquear el evento', function (string $operacion) {
    // Recién leídos, sin relaciones cargadas: como llegan de la ruta.
    $inscripcion = fn () => Inscripcion::withTrashed()->findOrFail($this->inscripcion->getKey());
    $pago = fn () => Pago::withTrashed()->firstOrFail();

    if (str_contains($operacion, 'pago') && $operacion !== 'registrar pago') {
        app(PagoService::class)->registrar($inscripcion(), ['id_metodo_pago' => 1, 'monto' => '1', 'fecha_pago' => now()->toDateString()]);
    }
    if ($operacion === 'restaurar pago') {
        app(PagoService::class)->anular($pago());
    }
    if ($operacion === 'restaurar') {
        app(InscripcionService::class)->eliminar($inscripcion());
    }

    $accion = match ($operacion) {
        'inscribir' => fn ($evento, $participante) => app(InscripcionService::class)->inscribir($evento, $participante, []),
        'cambiar estado' => fn () => app(EstadoInscripcionService::class)->cambiar($inscripcion(), EstadoInscripcion::CONFIRMADA),
        'exonerar' => fn () => app(InscripcionService::class)->exonerar($inscripcion(), 'Beca'),
        'eliminar' => fn () => app(InscripcionService::class)->eliminar($inscripcion()),
        'restaurar' => fn () => app(InscripcionService::class)->restaurar($inscripcion()),
        'registrar pago' => fn () => app(PagoService::class)->registrar($inscripcion(), ['id_metodo_pago' => 1, 'monto' => '1', 'fecha_pago' => now()->toDateString()]),
        'anular pago' => fn () => app(PagoService::class)->anular($pago()),
        'restaurar pago' => fn () => app(PagoService::class)->restaurar($pago()),
    };
    $primeras = primeraConsultaDeCadaTransaccion(fn () => $accion($this->evento, $this->participante));

    expect($primeras)->toHaveCount(1)->and($primeras[0])->toContain('`eventos`')->toEndWith('for update');
})->with(['inscribir', 'cambiar estado', 'exonerar', 'eliminar', 'restaurar', 'registrar pago', 'anular pago', 'restaurar pago']);
