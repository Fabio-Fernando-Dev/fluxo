<?php

namespace App\Acoes;

use App\Eventos\DescricaoDoCartaoAlterada;
use App\Models\Cartao;

/**
 * Troca a descrição do cartão. Texto vazio limpa a descrição.
 */
class AlterarDescricaoDoCartao extends Acao
{
    public function executar(Cartao $cartao, ?string $descricao): Cartao
    {
        $descricao = $descricao === null || trim($descricao) === '' ? null : $descricao;

        if ($cartao->descricao === $descricao) {
            return $cartao;
        }

        return $this->transacao(function () use ($cartao, $descricao) {
            $antes = $cartao->descricao;

            $cartao->update(['descricao' => $descricao]);

            $this->registrar(new DescricaoDoCartaoAlterada(
                $cartao,
                antes: ['descricao' => $antes],
                depois: ['descricao' => $descricao],
                quadroId: $cartao->lista->quadro_id,
            ));

            return $cartao;
        });
    }
}
