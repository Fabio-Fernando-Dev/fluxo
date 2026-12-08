<?php

namespace App\Http\Controllers\Admin;

use App\Acoes\DesativarUsuario;
use App\Acoes\ReativarUsuario;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Administração: usuários (D52). Convites, aprovação e links de senha chegam
 * na etapa 3.
 */
class UsuarioController extends Controller
{
    public function index(): Response
    {
        $usuarios = User::orderBy('name')->get()->map(fn (User $usuario) => [
            'id' => $usuario->id,
            'nome' => $usuario->name,
            'email' => $usuario->email,
            'ehAdmin' => $usuario->ehAdmin(),
            'situacao' => match (true) {
                ! $usuario->estaAtivo() => 'desativado',
                ! $usuario->estaAprovado() => 'pendente',
                default => 'ativo',
            },
            'doisFatores' => $usuario->hasEnabledTwoFactorAuthentication(),
        ]);

        return Inertia::render('admin/Usuarios', [
            'usuarios' => $usuarios,
        ]);
    }

    public function desativar(User $usuario, DesativarUsuario $desativar): RedirectResponse
    {
        $desativar->executar($usuario);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Conta de :nome desativada.', ['nome' => $usuario->name])]);

        return back();
    }

    public function reativar(User $usuario, ReativarUsuario $reativar): RedirectResponse
    {
        $reativar->executar($usuario);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Conta de :nome reativada.', ['nome' => $usuario->name])]);

        return back();
    }
}
