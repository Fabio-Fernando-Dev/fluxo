<?php

use App\Http\Controllers\Acesso\AguardandoAprovacaoController;
use App\Http\Controllers\Acesso\ConviteController;
use App\Http\Controllers\Acesso\RedefinirSenhaController;
use Illuminate\Support\Facades\Route;

// Links de uso único entregues pelo Administrador (D14, D25).
Route::middleware('guest')->group(function () {
    Route::get('convite/{token}', [ConviteController::class, 'mostrar'])->name('convite.mostrar');
    Route::post('convite/{token}', [ConviteController::class, 'aceitar'])
        ->middleware('throttle:6,1')
        ->name('convite.aceitar');

    Route::get('redefinir-senha/{token}', [RedefinirSenhaController::class, 'mostrar'])->name('redefinir-senha.mostrar');
    Route::post('redefinir-senha/{token}', [RedefinirSenhaController::class, 'salvar'])
        ->middleware('throttle:6,1')
        ->name('redefinir-senha.salvar');
});

Route::get('aguardando-aprovacao', AguardandoAprovacaoController::class)
    ->middleware('auth')
    ->name('aguardando-aprovacao');
