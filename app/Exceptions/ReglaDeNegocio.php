<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Una regla de negocio que impide la operación (por ejemplo, borrar un plan que
 * alguna organización usa). Lleva el mensaje que le dice a la persona qué hacer.
 *
 * Se lanza desde los servicios, así que web y API comparten la misma regla: la
 * web vuelve atrás con el aviso en rojo y la API responde 422 con el mensaje.
 */
class ReglaDeNegocio extends RuntimeException
{
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], 422);
        }

        return back()->with('error', $this->getMessage());
    }
}
