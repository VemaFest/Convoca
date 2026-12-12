<?php

use App\Http\Controllers\Web\MoldesDemoController;
use Illuminate\Support\Facades\Route;

/*
 * ANDAMIO TEMPORAL de los moldes L1 y F1. Lo carga routes/web.php solo en el
 * entorno local, ya dentro del grupo `web`. Se borra con el andamio completo.
 */
Route::middleware('auth')->prefix('moldes')->group(function (): void {
    Route::get('/listado', [MoldesDemoController::class, 'listado'])->name('moldes.listado');
    Route::get('/formulario', [MoldesDemoController::class, 'formulario'])->name('moldes.formulario');
    Route::post('/formulario', [MoldesDemoController::class, 'guardar'])->name('moldes.formulario.store');
});
