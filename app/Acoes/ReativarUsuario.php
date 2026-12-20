<?php

namespace App\Acoes;

use App\Eventos\UsuarioReativado;
use App\Excecoes\AcaoRecusada;
use App\Models\User;

/**
 * Reativa uma conta desativada.
 */
class ReativarUsuario extends Acao
{
    public function executar(User $usuario): User
    {
        if ($usuario->estaAtivo()) {
            throw new AcaoRecusada('Esta conta já está ativa.');
        }

        return $this->transacao(function () use ($usuario) {
            $antes = $usuario->desativado_em?->toIso8601String();

            $usuario->forceFill(['desativado_em' => null])->save();

            $this->registrar(new UsuarioReativado(
                $usuario,
                antes: ['desativado_em' => $antes],
                depois: ['desativado_em' => null],
            ));

            return $usuario;
        });
    }
}
