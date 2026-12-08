<?php

namespace App\Http\Controllers\Acesso;

use App\Acoes\RedefinirSenha;
use App\Concerns\PasswordValidationRules;
use App\Enums\TipoLinkAcesso;
use App\Http\Controllers\Controller;
use App\Models\LinkAcesso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as RespostaHttp;

/**
 * Tela pública do link de redefinição de senha (D25, D65).
 */
class RedefinirSenhaController extends Controller
{
    use PasswordValidationRules;

    public function mostrar(Request $request, string $token): Response|RespostaHttp
    {
        $link = LinkAcesso::validoPeloToken($token, TipoLinkAcesso::RedefinicaoSenha);

        if ($link === null || $link->usuario === null || ! $link->usuario->podeAcessar()) {
            return LinkInvalido::resposta($request);
        }

        return inertia('auth/RedefinirSenha', [
            'token' => $token,
            'email' => $link->usuario->email,
        ]);
    }

    public function salvar(Request $request, string $token, RedefinirSenha $acao): RedirectResponse
    {
        $link = LinkAcesso::validoPeloToken($token, TipoLinkAcesso::RedefinicaoSenha);

        if ($link === null) {
            return redirect()->route('redefinir-senha.mostrar', $token);
        }

        $dados = $request->validate(['password' => $this->passwordRules()]);

        $acao->executar($link, $dados['password']);

        return redirect()->route('login')->with('status', __('Senha redefinida. Entre com a nova senha.'));
    }
}
