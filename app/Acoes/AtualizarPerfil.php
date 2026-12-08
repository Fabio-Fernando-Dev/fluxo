<?php

namespace App\Acoes;

use App\Eventos\PerfilAtualizado;
use App\Models\User;

/**
 * Atualiza os dados do próprio perfil: nome, e-mail, idioma e fuso horário.
 */
class AtualizarPerfil extends Acao
{
    /**
     * @param  array{name?: string, email?: string, idioma?: string|null, fuso_horario?: string|null}  $dados
     */
    public function executar(User $usuario, array $dados): User
    {
        return $this->transacao(function () use ($usuario, $dados) {
            $usuario->fill($dados);

            $mudancas = $usuario->getDirty();

            if ($mudancas === []) {
                return $usuario;
            }

            $antes = array_intersect_key($usuario->getOriginal(), $mudancas);

            $usuario->save();

            $this->registrar(new PerfilAtualizado($usuario, $antes, $mudancas));

            return $usuario;
        });
    }
}
