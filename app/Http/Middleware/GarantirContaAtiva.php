<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Recusa todo pedido de conta desativada ou pendente (D67): a pessoa é
 * desconectada na hora e volta ao login com um aviso. Cobre a sessão, o
 * "lembrar de mim" e o login por chave de acesso.
 */
class GarantirContaAtiva
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = Auth::guard('web')->user();

        if (! $usuario instanceof User || $usuario->podeAcessar()) {
            return $next($request);
        }

        $aviso = $usuario->estaAtivo()
            ? __('Esta conta ainda aguarda a aprovação do Administrador.')
            : __('Esta conta está desativada.');

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', $aviso);
    }
}
