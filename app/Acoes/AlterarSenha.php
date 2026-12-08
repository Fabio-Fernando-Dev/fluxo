<?php

namespace App\Acoes;

use App\Eventos\SenhaAlterada;
use App\Models\User;

/**
 * Troca a senha da própria conta. O evento registra só que a troca aconteceu.
 */
class AlterarSenha extends Acao
{
    public function executar(User $usuario, string $novaSenha): User
    {
        return $this->transacao(function () use ($usuario, $novaSenha) {
            $usuario->update(['password' => $novaSenha]);

            $this->registrar(new SenhaAlterada($usuario));

            return $usuario;
        });
    }
}
