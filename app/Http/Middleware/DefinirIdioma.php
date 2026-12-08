<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Define o idioma da requisição.
 *
 * Provisório (etapa 0): sem idioma no perfil ainda, só em ambiente local é
 * possível trocar o idioma com ?lang=pt_BR|en|es, guardado na sessão. Na
 * etapa 2 o idioma passa a vir do perfil do usuário, com o do navegador como
 * padrão (D12).
 */
class DefinirIdioma
{
    public function handle(Request $request, Closure $next): Response
    {
        $idiomas = config('app.idiomas');

        if (App::isLocal() && in_array($request->query('lang'), $idiomas, true)) {
            $request->session()->put('idioma', $request->query('lang'));
        }

        $idioma = $request->session()->get('idioma');

        if (in_array($idioma, $idiomas, true)) {
            App::setLocale($idioma);
        }

        return $next($request);
    }
}
