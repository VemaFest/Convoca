<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Una contraseña nueva tiene que poder hashearse. bcrypt solo admite 72 BYTES y `BcryptHasher::make()`
 * lanza `InvalidArgumentException` con más (un 500, no un 422). `max:72` del validador mide
 * caracteres: en UTF-8 cada vocal acentuada y cada «ñ» pesan dos bytes, así que 37 caracteres
 * acentuados pasan `max:72` y revientan al hashear.
 *
 * Esta regla mide con `strlen()`, que cuenta bytes. El mensaje habla de caracteres y no de bytes: al
 * usuario no le sirve esa palabra. Es la única que conoce el tope; se usa en todo Form Request que
 * guarde una contraseña (alta de usuario, restablecimiento y cambio propio).
 *
 * No va en el login: ahí no se hashea, se compara, y `Hash::check()` con un valor largo no lanza.
 */
class PasswordCabeEnBcrypt implements ValidationRule
{
    public const BYTES_MAXIMOS = 72;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && strlen($value) > self::BYTES_MAXIMOS) {
            $fail('La contraseña es demasiado larga. Usá una más corta (con acentos o la «ñ» cabe un poco menos).');
        }
    }
}
