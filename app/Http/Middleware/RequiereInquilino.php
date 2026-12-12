<?php

namespace App\Http\Middleware;

use App\Support\Inquilino;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Para las rutas de entidades con dueño: tiene que haber un inquilino. Un usuario
 * de organización siempre lo tiene; el Superadministrador, solo si entró a una
 * organización desde el listado. Sin él, se le explica qué hacer en vez de
 * mostrarle una pantalla vacía.
 */
class RequiereInquilino
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Inquilino::id() !== null) {
            return $next($request);
        }

        $mensaje = 'Entrá primero a una organización para trabajar con sus datos.';

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => $mensaje], 409);
        }

        return redirect()->route('organizaciones.index')->with('aviso', $mensaje);
    }
}
