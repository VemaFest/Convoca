<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\PlanController;
use App\Http\Controllers\Web\PlanTarifaController;
use App\Http\Controllers\Web\PreferenciaController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/inicio');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::view('/inicio', 'inicio')->name('inicio');
    Route::post('/preferencias/menu', [PreferenciaController::class, 'menu'])->name('preferencias.menu');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    // Antes del resource: «papelera» no debe caer en planes/{plan}.
    Route::get('planes/papelera', [PlanController::class, 'papelera'])->name('planes.papelera');
    Route::get('planes/{plan}/eliminar', [PlanController::class, 'eliminar'])->whereNumber('plan')->name('planes.eliminar');
    Route::post('planes/{plan}/restaurar', [PlanController::class, 'restaurar'])->whereNumber('plan')->withTrashed()->name('planes.restaurar');
    // Las tarifas se alcanzan siempre a través de su plan: no hay listado global.
    Route::resource('planes.tarifas', PlanTarifaController::class)
        ->parameters(['planes' => 'plan'])
        ->only(['index', 'create', 'store', 'edit', 'update'])
        ->whereNumber(['plan', 'tarifa'])
        ->scoped();
    Route::resource('planes', PlanController::class)->parameters(['planes' => 'plan'])->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])->whereNumber('plan');
});
