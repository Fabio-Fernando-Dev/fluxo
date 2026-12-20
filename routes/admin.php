<?php

use App\Http\Controllers\Admin\LinkAcessoController;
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
        Route::post('usuarios/{usuario}/aprovar', [UsuarioController::class, 'aprovar'])->name('usuarios.aprovar');
        Route::post('usuarios/{usuario}/recusar', [UsuarioController::class, 'recusar'])->name('usuarios.recusar');
        Route::post('usuarios/{usuario}/link-senha', [UsuarioController::class, 'gerarLinkSenha'])->name('usuarios.link-senha');

        Route::post('convites', [LinkAcessoController::class, 'convidar'])->name('convites.store');
        Route::post('links/{link}/revogar', [LinkAcessoController::class, 'revogar'])->name('links.revogar');
    });
