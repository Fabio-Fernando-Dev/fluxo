<?php

namespace App\Acoes;

use App\Enums\TipoLinkAcesso;
use App\Eventos\ConviteGerado;
use App\Models\LinkAcesso;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Gera um convite de uso único, válido por 48 horas (D14). O link completo
 * só aparece no retorno: o banco guarda o hash do token.
 */
class GerarConvite extends Acao
{
    public function executar(User $admin): LinkGerado
    {
        return $this->como($admin)->transacao(function () use ($admin) {
            $token = Str::random(64);

            $link = LinkAcesso::create([
                'tipo' => TipoLinkAcesso::Convite,
                'token_hash' => LinkAcesso::hashDoToken($token),
                'criado_por' => $admin->id,
                'expira_em' => now()->add(TipoLinkAcesso::Convite->validade()),
            ]);

            $this->registrar(new ConviteGerado(
                $link,
                depois: ['expira_em' => $link->expira_em->toIso8601String()],
            ));

            return new LinkGerado($link, route('convite.mostrar', $token));
        });
    }
}
