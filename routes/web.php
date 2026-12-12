<?php

use App\Http\Controllers\Web\AuthController;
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
