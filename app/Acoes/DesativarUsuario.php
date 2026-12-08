<?php

namespace App\Acoes;

use App\Eventos\UsuarioDesativado;
use App\Excecoes\AcaoRecusada;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
            $usuario->forceFill([
                'desativado_em' => now(),
                // Invalida o "lembrar de mim" de todos os navegadores.
                'remember_token' => Str::random(60),
            ])->save();

            // Encerra as sessões abertas (sessões ficam no banco). O middleware
            // GarantirContaAtiva cobre qualquer outro caminho.
            DB::table('sessions')->where('user_id', $usuario->id)->delete();

            // TODO etapa 3: revogar os links de redefinição de senha em aberto (D67).

            $this->registrar(new UsuarioDesativado(
                $usuario,
                antes: ['desativado_em' => null],
                depois: ['desativado_em' => $usuario->desativado_em?->toIso8601String()],
            ));

            return $usuario;
        });
    }
}
