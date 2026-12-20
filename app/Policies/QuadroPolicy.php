<?php

namespace App\Policies;

use App\Enums\Permissao;
use App\Models\Quadro;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Permissões por quadro (D10, D26). Ver o quadro é implícito a qualquer
 * membro; o resto vem do papel. Quem não é membro recebe 404: nem fica sabendo
 * que o quadro existe (D30).
 *
 * O Administrador passa por todas estas checagens no Gate::before (D69).
 * Regras de negócio, como a do último gestor (D22), ficam nas ações e valem
 * também para ele.
 */
class QuadroPolicy
{
    public function view(User $usuario, Quadro $quadro): Response
    {
        return $quadro->temMembro($usuario) ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Uso: $usuario->can('permissao', [$quadro, Permissao::Comentar]).
     */
    public function permissao(User $usuario, Quadro $quadro, Permissao $permissao): Response
    {
        if (! $quadro->temMembro($usuario)) {
            return Response::denyAsNotFound();
        }

        return $quadro->permite($usuario, $permissao) ? Response::allow() : Response::deny();
    }

    public function update(User $usuario, Quadro $quadro): Response
    {
        return $this->permissao($usuario, $quadro, Permissao::GerenciarQuadro);
    }

    public function gerenciarMembros(User $usuario, Quadro $quadro): Response
    {
        return $this->permissao($usuario, $quadro, Permissao::GerenciarMembros);
    }
}
