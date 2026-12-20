<?php

namespace App\Enums;

use Carbon\CarbonInterval;

enum TipoLinkAcesso: string
{
    case Convite = 'convite';
    case RedefinicaoSenha = 'redefinicao_senha';

    /**
     * Validade do link: convite 48 h (D14), redefinição 4 h (D25).
     */
    public function validade(): CarbonInterval
    {
        return match ($this) {
            self::Convite => CarbonInterval::hours(48),
            self::RedefinicaoSenha => CarbonInterval::hours(4),
        };
    }
}
