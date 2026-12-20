<?php

namespace App\Acoes;

use App\Eventos\CartaoCriado;
use App\Models\Cartao;
use App\Models\Lista;
use App\Models\User;

/**
 * Cria um cartão no fim de uma lista. A reordenação chega na etapa 6.
 */
class CriarCartao extends Acao
{
    public function executar(Lista $lista, string $titulo, User $criador): Cartao
    {
        return $this->transacao(function () use ($lista, $titulo, $criador) {
            $posicao = (int) $lista->cartoes()->withTrashed()->max('posicao') + 1;

            $cartao = $lista->cartoes()->create([
                'titulo' => $titulo,
                'posicao' => $posicao,
                'criado_por' => $criador->id,
            ]);

            $this->registrar(new CartaoCriado(
                $cartao,
                depois: ['titulo' => $titulo, 'lista_id' => $lista->id, 'posicao' => $posicao],
                quadroId: $lista->quadro_id,
            ));

            return $cartao;
        });
    }
}
