<?php

namespace App\Http\Controllers\Admin;

use App\Acoes\AprovarConta;
use App\Acoes\DesativarUsuario;
use App\Acoes\GerarLinkRedefinicao;
use App\Acoes\LinkGerado;
use App\Acoes\ReativarUsuario;
use App\Acoes\RecusarConta;
use App\Enums\TipoLinkAcesso;
use App\Http\Controllers\Controller;
use App\Models\LinkAcesso;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administração: usuários, contas pendentes, convites e links de senha (D52).
 */
class UsuarioController extends Controller
{
    public function index(): Response
    {
        $usuarios = User::whereNotNull('aprovado_em')->orderBy('name')->get()->map(fn (User $usuario) => [
            'id' => $usuario->id,
            'nome' => $usuario->name,
            'email' => $usuario->email,
            'ehAdmin' => $usuario->ehAdmin(),
            'situacao' => $usuario->estaAtivo() ? 'ativo' : 'desativado',
            'doisFatores' => $usuario->hasEnabledTwoFactorAuthentication(),
        ]);

        $pendentes = User::whereNull('aprovado_em')->orderBy('created_at')->get()->map(fn (User $usuario) => [
            'id' => $usuario->id,
            'nome' => $usuario->name,
            'email' => $usuario->email,
            'criadoEm' => $usuario->created_at?->toIso8601String(),
        ]);

        $links = LinkAcesso::query()
            ->emAberto()
            ->with(['criador:id,name', 'usuario:id,name'])
            ->orderBy('expira_em')
            ->get();

        $convites = $links->where('tipo', TipoLinkAcesso::Convite)->values()->map(fn (LinkAcesso $link) => [
            'id' => $link->id,
            'criadoPor' => $link->criador?->name,
            'criadoEm' => $link->created_at->toIso8601String(),
            'expiraEm' => $link->expira_em->toIso8601String(),
        ]);

        $linksSenha = $links->where('tipo', TipoLinkAcesso::RedefinicaoSenha)->values()->map(fn (LinkAcesso $link) => [
            'id' => $link->id,
            'para' => $link->usuario?->name,
            'criadoPor' => $link->criador?->name,
            'criadoEm' => $link->created_at->toIso8601String(),
            'expiraEm' => $link->expira_em->toIso8601String(),
        ]);

        return Inertia::render('admin/Usuarios', [
            'usuarios' => $usuarios,
            'pendentes' => $pendentes,
            'convites' => $convites,
            'linksSenha' => $linksSenha,
        ]);
    }

    public function desativar(User $usuario, DesativarUsuario $desativar): RedirectResponse
    {
        $desativar->executar($usuario);

        return $this->voltarCom(__('Conta de :nome desativada.', ['nome' => $usuario->name]));
    }

    public function reativar(User $usuario, ReativarUsuario $reativar): RedirectResponse
    {
        $reativar->executar($usuario);

        return $this->voltarCom(__('Conta de :nome reativada.', ['nome' => $usuario->name]));
    }

    public function aprovar(User $usuario, AprovarConta $aprovar): RedirectResponse
    {
        $aprovar->executar($usuario);

        return $this->voltarCom(__('Conta de :nome aprovada.', ['nome' => $usuario->name]));
    }

    public function recusar(User $usuario, RecusarConta $recusar): RedirectResponse
    {
        $recusar->executar($usuario);

        return $this->voltarCom(__('Conta de :nome recusada e apagada.', ['nome' => $usuario->name]));
    }

    public function gerarLinkSenha(Request $request, User $usuario, GerarLinkRedefinicao $gerar): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        return self::mostrarLink($gerar->executar($admin, $usuario), para: $usuario->name);
    }

    /**
     * O link completo vai uma única vez, como dado de flash: some ao recarregar
     * a página e não fica no histórico do navegador.
     */
    public static function mostrarLink(LinkGerado $gerado, ?string $para = null): RedirectResponse
    {
        Inertia::flash('linkGerado', [
            'tipo' => $gerado->link->tipo->value,
            'url' => $gerado->url,
            'para' => $para,
            'expiraEm' => $gerado->link->expira_em->toIso8601String(),
        ]);

        return back();
    }

    private function voltarCom(string $mensagem): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $mensagem]);

        return back();
    }
}
