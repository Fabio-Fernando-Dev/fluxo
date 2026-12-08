<?php

namespace App\Acoes;

use App\Enums\TipoLinkAcesso;
use App\Eventos\UsuarioDesativado;
use App\Excecoes\AcaoRecusada;
use App\Models\LinkAcesso;
use App\Models\User;

/**
 * Desativa uma conta (D35, D67). A pessoa perde o acesso na hora, mas continua
 * nos quadros e no histórico, marcada como desativada.
 */
class DesativarUsuario extends Acao
{
    public function executar(User $usuario): User
    {
        if ($usuario->ehAdmin()) {
            throw new AcaoRecusada('O Administrador não pode ser desativado.');
        }

        if (! $usuario->estaAtivo()) {
            throw new AcaoRecusada('Esta conta já está desativada.');
        }

        return $this->transacao(function () use ($usuario) {
            $usuario->forceFill(['desativado_em' => now()])->save();

            // Encerra as sessões e o "lembrar de mim". O middleware
            // GarantirContaAtiva cobre qualquer outro caminho.
            $usuario->encerrarSessoes();

            // Links de redefinição de senha em aberto deixam de valer (D67).
            LinkAcesso::query()
                ->where('tipo', TipoLinkAcesso::RedefinicaoSenha)
                ->where('user_id', $usuario->id)
                ->emAberto()
                ->update(['revogado_em' => now()]);

            $this->registrar(new UsuarioDesativado(
                $usuario,
                antes: ['desativado_em' => null],
                depois: ['desativado_em' => $usuario->desativado_em?->toIso8601String()],
            ));

            return $usuario;
        });
    }
}
