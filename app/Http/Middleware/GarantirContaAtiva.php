<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Garante que só contas ativas e aprovadas usem o sistema (D66, D67). Cobre a
 * sessão, o "lembrar de mim" e o login por chave de acesso.
 *
 * - Conta desativada: é desconectada na hora e volta ao login com um aviso.
 * - Conta pendente: continua conectada, mas só vê a tela de espera (e pode sair).
 */
class GarantirContaAtiva
{
    /**
     * Rotas que a conta pendente pode usar.
     *
     * @var list<string>
     */
    private const ROTAS_DA_CONTA_PENDENTE = ['aguardando-aprovacao', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $usuario = Auth::guard('web')->user();

        if (! $usuario instanceof User || $usuario->podeAcessar()) {
            return $next($request);
        }

        if (! $usuario->estaAtivo()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', __('Esta conta está desativada.'));
        }

        if ($request->routeIs(...self::ROTAS_DA_CONTA_PENDENTE)) {
            return $next($request);
        }

        return $request->expectsJson()
            ? response()->json(['message' => __('Esta conta ainda aguarda a aprovação do Administrador.')], 403)
            : redirect()->route('aguardando-aprovacao');
    }
}
