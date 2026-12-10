<?php

namespace App\Http\Controllers\Quadros;

use App\Acoes\CriarLista;
use App\Acoes\ExcluirLista;
use App\Acoes\MoverLista;
use App\Acoes\RenomearLista;
use App\Enums\Permissao;
use App\Http\Controllers\Controller;
use App\Models\Lista;
use App\Models\Quadro;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Listas do quadro: criar, renomear, reordenar e excluir.
 */
class ListaController extends Controller
{
    public function store(Request $request, Quadro $quadro, CriarLista $criar): RedirectResponse
    {
        Gate::authorize('permissao', [$quadro, Permissao::GerenciarListas]);

        $dados = $request->validate(['nome' => self::regrasDoNome()]);

        $criar->executar($quadro, $dados['nome']);

        return back();
    }

    public function update(Request $request, Quadro $quadro, Lista $lista, RenomearLista $renomear): RedirectResponse
    {
        Gate::authorize('permissao', [$quadro, Permissao::GerenciarListas]);

        $dados = $request->validate(['nome' => self::regrasDoNome()]);

        $renomear->executar($lista, $dados['nome']);

        return back();
    }

    /**
     * Movimento por intenção (D4): a lista que fica logo antes (ou nenhuma,
     * para o início).
     */
    public function mover(Request $request, Quadro $quadro, Lista $lista, MoverLista $mover): RedirectResponse
    {
        Gate::authorize('permissao', [$quadro, Permissao::GerenciarListas]);

        $dados = $request->validate(['depois_de' => ['nullable', 'integer']]);

        $mover->executar($lista, $dados['depois_de'] ?? null);

        return back();
    }

    public function destroy(Quadro $quadro, Lista $lista, ExcluirLista $excluir): RedirectResponse
    {
        Gate::authorize('permissao', [$quadro, Permissao::Excluir]);

        $excluir->executar($lista);

        return back();
    }

    /**
     * Nome da lista: obrigatório, até 100 caracteres (D76).
     *
     * @return list<string>
     */
    private static function regrasDoNome(): array
    {
        return ['required', 'string', 'max:100'];
    }
}
