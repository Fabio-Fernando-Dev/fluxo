<?php

namespace App\Acoes;

use App\Eventos\ListaCriada;
use App\Models\Lista;
use App\Models\Quadro;

/**
 * Cria uma lista no fim do quadro. A reordenação chega na etapa 6.
 */
class CriarLista extends Acao
{
    public function executar(Quadro $quadro, string $nome): Lista
    {
        return $this->transacao(function () use ($quadro, $nome) {
            // Conta também as excluídas, para não repetir posição ao restaurar.
            $posicao = (int) $quadro->listas()->withTrashed()->max('posicao') + 1;

            $lista = $quadro->listas()->create(['nome' => $nome, 'posicao' => $posicao]);

            $this->registrar(new ListaCriada(
                $lista,
                depois: ['nome' => $nome, 'posicao' => $posicao],
                quadroId: $quadro->id,
            ));

            return $lista;
        });
    }
}
