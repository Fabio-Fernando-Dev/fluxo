<?php

namespace App\Suporte;

use App\Models\User;
use DateTimeZone;
use Illuminate\Http\Request;

/**
 * Fuso horário de quem faz a requisição (D75): o do perfil, se a pessoa
 * escolheu um; senão, o detectado pelo navegador (cookie fuso_horario, gravado
 * pelo front); na falta dos dois, o de Brasília.
 */
class FusoHorario
{
    public const COOKIE = 'fuso_horario';

    public const PADRAO = 'America/Sao_Paulo';

    public static function da(Request $request): string
    {
        $usuario = $request->user();
        $doPerfil = $usuario instanceof User ? $usuario->fuso_horario : null;

        foreach ([$doPerfil, $request->cookie(self::COOKIE)] as $fuso) {
            if (is_string($fuso) && self::valido($fuso)) {
                return $fuso;
            }
        }

        return self::PADRAO;
    }

    public static function valido(string $fuso): bool
    {
        return in_array($fuso, DateTimeZone::listIdentifiers(), true);
    }
}
