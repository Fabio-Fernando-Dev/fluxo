<?php

use App\Http\Controllers\InicioController;
use App\Http\Controllers\Quadros\ArquivoDeQuadroController;
use App\Http\Controllers\Quadros\CartaoController;
use App\Http\Controllers\Quadros\ListaController;
use App\Http\Controllers\Quadros\MembroController;
use App\Http\Controllers\Quadros\QuadroController;
use Illuminate\Support\Facades\Route;

// A página "/" leva ao Início, ou ao login de quem não entrou (Q88).
Route::get('/', fn () => redirect()->route(auth()->check() ? 'inicio' : 'login'))->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('inicio', InicioController::class)->name('inicio');

    Route::post('quadros', [QuadroController::class, 'store'])->name('quadros.store');
    Route::post('quadros/importar', [ArquivoDeQuadroController::class, 'importar'])->middleware('throttle:10,1')->name('quadros.importar');
    Route::get('quadros/{quadro}', [QuadroController::class, 'show'])->name('quadros.show');
    Route::patch('quadros/{quadro}', [QuadroController::class, 'update'])->name('quadros.update');
    Route::get('quadros/{quadro}/exportar', [ArquivoDeQuadroController::class, 'exportar'])->name('quadros.exportar');

    Route::scopeBindings()->group(function () {
        Route::post('quadros/{quadro}/membros', [MembroController::class, 'store'])->name('quadros.membros.store');
        Route::patch('quadros/{quadro}/membros/{membro}', [MembroController::class, 'update'])->name('quadros.membros.update');
        Route::delete('quadros/{quadro}/membros/{membro}', [MembroController::class, 'destroy'])->name('quadros.membros.destroy');

        Route::post('quadros/{quadro}/listas', [ListaController::class, 'store'])->name('quadros.listas.store');
        Route::patch('quadros/{quadro}/listas/{lista}', [ListaController::class, 'update'])->name('quadros.listas.update');
        Route::patch('quadros/{quadro}/listas/{lista}/mover', [ListaController::class, 'mover'])->name('quadros.listas.mover');
        Route::delete('quadros/{quadro}/listas/{lista}', [ListaController::class, 'destroy'])->name('quadros.listas.destroy');

        Route::post('quadros/{quadro}/listas/{lista}/cartoes', [CartaoController::class, 'store'])->name('quadros.cartoes.store');
        Route::patch('quadros/{quadro}/cartoes/{cartao}', [CartaoController::class, 'update'])->name('quadros.cartoes.update');
        Route::get('quadros/{quadro}/cartoes/{cartao}', [QuadroController::class, 'cartao'])->name('quadros.cartoes.show');
        Route::patch('quadros/{quadro}/cartoes/{cartao}/descricao', [CartaoController::class, 'descricao'])->name('quadros.cartoes.descricao');
        Route::patch('quadros/{quadro}/cartoes/{cartao}/entrega', [CartaoController::class, 'entrega'])->name('quadros.cartoes.entrega');
        Route::patch('quadros/{quadro}/cartoes/{cartao}/mover', [CartaoController::class, 'mover'])->name('quadros.cartoes.mover');
        Route::delete('quadros/{quadro}/cartoes/{cartao}', [CartaoController::class, 'destroy'])->name('quadros.cartoes.destroy');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';
require __DIR__.'/acesso.php';
