<?php

namespace App\Acoes;

use App\Eventos\QuadroRenomeado;
use App\Models\Quadro;

/**
 * Renomeia um quadro.
 */
class RenomearQuadro extends Acao
{
    public function executar(Quadro $quadro, string $nome): Quadro
    {
        if ($quadro->nome === $nome) {
            return $quadro;
        }

        return $this->transacao(function () use ($quadro, $nome) {
            $antes = $quadro->nome;

            $quadro->update(['nome' => $nome]);

            $this->registrar(new QuadroRenomeado(
                $quadro,
                antes: ['nome' => $antes],
                depois: ['nome' => $nome],
                quadroId: $quadro->id,
            ));

            return $quadro;
        });
    }
}
