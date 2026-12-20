<?php

namespace App\Acoes;

use App\Eventos\AdministradorCriado;
use App\Excecoes\AcaoRecusada;
use App\Models\User;

/**
 * Cria o Administrador global na instalação (D13, D28).
 */
class CriarAdministrador extends Acao
{
    public function executar(string $nome, string $email, string $senha): User
    {
        return $this->transacao(function () use ($nome, $email, $senha) {
            if (User::where('eh_admin', true)->exists()) {
                throw new AcaoRecusada('Já existe um Administrador. Para trocá-lo, use fluxo:transferir-admin.');
            }

            $admin = new User;
            $admin->forceFill([
                'name' => $nome,
                'email' => $email,
                'password' => $senha,
                'eh_admin' => true,
                'aprovado_em' => now(),
            ])->save();

            $this->registrar(new AdministradorCriado(
                $admin,
                depois: ['name' => $admin->name, 'email' => $admin->email],
            ));

            return $admin;
        });
    }
}
