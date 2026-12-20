<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Suporte\FusoHorario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            // Idioma e fuso efetivos (perfil ou navegador), definidos no servidor.
            'idioma' => App::getLocale(),
            'fusoHorario' => FusoHorario::da($request),
            // Administrador ainda sem 2FA (D43): a tela de segurança mostra um aviso.
            'exigeDoisFatores' => $request->user() instanceof User
                && $request->user()->ehAdmin()
                && ! $request->user()->hasEnabledTwoFactorAuthentication(),
            // Contador ao lado de "Administração" no menu (D64).
            'contasPendentes' => fn () => $request->user() instanceof User && $request->user()->ehAdmin()
                ? User::whereNull('aprovado_em')->count()
                : 0,
        ];
    }
}
