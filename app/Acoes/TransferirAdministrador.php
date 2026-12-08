<?php

namespace App\Acoes;

use App\Eventos\AdministradorTransferido;
use App\Excecoes\AcaoRecusada;
use App\Models\User;

/**
 * Passa o cargo de Administrador para outro usuário (D28). Só é usada pelo
 * comando fluxo:transferir-admin, nunca pela interface.
 */
class TransferirAdministrador extends Acao
{
    public function executar(User $novo): User
    {
        return $this->transacao(function () use ($novo) {
            if ($novo->ehAdmin()) {
                throw new AcaoRecusada('Esta pessoa já é o Administrador.');
            }

            if (! $novo->podeAcessar()) {
                throw new AcaoRecusada('O novo Administrador precisa ter uma conta ativa e aprovada.');
            }

            $anterior = User::where('eh_admin', true)->first();

            // Primeiro tira o cargo do anterior: o banco aceita no máximo um.
            $anterior?->forceFill(['eh_admin' => false])->save();
            $novo->forceFill(['eh_admin' => true])->save();

            $this->registrar(new AdministradorTransferido(
                $novo,
                antes: ['admin_id' => $anterior?->id],
                depois: ['admin_id' => $novo->id],
            ));

            return $novo;
        });
    }
}
