<?php

use App\Http\Controllers\AdministradorController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GestorController;
use App\Http\Controllers\SuperadministradorController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// Login (solo para quien NO tiene sesión)
Route::middleware('invitado')->group(function () {
    Route::get('/login', [AuthController::class, 'mostrarLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Un grupo por rol: cada middleware deja pasar únicamente a su rol.
Route::prefix('superadministrador')->name('superadministrador.')
    ->middleware('rol.superadministrador')->group(function () {
        Route::get('/panel', [SuperadministradorController::class, 'panel'])->name('panel');
    });

Route::prefix('administrador')->name('administrador.')
    ->middleware('rol.administrador')->group(function () {
        Route::get('/panel', [AdministradorController::class, 'panel'])->name('panel');
    });

Route::prefix('gestor')->name('gestor.')
    ->middleware('rol.gestor')->group(function () {
        Route::get('/panel', [GestorController::class, 'panel'])->name('panel');
    });
