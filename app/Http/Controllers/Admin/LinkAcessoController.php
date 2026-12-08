<?php

namespace App\Http\Controllers\Admin;

use App\Acoes\GerarConvite;
use App\Acoes\RevogarLink;
use App\Enums\TipoLinkAcesso;
use App\Http\Controllers\Controller;
use App\Models\LinkAcesso;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Convites e links de senha em aberto (D14, D25).
 */
class LinkAcessoController extends Controller
{
    public function convidar(Request $request, GerarConvite $gerar): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        return UsuarioController::mostrarLink($gerar->executar($admin));
    }

    public function revogar(LinkAcesso $link, RevogarLink $revogar): RedirectResponse
    {
        $revogar->executar($link);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $link->tipo === TipoLinkAcesso::Convite ? __('Convite revogado.') : __('Link de senha revogado.'),
        ]);

        return back();
    }
}
