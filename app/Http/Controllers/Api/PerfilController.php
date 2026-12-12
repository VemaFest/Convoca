<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Perfil\CambiarPasswordRequest;
use App\Services\PerfilService;
use Illuminate\Http\Response;

/**
 * Cambio de la contraseña propia por la API (RF-MT-14). Conserva el token con el que se hace la
 * petición y revoca los demás.
 */
class PerfilController extends Controller
{
    public function cambiarPassword(CambiarPasswordRequest $request, PerfilService $perfil): Response
    {
        $perfil->cambiarPassword($request->user(), $request->validated('password'), null, $request->user()->currentAccessToken()?->id);
        $request->limpiarIntentos();

        return response()->noContent();
    }
}
