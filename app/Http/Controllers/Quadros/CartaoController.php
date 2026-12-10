<?php

namespace App\Http\Controllers\Quadros;

use App\Acoes\CriarCartao;
use App\Acoes\ExcluirCartao;
use App\Acoes\RenomearCartao;
use App\Enums\Permissao;
use App\Http\Controllers\Controller;
use App\Models\Cartao;
use App\Models\Lista;
use App\Models\Quadro;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Cartões do quadro: criar, trocar o título e excluir.
 */
class CartaoController extends Controller
{
    public function store(Request $request, Quadro $quadro, Lista $lista, CriarCartao $criar): RedirectResponse
    {
        Gate::authorize('permissao', [$quadro, Permissao::EditarCartoes]);

        $dados = $request->validate(['titulo' => self::regrasDoTitulo()]);

        /** @var User $usuario */
        $usuario = $request->user();

        $criar->executar($lista, $dados['titulo'], $usuario);

        return back();
    }

    public function update(Request $request, Quadro $quadro, Cartao $cartao, RenomearCartao $renomear): RedirectResponse
    {
        Gate::authorize('permissao', [$quadro, Permissao::EditarCartoes]);

        $dados = $request->validate(['titulo' => self::regrasDoTitulo()]);

        $renomear->executar($cartao, $dados['titulo']);

        return back();
    }

    public function destroy(Quadro $quadro, Cartao $cartao, ExcluirCartao $excluir): RedirectResponse
    {
        Gate::authorize('permissao', [$quadro, Permissao::Excluir]);

        $excluir->executar($cartao);

        return back();
    }

    /**
     * Título do cartão: obrigatório, até 255 caracteres (D76).
     *
     * @return list<string>
     */
    private static function regrasDoTitulo(): array
    {
        return ['required', 'string', 'max:255'];
    }
}
