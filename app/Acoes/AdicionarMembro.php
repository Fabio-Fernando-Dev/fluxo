<?php

namespace App\Acoes;

use App\Eventos\MembroAdicionado;
use App\Excecoes\AcaoRecusada;
use App\Models\Papel;
use App\Models\Quadro;
use App\Models\QuadroMembro;
use App\Models\User;

/**
 * Coloca uma pessoa em um quadro, com um papel (D7). Só contas ativas e
 * aprovadas podem entrar.
 */
class AdicionarMembro extends Acao
{
    public function executar(Quadro $quadro, User $usuario, Papel $papel): QuadroMembro
    {
        if (! $usuario->podeAcessar()) {
            throw new AcaoRecusada('Só contas ativas e aprovadas podem entrar em um quadro.');
        }

        return $this->transacao(function () use ($quadro, $usuario, $papel) {
            if ($quadro->temMembro($usuario)) {
                throw new AcaoRecusada('Esta pessoa já é membro do quadro.');
            }

            $membro = $quadro->membros()->create(['user_id' => $usuario->id, 'papel_id' => $papel->id]);
            $quadro->esquecerPermissoes();

            $this->registrar(new MembroAdicionado(
                $membro,
                depois: ['user_id' => $usuario->id, 'papel' => $papel->nome],
                quadroId: $quadro->id,
            ));

            return $membro;
        });
    }
}
