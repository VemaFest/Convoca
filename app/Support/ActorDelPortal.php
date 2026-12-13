<?php

namespace App\Support;

use Closure;

/**
 * El autor de lo que escribe el portal público, donde no hay usuario: `created_by` y `updated_by` quedan en 0
 * (decidido el 13 dic 2026). Ningún usuario tiene id 0 y esas columnas no tienen llave foránea.
 *
 * Solo vale dentro de `actuar()`: fuera de ahí, escribir sin autenticar sigue lanzando una excepción (ModelBase).
 * Es para crear y completar datos; el portal no borra ni restaura nada.
 */
final class ActorDelPortal
{
    public const ID = 0;

    private static int $nivel = 0;

    /**
     * @template T
     *
     * @param  Closure(): T  $cierre
     * @return T
     */
    public static function actuar(Closure $cierre): mixed
    {
        self::$nivel++;

        try {
            return $cierre();
        } finally {
            self::$nivel--;
        }
    }

    public static function activo(): bool
    {
        return self::$nivel > 0;
    }
}
