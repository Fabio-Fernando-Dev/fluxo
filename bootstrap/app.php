<?php

use App\Excecoes\AcaoRecusada;
use App\Http\Middleware\DefinirIdioma;
use App\Http\Middleware\ExigirDoisFatoresDoAdmin;
use App\Http\Middleware\GarantirContaAtiva;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state', 'fuso_horario']);

        $middleware->web(append: [
            GarantirContaAtiva::class,
            DefinirIdioma::class,
            ExigirDoisFatoresDoAdmin::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Regra de negócio recusada: volta para a tela com um aviso de erro.
        $exceptions->render(function (AcaoRecusada $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __($e->getMessage())], 422);
            }

            Inertia::flash('toast', ['type' => 'error', 'message' => __($e->getMessage())]);

            return back();
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
