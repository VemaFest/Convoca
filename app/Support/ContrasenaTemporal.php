<?php

namespace App\Support;

/**
 * RN-32: la contraseña que el sistema genera para el primer administrador de una organización. Al azar y sin los
 * caracteres que se confunden al copiarla a mano (0/O, 1/l/I).
 */
final class ContrasenaTemporal
{
    public const ALFABETO = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public const LARGO = 14;

    public static function generar(): string
    {
        $ultimo = strlen(self::ALFABETO) - 1;
        $contrasena = '';

        for ($i = 0; $i < self::LARGO; $i++) {
            $contrasena .= self::ALFABETO[random_int(0, $ultimo)];
        }

        return $contrasena;
    }
}
