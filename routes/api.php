<?php

use App\Http\Controllers\Api\AuthController;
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

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
});
