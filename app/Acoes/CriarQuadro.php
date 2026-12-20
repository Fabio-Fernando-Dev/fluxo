<?php

namespace App\Acoes;

use App\Eventos\QuadroCriado;
use App\Models\Papel;
use App\Models\Quadro;
use App\Models\User;

/**
 * Cria um quadro. Quem cria recebe o papel Gerente nele (D10).
 */
class CriarQuadro extends Acao
{
    public function executar(User $criador, string $nome): Quadro
    {
        return $this->como($criador)->transacao(function () use ($criador, $nome) {
            $quadro = Quadro::create(['nome' => $nome, 'criado_por' => $criador->id]);

            $quadro->membros()->create([
                'user_id' => $criador->id,
                'papel_id' => Papel::gerente()->id,
            ]);

            $this->registrar(new QuadroCriado(
                $quadro,
                depois: ['nome' => $quadro->nome],
                quadroId: $quadro->id,
            ));

            return $quadro;
        });
    }
}
