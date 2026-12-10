<?php

namespace App\Acoes;

use App\Eventos\ListaExcluida;
use App\Models\Lista;

/**
 * Manda uma lista para a lixeira (D39). Só a lista é marcada: os cartões
 * somem junto porque estão nela, e voltam juntos quando ela for restaurada.
 */
class ExcluirLista extends Acao
{
    public function executar(Lista $lista): void
    {
        $this->transacao(function () use ($lista) {
            $lista->delete();

            $this->registrar(new ListaExcluida(
                $lista,
                antes: ['nome' => $lista->nome, 'cartoes' => $lista->cartoes()->count()],
                quadroId: $lista->quadro_id,
            ));
        });
    }
}
