<?php

namespace App\Acoes;

use App\Eventos\SenhaRedefinida;
use App\Excecoes\AcaoRecusada;
use App\Models\LinkAcesso;
use App\Models\User;

/**
 * Troca a senha pelo link de redefinição (D65). Encerra as sessões e o
 * "lembrar de mim"; a autenticação em duas etapas continua como estava.
 */
class RedefinirSenha extends Acao
{
    public function executar(LinkAcesso $link, string $novaSenha): User
    {
        return $this->transacao(function () use ($link, $novaSenha) {
            $link = LinkAcesso::query()->lockForUpdate()->findOrFail($link->id);
            $usuario = $link->usuario;

            if (! $link->estaEmAberto() || $usuario === null || ! $usuario->podeAcessar()) {
                throw new AcaoRecusada('Este link é inválido ou expirou.');
            }

            $usuario->forceFill(['password' => $novaSenha])->save();
            $usuario->encerrarSessoes();

            $link->forceFill(['usado_em' => now()])->save();

            $this->como($usuario)->registrar(new SenhaRedefinida(
                $usuario,
                depois: ['link_id' => $link->id],
            ));

            return $usuario;
        });
    }
}
