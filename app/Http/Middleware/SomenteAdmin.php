<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Libera a rota só para o Administrador global (D27). As permissões por quadro
 * ficam na QuadroPolicy (D69).
 */
class SomenteAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        abort_unless($usuario instanceof User && $usuario->ehAdmin(), 403);

        return $next($request);
    }
}
