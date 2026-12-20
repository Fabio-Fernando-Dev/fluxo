<?php

namespace App\Acoes;

use App\Models\LinkAcesso;

/**
 * Resultado de gerar um convite ou link de senha: o endereço completo só existe
 * aqui, porque o banco guarda apenas o hash do token (D51).
 */
final readonly class LinkGerado
{
    public function __construct(
        public LinkAcesso $link,
        public string $url,
    ) {}
}
