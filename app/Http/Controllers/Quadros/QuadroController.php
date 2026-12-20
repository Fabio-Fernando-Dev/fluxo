<?php

namespace App\Http\Controllers\Quadros;

use App\Acoes\CriarQuadro;
use App\Acoes\RenomearQuadro;
use App\Enums\Permissao;
use App\Http\Controllers\Controller;
use App\Models\Cartao;
use App\Models\Lista;
use App\Models\Papel;
use App\Models\Quadro;
use App\Models\QuadroMembro;
use App\Models\User;
use App\Suporte\FusoHorario;
use App\Suporte\Markdown;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Quadro: criar, abrir e renomear (D52), com as listas e os cartões.
 */
class QuadroController extends Controller
{
    public function store(Request $request, CriarQuadro $criar): RedirectResponse
    {
        $dados = $request->validate(['nome' => self::regrasDoNome()]);

        /** @var User $usuario */
        $usuario = $request->user();

        $quadro = $criar->executar($usuario, $dados['nome']);

        return redirect()->route('quadros.show', $quadro);
    }

    public function show(Request $request, Quadro $quadro): Response
    {
        return $this->pagina($request, $quadro);
    }

    /**
     * O quadro com a janela de um cartão aberta: o cartão tem endereço próprio
     * (D52). Cartão de outro quadro, ou excluído, dá 404 (D63).
     */
    public function cartao(Request $request, Quadro $quadro, Cartao $cartao): Response
    {
        return $this->pagina($request, $quadro, $cartao);
    }

    private function pagina(Request $request, Quadro $quadro, ?Cartao $aberto = null): Response
    {
        Gate::authorize('view', $quadro);

        /** @var User $usuario */
        $usuario = $request->user();
        $fuso = FusoHorario::da($request);

        $podeGerenciarMembros = $usuario->can('gerenciarMembros', $quadro);

        $membros = $quadro->membros()
            ->with(['usuario:id,name,email,desativado_em', 'papel:id,nome'])
            ->get()
            ->sortBy(fn (QuadroMembro $membro) => mb_strtolower($membro->usuario->name))
            ->values()
            ->map(fn (QuadroMembro $membro) => [
                'id' => $membro->id,
                'userId' => $membro->user_id,
                'nome' => $membro->usuario->name,
                'email' => $membro->usuario->email,
                'desativado' => ! $membro->usuario->estaAtivo(),
                'papelId' => $membro->papel_id,
                'papel' => $membro->papel->nome,
            ]);

        $listas = $quadro->listas()
            ->with(['cartoes' => fn ($consulta) => $consulta->orderBy('posicao')])
            ->orderBy('posicao')
            ->get()
            ->map(fn (Lista $lista) => [
                'id' => $lista->id,
                'nome' => $lista->nome,
                'cartoes' => $lista->cartoes->map(fn (Cartao $cartao) => [
                    'id' => $cartao->id,
                    'titulo' => $cartao->titulo,
                    'entrega' => $cartao->data_entrega?->toDateString(),
                    'atrasado' => $cartao->estaAtrasado($fuso),
                    'temDescricao' => $cartao->descricao !== null,
                ]),
            ]);

        return Inertia::render('quadros/Quadro', [
            'quadro' => ['id' => $quadro->id, 'nome' => $quadro->nome],
            'listas' => $listas,
            'cartao' => $aberto === null ? null : [
                'id' => $aberto->id,
                'titulo' => $aberto->titulo,
                'lista' => $aberto->lista->nome,
                'descricao' => $aberto->descricao,
                // Convertido no servidor, já seguro para exibir (D33).
                'descricaoHtml' => $aberto->descricao === null ? null : Markdown::paraHtml($aberto->descricao),
                'entrega' => $aberto->data_entrega?->toDateString(),
                'atrasado' => $aberto->estaAtrasado($fuso),
                'criador' => $aberto->criador?->name,
                'criadoEm' => $aberto->created_at->toIso8601String(),
            ],
            'membros' => $membros,
            // O que a pessoa pode fazer aqui; o Administrador pode tudo (D69).
            'permissoes' => collect(Permissao::cases())
                ->filter(fn (Permissao $permissao) => $usuario->can('permissao', [$quadro, $permissao]))
                ->map->value
                ->values(),
            'papeis' => fn () => Papel::orderBy('id')->get(['id', 'nome']),
            // Quem pode entrar: contas ativas e aprovadas que ainda não são membros.
            'candidatos' => fn () => $podeGerenciarMembros
                ? User::query()
                    ->whereNotNull('aprovado_em')
                    ->whereNull('desativado_em')
                    ->whereNotIn('id', $membros->pluck('userId'))
                    ->orderBy('name')
                    ->get(['id', 'name', 'email'])
                    ->map(fn (User $candidato) => ['id' => $candidato->id, 'nome' => $candidato->name, 'email' => $candidato->email])
                : [],
        ]);
    }

    public function update(Request $request, Quadro $quadro, RenomearQuadro $renomear): RedirectResponse
    {
        Gate::authorize('update', $quadro);

        $dados = $request->validate(['nome' => self::regrasDoNome()]);

        $renomear->executar($quadro, $dados['nome']);

        return back();
    }

    /**
     * Nome do quadro: obrigatório, até 100 caracteres (D76).
     *
     * @return list<string>
     */
    public static function regrasDoNome(): array
    {
        return ['required', 'string', 'max:100'];
    }
}
