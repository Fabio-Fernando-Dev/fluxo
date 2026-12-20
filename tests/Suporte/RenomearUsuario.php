<?php

namespace Tests\Suporte;

use App\Acoes\Acao;
use App\Models\User;
use RuntimeException;

/**
 * Ação usada só nos testes da estrutura de eventos de domínio: ainda não há
 * tabelas do domínio, então ela altera o nome de um usuário.
 */
class RenomearUsuario extends Acao
{
    public function executar(User $usuario, string $nome, bool $falharDepoisDeRegistrar = false): User
    {
        return $this->transacao(function () use ($usuario, $nome, $falharDepoisDeRegistrar) {
            $antes = ['name' => $usuario->name];

            $usuario->update(['name' => $nome]);

            $this->registrar(new UsuarioRenomeado($usuario, $antes, ['name' => $nome], quadroId: 7));

            if ($falharDepoisDeRegistrar) {
                throw new RuntimeException('Falha simulada.');
            }

            return $usuario;
        });
    }

    /**
     * Tenta registrar um evento fora de transacao(), o que deve ser recusado.
     */
    public function registrarSemTransacao(User $usuario): void
    {
        $this->registrar(new UsuarioRenomeado($usuario));
    }
}
