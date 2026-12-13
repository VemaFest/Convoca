<?php

use App\Enums\Rol;
use App\Exceptions\ReglaDeNegocio;
use App\Models\EstadoEvento;
use App\Models\EstadoInscripcion;
use App\Models\Evento;
use App\Models\Inscripcion;
use App\Models\Organizacion;
use App\Models\Pago;
use App\Models\Participante;
use App\Models\User;
use App\Services\EstadoInscripcionService;
use App\Services\EventoService;
use App\Services\PagoService;
use App\Services\ParticipanteService;
use App\Services\UserService;
use Database\Factories\InscripcionFactory;
use Database\Factories\PagoFactory;
use Database\Seeders\RolesSeeder;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

/**
 * Contar, decidir y escribir solo es seguro si el bloqueo se toma ANTES de la primera lectura. Acá hay dos
 * conexiones de verdad contra MariaDB: «otra petición» confirma su cambio justo después de la primera consulta de la
 * transacción. Si esa consulta es el bloqueo, lo que se cuenta después lo incluye; si es una lectura cualquiera (o
 * se quitó el `lockForUpdate`), REPEATABLE READ deja ver la foto vieja y la regla se rompe.
 *
 * Los datos se confirman de verdad (la otra conexión tiene que verlos), así que no usa RefreshDatabase.
 */
// La siguiente prueba normal reconstruye la base: acá quedaron filas confirmadas.
afterAll(function (): void {
    RefreshDatabaseState::$migrated = false;
});

beforeEach(function () {
    config(['database.connections.otra' => config('database.connections.'.config('database.default'))]);
    DB::purge('otra');
    DB::connection('otra')->statement('SET SESSION innodb_lock_wait_timeout = 2');

    $this->seed(RolesSeeder::class);
    $this->actingAs(User::factory()->superadministrador()->conRol(Rol::Superadministrador)->create());
    foreach ([1, 2, 3, 4] as $estado) {
        InscripcionFactory::asegurarEstado($estado);
    }
    PagoFactory::asegurarMetodo(1);
    $this->org = Organizacion::factory()->create();
    DB::table('planes')->update(['max_eventos' => null, 'max_participantes' => null]);
    $this->admin = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->evento = fn (array $datos = []) => Evento::factory()->deOrganizacion($this->org)->enEstado(EstadoEvento::ABIERTO)->create($datos);
    $this->participante = fn () => Participante::factory()->deOrganizacion($this->org)->create();
});

/**
 * @param  Closure(ConnectionInterface): mixed  $otra  lo que la otra petición confirma a mitad de camino
 * @return string|null el motivo con que se rechazó la acción, o null si pasó
 */
function mientrasOtraConfirma(Closure $otra, Closure $accion): ?string
{
    $enTransaccion = false;
    $hecho = false;

    Event::listen(TransactionBeginning::class, function () use (&$enTransaccion): void {
        $enTransaccion = true;
    });
    DB::listen(function ($consulta) use (&$enTransaccion, &$hecho, $otra): void {
        if ($enTransaccion && ! $hecho && $consulta->connectionName !== 'otra') {
            $hecho = true;
            $otra(DB::connection('otra'));
        }
    });

    try {
        $accion();
        $motivo = null;
    } catch (ReglaDeNegocio|ValidationException $error) {
        $motivo = $error->getMessage();
    }

    expect($hecho)->toBeTrue('la otra petición no llegó a correr');

    return $motivo;
}

it('cupo: no confirma dos en el último lugar', function () {
    $evento = ($this->evento)(['cupo' => 1]);
    $this->actingAs($this->admin);
    [$una, $dos] = collect([1, 2])->map(fn () => Inscripcion::factory()->deEvento($evento)->enEstado(EstadoInscripcion::PENDIENTE)->create())->all();
    $this->actingAs($this->admin);
    $una = Inscripcion::findOrFail($una->getKey());

    mientrasOtraConfirma(
        fn ($otra) => $otra->table('inscripciones')->where('id_inscripcion', $dos->getKey())->update(['id_estado_inscripcion' => EstadoInscripcion::CONFIRMADA]),
        fn () => app(EstadoInscripcionService::class)->cambiar($una, EstadoInscripcion::CONFIRMADA),
    );

    expect(DB::table('inscripciones')->where('id_estado_inscripcion', EstadoInscripcion::CONFIRMADA)->count())->toBe(1);
});

it('saldo: dos pagos no se reparten la misma deuda', function () {
    $evento = ($this->evento)();
    $inscripcion = Inscripcion::factory()->deEvento($evento)->enEstado(EstadoInscripcion::PENDIENTE)->create();
    DB::table('inscripciones')->update(['monto' => 100]);
    $anulado = Pago::factory()->deInscripcion($inscripcion)->create(['monto' => 100]);
    $this->actingAs($this->admin);
    Pago::findOrFail($anulado->getKey())->delete();
    $inscripcion = Inscripcion::findOrFail($inscripcion->getKey());

    $motivo = mientrasOtraConfirma(
        fn ($otra) => $otra->table('pagos')->update(['deleted_at' => null]),
        fn () => app(PagoService::class)->registrar($inscripcion, ['id_metodo_pago' => 1, 'monto' => '100', 'fecha_pago' => now()->toDateString()]),
    );

    expect($motivo)->toContain('El saldo es de L 0.00')->and(DB::table('pagos')->whereNull('deleted_at')->count())->toBe(1);
});

it('límite de participantes del plan', function () {
    DB::table('planes')->update(['max_participantes' => 1]);
    $borrado = ($this->participante)();
    $this->actingAs($this->admin);
    Participante::findOrFail($borrado->getKey())->delete();

    $motivo = mientrasOtraConfirma(
        fn ($otra) => $otra->table('participantes')->update(['deleted_at' => null]),
        fn () => app(ParticipanteService::class)->crear(['nombres' => 'Ana', 'apellidos' => 'Paz', 'id_sexo' => $borrado->id_sexo]),
    );

    expect($motivo)->toContain('permite hasta 1')->and(DB::table('participantes')->whereNull('deleted_at')->count())->toBe(1);
});

it('límite de eventos del plan', function () {
    $uno = ($this->evento)();
    $dos = ($this->evento)();
    $this->actingAs($this->admin);
    Evento::findOrFail($uno->getKey())->delete();
    Evento::findOrFail($dos->getKey())->delete();
    DB::table('planes')->update(['max_eventos' => 1]);
    $uno = Evento::withTrashed()->findOrFail($uno->getKey());

    $motivo = mientrasOtraConfirma(
        fn ($otra) => $otra->table('eventos')->where('id_evento', $dos->getKey())->update(['deleted_at' => null]),
        fn () => app(EventoService::class)->restaurar($uno),
    );

    expect($motivo)->toContain('permite hasta 1')->and(DB::table('eventos')->whereNull('deleted_at')->count())->toBe(1);
});

it('último administrador de la organización', function () {
    $otroAdmin = User::factory()->deOrganizacion($this->org)->conRol(Rol::AdministradorOrganizacion)->create();
    $this->actingAs($this->admin);

    $motivo = mientrasOtraConfirma(
        fn ($otra) => $otra->table('model_has_roles')->where('model_id', $this->admin->id)->delete(),
        fn () => app(UserService::class)->actualizar(User::findOrFail($otroAdmin->id), ['name' => 'X'], [Rol::Organizador->value]),
    );

    expect($motivo)->toContain('Administrador de organización')
        ->and(DB::table('model_has_roles')->where('model_id', $otroAdmin->id)->count())->toBe(1);
});
