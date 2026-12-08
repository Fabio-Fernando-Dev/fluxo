<?php

use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Middleware\SomenteAdmin;
use Illuminate\Support\Facades\Route;

// Administração (D27, D52): só o Administrador global.
Route::middleware(['auth', SomenteAdmin::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::post('usuarios/{usuario}/desativar', [UsuarioController::class, 'desativar'])->name('usuarios.desativar');
        Route::post('usuarios/{usuario}/reativar', [UsuarioController::class, 'reativar'])->name('usuarios.reativar');
    });
