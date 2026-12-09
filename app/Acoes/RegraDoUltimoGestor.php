<?php

namespace App\Acoes;

use App\Enums\Permissao;
use App\Excecoes\AcaoRecusada;
use App\Models\Papel;
use App\Models\QuadroMembro;

/**
 * D22: um quadro nunca fica sem alguém que possa adicionar e remover membros.
 * É regra de negócio, então vale também para o Administrador (D69).
 */
final class RegraDoUltimoGestor
{
    /**
     * Recusa se o membro é o último gestor do quadro e vai deixar de ser
     * (removido, ou com um papel novo sem a permissão).
     */
    public static function garantir(QuadroMembro $membro, ?Papel $papelNovo = null): void
    {
        $ehGestor = $membro->papel->tem(Permissao::GerenciarMembros);
        $continuaGestor = $papelNovo?->tem(Permissao::GerenciarMembros) ?? false;

        if (! $ehGestor || $continuaGestor) {
            return;
        }

        $gestores = QuadroMembro::query()
            ->where('quadro_id', $membro->quadro_id)
            ->whereHas('papel.permissoes', fn ($consulta) => $consulta->where('nome', Permissao::GerenciarMembros->value))
            ->count();

        if ($gestores <= 1) {
            throw new AcaoRecusada('O quadro precisa de pelo menos uma pessoa que possa gerenciar os membros.');
        }
    }
}
