<?php

namespace App\Acoes;

use App\Eventos\ConviteAceito;
use App\Excecoes\AcaoRecusada;
use App\Models\LinkAcesso;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Cria a conta de quem recebeu o convite (D36). A conta nasce pendente e só
 * entra no sistema depois da aprovação do Administrador (D64).
 */
class AceitarConvite extends Acao
{
    public function executar(LinkAcesso $convite, string $nome, string $email, string $senha): User
    {
        return $this->transacao(function () use ($convite, $nome, $email, $senha) {
            // Relê o convite com trava: dois envios simultâneos não usam o mesmo link.
            $convite = LinkAcesso::query()->lockForUpdate()->findOrFail($convite->id);

            if (! $convite->estaEmAberto()) {
                throw new AcaoRecusada('Este link é inválido ou expirou.');
            }

            $usuario = new User;
            $usuario->forceFill([
                'name' => $nome,
                'email' => Str::lower($email),
                'password' => $senha,
                'eh_admin' => false,
                'aprovado_em' => null,
            ])->save();

            $convite->forceFill(['usado_em' => now(), 'user_id' => $usuario->id])->save();

            $this->como($usuario)->registrar(new ConviteAceito(
                $usuario,
                depois: ['name' => $usuario->name, 'email' => $usuario->email, 'convite_id' => $convite->id],
            ));

            return $usuario;
        });
    }
}
