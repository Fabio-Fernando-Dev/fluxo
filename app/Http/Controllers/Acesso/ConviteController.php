<?php

namespace App\Http\Controllers\Acesso;

use App\Acoes\AceitarConvite;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\TipoLinkAcesso;
use App\Http\Controllers\Controller;
use App\Models\LinkAcesso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as RespostaHttp;

/**
 * Tela pública do convite (D14, D36): quem tem o link cria a própria conta,
 * que fica pendente até a aprovação do Administrador (D64).
 */
class ConviteController extends Controller
{
    use PasswordValidationRules, ProfileValidationRules;

    public function mostrar(Request $request, string $token): Response|RespostaHttp
    {
        if (LinkAcesso::validoPeloToken($token, TipoLinkAcesso::Convite) === null) {
            return LinkInvalido::resposta($request);
        }

        return inertia('auth/AceitarConvite', ['token' => $token]);
    }

    public function aceitar(Request $request, string $token, AceitarConvite $acao): RedirectResponse
    {
        $convite = LinkAcesso::validoPeloToken($token, TipoLinkAcesso::Convite);

        if ($convite === null) {
            return redirect()->route('convite.mostrar', $token);
        }

        $request->merge(['email' => Str::lower((string) $request->input('email'))]);

        $dados = $request->validate([
            'name' => $this->nameRules(),
            'email' => $this->emailRules(),
            'password' => $this->passwordRules(),
        ]);

        $usuario = $acao->executar($convite, $dados['name'], $dados['email'], $dados['password']);

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->route('aguardando-aprovacao');
    }
}
