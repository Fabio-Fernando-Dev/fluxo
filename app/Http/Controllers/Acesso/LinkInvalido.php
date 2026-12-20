<?php

namespace App\Http\Controllers\Acesso;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * A mesma resposta para link vencido, usado, revogado ou inexistente: quem
 * tenta adivinhar tokens não aprende nada (D51).
 */
final class LinkInvalido
{
    public static function resposta(Request $request): Response
    {
        return Inertia::render('auth/LinkInvalido')
            ->toResponse($request)
            ->setStatusCode(404);
    }
}
