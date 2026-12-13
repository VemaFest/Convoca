<?php

use App\Exceptions\ReglaDeNegocio;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;

/**
 * La segunda conexión a la misma base de pruebas. Espera poco: si queda bloqueada, es que la primera tiene el
 * candado, que es lo correcto.
 */
function prepararOtraConexion(): void
{
    config(['database.connections.otra' => config('database.connections.'.config('database.default'))]);
    DB::purge('otra');
    DB::connection('otra')->statement('SET SESSION innodb_lock_wait_timeout = 1');
}

/**
 * Corre `$accion` y, a mitad de camino, `$otra` como si fuera otra petición: con la segunda conexión por omisión, así
 * que puede llamar a los servicios de verdad. Lo que la otra no logra (quedó esperando el bloqueo, o una regla la
 * rechazó) no es un fallo: la prueba afirma después cómo quedó la base.
 *
 * @param  Closure(ConnectionInterface): mixed  $otra
 * @param  string|null  $tras  entra después de la primera consulta de `$accion` que contenga este texto; sin él,
 *                             después de la primera consulta de su transacción (que tiene que ser el bloqueo)
 * @return string|null el motivo con que se rechazó `$accion`, o null si pasó
 */
function mientrasOtraPeticion(Closure $otra, Closure $accion, ?string $tras = null): ?string
{
    $original = DB::getDefaultConnection();
    $enTransaccion = false;
    $hecho = false;
    $fallo = null;

    Event::listen(TransactionBeginning::class, function () use (&$enTransaccion): void {
        $enTransaccion = true;
    });
    DB::listen(function ($consulta) use (&$enTransaccion, &$hecho, &$fallo, $otra, $tras, $original): void {
        $toca = $tras === null ? $enTransaccion : str_contains($consulta->sql, $tras);

        if ($hecho || ! $toca || $consulta->connectionName === 'otra') {
            return;
        }

        $hecho = true;
        DB::setDefaultConnection('otra');

        try {
            $otra(DB::connection('otra'));
        } catch (ReglaDeNegocio|ValidationException) {
            // La rechazó una regla: no escribió.
        } catch (Throwable $error) {
            $fallo = str_contains($error->getMessage(), 'Lock wait timeout') ? null : $error;
        } finally {
            DB::setDefaultConnection($original);
        }
    });

    try {
        $accion();
        $motivo = null;
    } catch (ReglaDeNegocio|ValidationException $error) {
        $motivo = $error->getMessage();
    }

    if ($fallo !== null) {
        throw $fallo;
    }

    expect($hecho)->toBeTrue('la otra petición no llegó a entrar: no hay un punto donde bloquear');

    return $motivo;
}
