<?php

namespace App\Acoes;

use App\Eventos\CartaoExcluido;
use App\Models\Cartao;

/**
 * Manda um cartão para a lixeira (D39).
 */
class ExcluirCartao extends Acao
{
    public function executar(Cartao $cartao): void
    {
        $this->transacao(function () use ($cartao) {
            $cartao->delete();

            $this->registrar(new CartaoExcluido(
                $cartao,
                antes: ['titulo' => $cartao->titulo, 'lista_id' => $cartao->lista_id],
                quadroId: $cartao->lista->quadro_id,
            ));
        });
    }
}
