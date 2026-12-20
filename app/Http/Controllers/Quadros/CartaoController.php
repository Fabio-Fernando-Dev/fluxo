<?php

namespace App\Http\Controllers\Quadros;

use App\Acoes\AlterarDataDeEntregaDoCartao;
use App\Acoes\AlterarDescricaoDoCartao;
use App\Acoes\CriarCartao;
use App\Acoes\ExcluirCartao;
use App\Acoes\MoverCartao;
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
 * Cartões do quadro: criar, trocar o título, a descrição e a data de entrega,
 * mover e excluir. Na janela do cartão, cada campo é salvo ao sair dele (D79).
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

    /**
     * Descrição em Markdown, até 20.000 caracteres (D76); vazia limpa.
     */
    public function descricao(Request $request, Quadro $quadro, Cartao $cartao, AlterarDescricaoDoCartao $alterar): RedirectResponse
    {
        Gate::authorize('permissao', [$quadro, Permissao::EditarCartoes]);

        $dados = $request->validate(['descricao' => ['nullable', 'string', 'max:20000']]);

        $alterar->executar($cartao, $dados['descricao'] ?? null);

        return back();
    }

    /**
     * Data de entrega: só o dia (D31); vazia limpa. Anos fora de 2000–2099
     * são recusados, para um ano digitado pela metade não ser gravado.
     */
    public function entrega(Request $request, Quadro $quadro, Cartao $cartao, AlterarDataDeEntregaDoCartao $alterar): RedirectResponse
    {
        Gate::authorize('permissao', [$quadro, Permissao::EditarCartoes]);

        $dados = $request->validate([
            'data_entrega' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
        ]);

        $alterar->executar($cartao, $dados['data_entrega'] ?? null);

        return back();
    }

    /**
     * Movimento por intenção (D4): lista de destino e o cartão que fica logo
     * antes (ou nenhum, para o início). Lista de outro quadro dá 404 (D63).
     */
    public function mover(Request $request, Quadro $quadro, Cartao $cartao, MoverCartao $mover): RedirectResponse
    {
        Gate::authorize('permissao', [$quadro, Permissao::EditarCartoes]);

        $dados = $request->validate([
            'lista_id' => ['required', 'integer'],
            'depois_de' => ['nullable', 'integer'],
        ]);

        $destino = $quadro->listas()->whereKey($dados['lista_id'])->firstOrFail();

        $mover->executar($cartao, $destino, $dados['depois_de'] ?? null);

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
