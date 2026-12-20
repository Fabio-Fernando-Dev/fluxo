<?php

namespace App\Acoes;

use App\Eventos\DataDeEntregaDoCartaoAlterada;
use App\Models\Cartao;

/**
 * Define, troca ou limpa (null) a data de entrega do cartão: só o dia, no
 * formato AAAA-MM-DD, sem hora nem fuso (D31).
 */
class AlterarDataDeEntregaDoCartao extends Acao
{
    public function executar(Cartao $cartao, ?string $data): Cartao
    {
        $antes = $cartao->data_entrega?->toDateString();

        if ($antes === $data) {
            return $cartao;
        }

        return $this->transacao(function () use ($cartao, $antes, $data) {
            $cartao->update(['data_entrega' => $data]);

            $this->registrar(new DataDeEntregaDoCartaoAlterada(
                $cartao,
                antes: ['data_entrega' => $antes],
                depois: ['data_entrega' => $data],
                quadroId: $cartao->lista->quadro_id,
            ));

            return $cartao;
        });
    }
}
