<?php

namespace App\Acoes;

use App\Eventos\PapelDoMembroAlterado;
use App\Models\Papel;
use App\Models\QuadroMembro;

/**
 * Troca o papel de um membro do quadro, respeitando a regra do último
 * gestor (D22).
 */
class AlterarPapelDoMembro extends Acao
{
    public function executar(QuadroMembro $membro, Papel $papel): QuadroMembro
    {
        if ($membro->papel_id === $papel->id) {
            return $membro;
        }

        return $this->transacao(function () use ($membro, $papel) {
            RegraDoUltimoGestor::garantir($membro, $papel);

            $antes = $membro->papel->nome;

            $membro->update(['papel_id' => $papel->id]);
            $membro->setRelation('papel', $papel);
            $membro->quadro->esquecerPermissoes();

            $this->registrar(new PapelDoMembroAlterado(
                $membro,
                antes: ['user_id' => $membro->user_id, 'papel' => $antes],
                depois: ['user_id' => $membro->user_id, 'papel' => $papel->nome],
                quadroId: $membro->quadro_id,
            ));

            return $membro;
        });
    }
}
