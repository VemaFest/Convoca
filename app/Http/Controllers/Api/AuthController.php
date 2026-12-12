<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Horas de vida del token personal de Sanctum.
     */
    private const TOKEN_HOURS = 2;

    /**
     * Valida usuario y contraseña y entrega un token Bearer de dos horas.
     * El error es genérico para no revelar si el usuario existe.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $request->asegurarSinLimite();

        $user = User::where('username', $request->validated('username'))->first();

        $passwordIsValid = Hash::check(
            $request->validated('password'),
            $user?->password ?? Hash::make(bin2hex(random_bytes(8))),
        );

        if ($user === null || ! $passwordIsValid) {
            $request->registrarFallo();

            return response()->json(['message' => 'Credenciales inválidas.'], 401);
        }

        $request->limpiarIntentos();

        // RF-MT-06: sin token para una organización suspendida o vencida. 403, no 401: las credenciales son válidas.
        if (($motivo = $user->motivoDeNegacionPorOrganizacion()) !== null) {
            return response()->json(['message' => $motivo], 403);
        }

        $expiresAt = now()->addHours(self::TOKEN_HOURS);
        $token = $user->createToken('api', ['*'], $expiresAt);

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
        ]);
    }

    /**
     * Datos del usuario autenticado por el token.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
            ],
        ]);
    }

    /**
     * Revoca solo el token con el que se hizo la petición.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }
}
