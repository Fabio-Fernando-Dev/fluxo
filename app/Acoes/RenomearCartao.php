<?php

namespace App\Acoes;

use App\Eventos\CartaoRenomeado;
use App\Models\Cartao;

/**
 * Troca o título de um cartão.
 */
class RenomearCartao extends Acao
{
    public function executar(Cartao $cartao, string $titulo): Cartao
    {
        if ($cartao->titulo === $titulo) {
            return $cartao;
        }

        return $this->transacao(function () use ($cartao, $titulo) {
            $antes = $cartao->titulo;

            $cartao->update(['titulo' => $titulo]);

            $this->registrar(new CartaoRenomeado(
                $cartao,
                antes: ['titulo' => $antes],
                depois: ['titulo' => $titulo],
                quadroId: $cartao->lista->quadro_id,
            ));

            return $cartao;
        });
    }
}
