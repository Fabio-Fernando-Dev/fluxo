<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 2FA obrigatório para o Administrador (D43). Sem 2FA ativo, ele só acessa a
 * tela de segurança e o que ela precisa; e não pode desativar o 2FA.
 */
class ExigirDoisFatoresDoAdmin
{
    /**
     * Rotas liberadas enquanto o Administrador não ativa o 2FA.
     *
     * @var list<string>
     */
    private const ROTAS_LIBERADAS = [
        'security.edit',
        'user-password.update',
        'password.confirm',
        'password.confirm.store',
        'password.confirmation',
        'two-factor.enable',
        'two-factor.confirm',
        'two-factor.qr-code',
        'two-factor.secret-key',
        'two-factor.recovery-codes',
        'two-factor.regenerate-recovery-codes',
        'passkey.confirm',
        'passkey.confirm-options',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if (! $usuario instanceof User || ! $usuario->ehAdmin()) {
            return $next($request);
        }

        if ($request->routeIs('two-factor.disable')) {
            abort(403, __('O Administrador não pode desativar a autenticação em dois fatores.'));
        }

        if ($usuario->hasEnabledTwoFactorAuthentication() || $request->routeIs(...self::ROTAS_LIBERADAS)) {
            return $next($request);
        }

        return redirect()->route('security.edit');
    }
}
