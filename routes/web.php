<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\PlanController;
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
    Route::resource('planes', PlanController::class)->parameters(['planes' => 'plan'])->only(['index', 'create', 'store', 'show', 'edit', 'update'])->whereNumber('plan');
});

/*
 * ANDAMIO TEMPORAL: pantallas de los moldes L1 y F1 (docs/diseno.md §5) con datos
 * ficticios en memoria. Solo se registran en el entorno local. Se borra cuando el
 * módulo 0 tenga el listado y el formulario reales de planes: ver docs/plan-commits.md.
 * Las rutas viven en routes/moldes.php.
 */
if (app()->isLocal()) {
    require __DIR__.'/moldes.php';
}
