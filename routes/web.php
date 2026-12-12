<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\MoldesDemoController;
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
});

/*
 * ANDAMIO TEMPORAL: pantallas de los moldes L1 y F1 (docs/diseno.md §5) con datos
 * ficticios en memoria. Solo se registran en el entorno local. Se borra cuando el
 * módulo 0 tenga el listado y el formulario reales de planes: ver docs/plan-commits.md.
 */
if (app()->isLocal()) {
    Route::middleware('auth')->prefix('moldes')->group(function (): void {
        Route::get('/listado', [MoldesDemoController::class, 'listado'])->name('moldes.listado');
        Route::get('/formulario', [MoldesDemoController::class, 'formulario'])->name('moldes.formulario');
        Route::post('/formulario', [MoldesDemoController::class, 'guardar'])->name('moldes.formulario.store');
    });
}
