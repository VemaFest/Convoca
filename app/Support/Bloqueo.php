<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * La forma «verificar o contar algo relacionado, decidir, escribir» (CLAUDE.md §3.1.1): primero se bloquea la fila
 * relacionada, después se verifica bajo ese bloqueo y recién entonces se escribe. Quien borra y quien usa bloquean
 * la misma fila; bloquear de un solo lado no alcanza.
 *
 * - `sobre()`: la fila ya se tiene (la que se borra, el evento que se cambia).
 * - `vigente()`: el dato llega como id y hay que ver que siga sirviendo (la sede elegida, el plan elegido).
 *
 * Un bloqueo lee siempre lo último confirmado. Un conteo suelto, no: ve la foto de la primera lectura sin bloqueo
 * de la transacción, así que todo bloqueo va antes de contar.
 *
 * Orden para no trabarse entre sí: organización → evento → tipo → sede → participante, y plan → tarifa.
 */
final class Bloqueo
{
    /**
     * Abre una transacción, bloquea las filas en ese orden y corre `$accion`.
     *
     * @template T
     *
     * @param  list<Model>  $filas
     * @param  Closure(): T  $accion
     * @return T
     */
    public static function sobre(array $filas, Closure $accion): mixed
    {
        return DB::transaction(function () use ($filas, $accion): mixed {
            foreach ($filas as $fila) {
                self::tomar($fila);
            }

            return $accion();
        });
    }

    /**
     * Bloquea la fila y vuelve a cargar el modelo con lo que hay AHORA: lo que se leyó antes de esperar el bloqueo
     * no vale. Pierde los cambios sin guardar, así que se llama antes de `fill()`. Solo dentro de una transacción.
     */
    public static function tomar(Model $fila): void
    {
        $actual = $fila->newQueryWithoutScopes()->whereKey($fila->getKey())->lockForUpdate()->firstOrFail();

        $fila->setRawAttributes($actual->getAttributes(), true);
        $fila->setRelations([]);
    }

    /**
     * Bloquea lo que la consulta encuentre; null si ya no sirve (borrado, o de otra organización por el scope del
     * modelo). Solo dentro de una transacción.
     *
     * @template M of Model
     *
     * @param  Builder<M>  $consulta
     * @return M|null
     */
    public static function vigente(Builder $consulta): ?Model
    {
        return $consulta->lockForUpdate()->first();
    }
}
