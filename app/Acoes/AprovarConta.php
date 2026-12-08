<?php

namespace App\Acoes;

use App\Eventos\ContaAprovada;
use App\Excecoes\AcaoRecusada;
use App\Models\User;

/**
 * O Administrador aprova uma conta pendente (D64).
 */
class AprovarConta extends Acao
{
    public function executar(User $usuario): User
    {
        if ($usuario->estaAprovado()) {
            throw new AcaoRecusada('Esta conta já foi aprovada.');
        }

        return $this->transacao(function () use ($usuario) {
            $usuario->forceFill(['aprovado_em' => now()])->save();

            $this->registrar(new ContaAprovada(
                $usuario,
                antes: ['aprovado_em' => null],
                depois: ['aprovado_em' => $usuario->aprovado_em?->toIso8601String()],
            ));

            return $usuario;
        });
    }
}
