<?php

namespace App\Http\Requests\Perfil;

use App\Rules\PasswordCabeEnBcrypt;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Cambio de la contraseña propia (RF-MT-14). Exige la contraseña actual: una sesión o un token robados
 * no bastan para quedarse con la cuenta. Como acá se puede adivinar la contraseña actual, los fallos se
 * limitan por usuario (5 por minuto), igual que en el login.
 */
class CambiarPasswordRequest extends FormRequest
{
    public const FALLOS_POR_MINUTO = 5;

    public function authorize(): bool
    {
        if (RateLimiter::tooManyAttempts($this->clave(), self::FALLOS_POR_MINUTO)) {
            $segundos = RateLimiter::availableIn($this->clave());

            throw new ThrottleRequestsException(
                "Demasiados intentos. Probá de nuevo en {$segundos} segundos.",
                null,
                ['Retry-After' => $segundos],
            );
        }

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', $this->laActualEsCorrecta(...)],
            'password' => ['required', 'string', 'min:8', new PasswordCabeEnBcrypt, 'confirmed', 'different:current_password'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.different' => 'La contraseña nueva tiene que ser distinta de la actual.',
        ];
    }

    public function limpiarIntentos(): void
    {
        RateLimiter::clear($this->clave());
    }

    private function laActualEsCorrecta(string $atributo, mixed $valor, Closure $fallar): void
    {
        if (is_string($valor) && Hash::check($valor, $this->user()->getAuthPassword())) {
            return;
        }

        RateLimiter::hit($this->clave(), 60);
        $fallar('La contraseña actual no es correcta.');
    }

    private function clave(): string
    {
        return 'perfil-password|'.$this->user()->getAuthIdentifier();
    }
}
