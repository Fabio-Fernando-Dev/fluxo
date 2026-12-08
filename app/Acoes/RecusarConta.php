<?php

namespace App\Acoes;

use App\Eventos\ContaRecusada;
use App\Excecoes\AcaoRecusada;
use App\Models\User;

/**
 * Recusa uma conta pendente, apagando-a (D66). Uma conta pendente nunca entrou
 * em quadro nenhum, então não há nada a preservar além do evento.
 */
class RecusarConta extends Acao
{
    public function executar(User $usuario): void
    {
        if ($usuario->estaAprovado()) {
            throw new AcaoRecusada('Só contas pendentes podem ser recusadas.');
        }

        $this->transacao(function () use ($usuario) {
            $dados = ['name' => $usuario->name, 'email' => $usuario->email];

            $usuario->encerrarSessoes();
            $usuario->delete();

            // O alvo continua apontando para o id apagado: o evento guarda o rastro.
            $this->registrar(new ContaRecusada($usuario, antes: $dados));
        });
    }
}
