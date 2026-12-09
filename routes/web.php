<?php

use App\Http\Controllers\InicioController;
use App\Http\Controllers\Quadros\MembroController;
use App\Http\Controllers\Quadros\QuadroController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('inicio', InicioController::class)->name('inicio');

    Route::post('quadros', [QuadroController::class, 'store'])->name('quadros.store');
    Route::get('quadros/{quadro}', [QuadroController::class, 'show'])->name('quadros.show');
    Route::patch('quadros/{quadro}', [QuadroController::class, 'update'])->name('quadros.update');

    Route::scopeBindings()->group(function () {
        Route::post('quadros/{quadro}/membros', [MembroController::class, 'store'])->name('quadros.membros.store');
        Route::patch('quadros/{quadro}/membros/{membro}', [MembroController::class, 'update'])->name('quadros.membros.update');
        Route::delete('quadros/{quadro}/membros/{membro}', [MembroController::class, 'destroy'])->name('quadros.membros.destroy');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';
require __DIR__.'/acesso.php';
