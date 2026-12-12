<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas de la API (prefijo /api, agregado por Laravel)
|--------------------------------------------------------------------------
|
| Las rutas de negocio van dentro del grupo protegido por Sanctum y con
| límite de solicitudes. Las únicas rutas públicas son el login y, más
| adelante, el portal público. Ninguna entidad se registra fuera del grupo.
|
*/

Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function (): void {
    //
});
