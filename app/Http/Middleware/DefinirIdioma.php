<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Define o idioma da requisição (D12): o do perfil, se a pessoa escolheu um;
 * senão, o do navegador (cabeçalho Accept-Language) entre os disponíveis.
 */
class DefinirIdioma
{
    public function handle(Request $request, Closure $next): Response
    {
        App::setLocale(self::para($request));

        return $next($request);
    }

    /**
     * Idioma de quem faz a requisição. Usado também depois de a pessoa mudar o
     * idioma no perfil, para a resposta já sair no idioma novo.
     */
    public static function para(Request $request): string
    {
        /** @var list<string> $idiomas */
        $idiomas = config('app.idiomas');

        $usuario = $request->user();
        $doPerfil = $usuario instanceof User ? $usuario->idioma : null;

        if (in_array($doPerfil, $idiomas, true)) {
            return $doPerfil;
        }

        return $request->getPreferredLanguage($idiomas) ?? config('app.locale');
    }
}
