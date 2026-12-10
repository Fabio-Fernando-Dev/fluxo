<?php

namespace App\Acoes;

use App\Eventos\ListaRenomeada;
use App\Models\Lista;

/**
 * Renomeia uma lista.
 */
class RenomearLista extends Acao
{
    public function executar(Lista $lista, string $nome): Lista
    {
        if ($lista->nome === $nome) {
            return $lista;
        }

        return $this->transacao(function () use ($lista, $nome) {
            $antes = $lista->nome;

            $lista->update(['nome' => $nome]);

            $this->registrar(new ListaRenomeada(
                $lista,
                antes: ['nome' => $antes],
                depois: ['nome' => $nome],
                quadroId: $lista->quadro_id,
            ));

            return $lista;
        });
    }
}
