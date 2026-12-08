<?php

namespace App\Acoes;

use App\Eventos\LinkRevogado;
use App\Excecoes\AcaoRecusada;
use App\Models\LinkAcesso;

/**
 * Revoga um convite ou link de senha que ainda não foi usado.
 */
class RevogarLink extends Acao
{
    public function executar(LinkAcesso $link): LinkAcesso
    {
        if (! $link->estaEmAberto()) {
            throw new AcaoRecusada('Este link já não está em aberto.');
        }

        return $this->transacao(function () use ($link) {
            $link->forceFill(['revogado_em' => now()])->save();

            $this->registrar(new LinkRevogado(
                $link,
                depois: ['tipo' => $link->tipo->value, 'user_id' => $link->user_id],
            ));

            return $link;
        });
    }
}
