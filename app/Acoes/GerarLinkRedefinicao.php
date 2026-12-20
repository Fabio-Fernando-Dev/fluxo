<?php

namespace App\Acoes;

use App\Enums\TipoLinkAcesso;
use App\Eventos\LinkRedefinicaoGerado;
use App\Excecoes\AcaoRecusada;
use App\Models\LinkAcesso;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Gera um link de redefinição de senha de uso único, válido por 4 horas (D25,
 * D65). O sistema não manda e-mail: o Administrador entrega o link à pessoa.
 * Um link novo revoga os anteriores da mesma conta.
 */
class GerarLinkRedefinicao extends Acao
{
    public function executar(User $admin, User $usuario): LinkGerado
    {
        if (! $usuario->estaAtivo()) {
            throw new AcaoRecusada('Não é possível gerar link de senha para uma conta desativada.');
        }

        if (! $usuario->estaAprovado()) {
            throw new AcaoRecusada('Não é possível gerar link de senha para uma conta pendente.');
        }

        return $this->como($admin)->transacao(function () use ($admin, $usuario) {
            LinkAcesso::query()
                ->where('tipo', TipoLinkAcesso::RedefinicaoSenha)
                ->where('user_id', $usuario->id)
                ->emAberto()
                ->update(['revogado_em' => now()]);

            $token = Str::random(64);

            $link = LinkAcesso::create([
                'tipo' => TipoLinkAcesso::RedefinicaoSenha,
                'token_hash' => LinkAcesso::hashDoToken($token),
                'user_id' => $usuario->id,
                'criado_por' => $admin->id,
                'expira_em' => now()->add(TipoLinkAcesso::RedefinicaoSenha->validade()),
            ]);

            $this->registrar(new LinkRedefinicaoGerado(
                $usuario,
                depois: ['link_id' => $link->id, 'expira_em' => $link->expira_em->toIso8601String()],
            ));

            return new LinkGerado($link, route('redefinir-senha.mostrar', $token));
        });
    }
}
