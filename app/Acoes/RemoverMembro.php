<?php

namespace App\Acoes;

use App\Eventos\MembroRemovido;
use App\Models\QuadroMembro;

/**
 * Tira uma pessoa do quadro, respeitando a regra do último gestor (D22).
 * Na etapa dos responsáveis, também a tira dos cartões do quadro (D62).
 */
class RemoverMembro extends Acao
{
    public function executar(QuadroMembro $membro): void
    {
        $this->transacao(function () use ($membro) {
            RegraDoUltimoGestor::garantir($membro);

            $dados = ['user_id' => $membro->user_id, 'papel' => $membro->papel->nome];

            $membro->delete();
            $membro->quadro->esquecerPermissoes();

            $this->registrar(new MembroRemovido($membro, antes: $dados, quadroId: $membro->quadro_id));
        });
    }
}
