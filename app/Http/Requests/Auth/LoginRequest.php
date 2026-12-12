<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Inicio de sesión (web y API). Limita los intentos FALLIDOS por usuario y por dirección IP (RF-MT-03):
 *
 * - **Por usuario**, sin importar desde qué IP: 6 fallos por minuto. Es la clave que protege una cuenta;
 *   cambiar de IP no reinicia su contador (por eso no es la clave «usuario|IP» de Breeze, que sí se
 *   reinicia al cambiar de IP). Cuenta también los usuarios que no existen, sin delatar cuáles existen.
 * - **Por IP**: 20 fallos por minuto en total, para frenar a quien prueba muchos usuarios. Es más alto
 *   que el de usuario a propósito: si fuera igual, agotar los intentos de un usuario bloquearía a todos
 *   los demás que entran desde la misma red (una oficina, un NAT).
 *
 * Solo cuentan los fallos; un acceso correcto limpia el contador de ese usuario (no el de la IP). Los dos
 * controladores comparten estos contadores. El límite se revisa antes de mirar la contraseña.
 */
class LoginRequest extends FormRequest
{
    public const FALLOS_POR_USUARIO = 6;

    public const FALLOS_POR_IP = 20;

    public const SEGUNDOS = 60;

    /**
     * @throws ThrottleRequestsException con 429 y la cabecera Retry-After
     */
    public function asegurarSinLimite(): void
    {
        foreach ([[$this->claveDeUsuario(), self::FALLOS_POR_USUARIO], [$this->claveDeIp(), self::FALLOS_POR_IP]] as [$clave, $maximo]) {
            if (RateLimiter::tooManyAttempts($clave, $maximo)) {
                $segundos = RateLimiter::availableIn($clave);

                throw new ThrottleRequestsException(
                    "Demasiados intentos de inicio de sesión. Probá de nuevo en {$segundos} segundos.",
                    null,
                    ['Retry-After' => $segundos],
                );
            }
        }
    }

    public function registrarFallo(): void
    {
        RateLimiter::hit($this->claveDeUsuario(), self::SEGUNDOS);
        RateLimiter::hit($this->claveDeIp(), self::SEGUNDOS);
    }

    /** Un acceso correcto reinicia el contador de ese usuario; el de la IP sigue su curso. */
    public function limpiarIntentos(): void
    {
        RateLimiter::clear($this->claveDeUsuario());
    }

    /**
     * Sin mayúsculas ni acentos: «Ana», «ANA» y «Aná» son el mismo contador. Sin la IP, a propósito.
     */
    private function claveDeUsuario(): string
    {
        // El trim() es redundante solo mientras TrimStrings esté en la pila de middleware (hoy ya recorta
        // la entrada). Se deja para que la clave no cambie si algún día ese middleware desaparece.
        return 'login-usuario|'.Str::lower(Str::transliterate(trim((string) $this->input('username'))));
    }

    private function claveDeIp(): string
    {
        return 'login-ip|'.$this->ip();
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }
}
