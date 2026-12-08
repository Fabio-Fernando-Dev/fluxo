<?php

namespace App\Http\Controllers\Settings;

use App\Acoes\AtualizarPerfil;
use App\Http\Controllers\Controller;
use App\Http\Middleware\DefinirIdioma;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'status' => $request->session()->get('status'),
            'idiomas' => config('app.idiomas'),
            'fusosHorarios' => DateTimeZone::listIdentifiers(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, AtualizarPerfil $atualizarPerfil): RedirectResponse
    {
        $atualizarPerfil->executar($request->user(), $request->validated());

        // Se o idioma mudou, o aviso já sai no idioma novo.
        App::setLocale(DefinirIdioma::para($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Perfil atualizado.')]);

        return to_route('profile.edit');
    }
}
