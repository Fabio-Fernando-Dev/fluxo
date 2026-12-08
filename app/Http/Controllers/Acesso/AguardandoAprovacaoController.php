<?php

namespace App\Http\Controllers\Acesso;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * Única tela da conta pendente (D64, D66): ela entra, mas só vê o aviso de
 * espera até o Administrador aprovar.
 */
class AguardandoAprovacaoController extends Controller
{
    public function __invoke(Request $request): Response|RedirectResponse
    {
        $usuario = $request->user();

        if ($usuario instanceof User && $usuario->estaAprovado()) {
            return redirect()->route('dashboard');
        }

        return inertia('auth/AguardandoAprovacao');
    }
}
