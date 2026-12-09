<?php

namespace App\Http\Controllers\Quadros;

use App\Acoes\AdicionarMembro;
use App\Acoes\AlterarPapelDoMembro;
use App\Acoes\RemoverMembro;
use App\Http\Controllers\Controller;
use App\Models\Papel;
use App\Models\Quadro;
use App\Models\QuadroMembro;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Painel de membros do quadro (D52): adicionar, mudar papel e remover.
 */
class MembroController extends Controller
{
    public function store(Request $request, Quadro $quadro, AdicionarMembro $adicionar): RedirectResponse
    {
        Gate::authorize('gerenciarMembros', $quadro);

        $dados = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'papel_id' => ['required', 'integer', Rule::exists('papeis', 'id')],
        ]);

        $usuario = User::whereKey($dados['user_id'])->firstOrFail();
        $papel = Papel::whereKey($dados['papel_id'])->firstOrFail();

        $adicionar->executar($quadro, $usuario, $papel);

        return $this->voltarCom(__(':nome entrou no quadro.', ['nome' => $usuario->name]));
    }

    public function update(Request $request, Quadro $quadro, QuadroMembro $membro, AlterarPapelDoMembro $alterar): RedirectResponse
    {
        Gate::authorize('gerenciarMembros', $quadro);

        $dados = $request->validate([
            'papel_id' => ['required', 'integer', Rule::exists('papeis', 'id')],
        ]);

        $alterar->executar($membro, Papel::whereKey($dados['papel_id'])->firstOrFail());

        return $this->voltarCom(__('Papel de :nome alterado.', ['nome' => $membro->usuario->name]));
    }

    public function destroy(Quadro $quadro, QuadroMembro $membro, RemoverMembro $remover): RedirectResponse
    {
        Gate::authorize('gerenciarMembros', $quadro);

        $remover->executar($membro);

        return $this->voltarCom(__(':nome saiu do quadro.', ['nome' => $membro->usuario->name]));
    }

    private function voltarCom(string $mensagem): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $mensagem]);

        return back();
    }
}
