<?php

use App\Acoes\AdicionarMembro;
use App\Acoes\CriarCartao;
use App\Acoes\CriarLista;
use App\Acoes\CriarQuadro;
use App\Acoes\ExcluirCartao;
use App\Acoes\MoverCartao;
use App\Acoes\MoverLista;
use App\Excecoes\AcaoRecusada;
use App\Models\Cartao;
use App\Models\EventoDominio;
use App\Models\Lista;
use App\Models\Papel;
use App\Models\Quadro;
use App\Models\User;

/**
 * Quadro com as listas A, B e C; A com os cartões a1, a2, a3 e B com b1.
 *
 * @return array{Quadro, User, array<string, Lista>, array<string, Cartao>}
 */
function quadroParaOrdenar(): array
{
    $dono = User::factory()->create();
    $quadro = app(CriarQuadro::class)->executar($dono, 'Quadro');
    $listas = [];
    $cartoes = [];

    foreach (['A', 'B', 'C'] as $nome) {
        $listas[$nome] = app(CriarLista::class)->como($dono)->executar($quadro, $nome);
    }

    foreach (['a1' => 'A', 'a2' => 'A', 'a3' => 'A', 'b1' => 'B'] as $titulo => $lista) {
        $cartoes[$titulo] = app(CriarCartao::class)->como($dono)->executar($listas[$lista], $titulo, $dono);
    }

    return [$quadro, $dono, $listas, $cartoes];
}

/**
 * Títulos dos cartões da lista, na ordem, e as posições gravadas.
 *
 * @return array{list<string>, list<int>}
 */
function ordemDaLista(Lista $lista): array
{
    $cartoes = $lista->cartoes()->orderBy('posicao')->get();

    return [$cartoes->pluck('titulo')->all(), $cartoes->pluck('posicao')->all()];
}

/**
 * @return list<string>
 */
function ordemDoQuadro(Quadro $quadro): array
{
    return $quadro->listas()->orderBy('posicao')->pluck('nome')->all();
}

test('move o cartão dentro da lista: início, meio e fim', function (?string $depoisDe, array $esperado) {
    [, $dono, $listas, $cartoes] = quadroParaOrdenar();

    app(MoverCartao::class)->como($dono)
        ->executar($cartoes['a3'], $listas['A'], $depoisDe ? $cartoes[$depoisDe]->id : null);

    expect(ordemDaLista($listas['A']))->toBe([$esperado, [1, 2, 3]]);
})->with([
    'início' => [null, ['a3', 'a1', 'a2']],
    'meio' => ['a1', ['a1', 'a3', 'a2']],
    'fim' => ['a2', ['a1', 'a2', 'a3']],
]);

test('move o cartão para outra lista e renumera as duas', function () {
    [, $dono, $listas, $cartoes] = quadroParaOrdenar();

    app(MoverCartao::class)->como($dono)->executar($cartoes['a1'], $listas['B'], $cartoes['b1']->id);

    expect(ordemDaLista($listas['A']))->toBe([['a2', 'a3'], [1, 2]])
        ->and(ordemDaLista($listas['B']))->toBe([['b1', 'a1'], [1, 2]]);
});

test('move o cartão para uma lista vazia', function () {
    [, $dono, $listas, $cartoes] = quadroParaOrdenar();

    app(MoverCartao::class)->como($dono)->executar($cartoes['a2'], $listas['C'], null);

    expect(ordemDaLista($listas['C']))->toBe([['a2'], [1]])
        ->and(ordemDaLista($listas['A']))->toBe([['a1', 'a3'], [1, 2]]);
});

test('se o cartão de referência não está mais na lista, o movido vai para o fim', function () {
    [, $dono, $listas, $cartoes] = quadroParaOrdenar();

    // b1 está em outra lista: a referência não vale em A.
    app(MoverCartao::class)->como($dono)->executar($cartoes['a1'], $listas['A'], $cartoes['b1']->id);
    expect(ordemDaLista($listas['A']))->toBe([['a2', 'a3', 'a1'], [1, 2, 3]]);

    // a3 foi excluído por outra pessoa.
    app(ExcluirCartao::class)->como($dono)->executar($cartoes['a3']);
    app(MoverCartao::class)->como($dono)->executar($cartoes['a2'], $listas['A'], $cartoes['a3']->id);
    expect(ordemDaLista($listas['A']))->toBe([['a1', 'a2'], [1, 2]]);
});

test('movimentos de cartões diferentes feitos a partir da mesma tela desatualizada valem os dois', function () {
    [$quadro, $dono, $listas, $cartoes] = quadroParaOrdenar();

    // As duas pessoas viam a1, a2, a3. Uma põe a3 no início; a outra, sem
    // recarregar, põe a1 depois de a2.
    $this->actingAs($dono)->patch(route('quadros.cartoes.mover', [$quadro, $cartoes['a3']]), [
        'lista_id' => $listas['A']->id, 'depois_de' => null,
    ])->assertRedirect();
    $this->actingAs($dono)->patch(route('quadros.cartoes.mover', [$quadro, $cartoes['a1']]), [
        'lista_id' => $listas['A']->id, 'depois_de' => $cartoes['a2']->id,
    ])->assertRedirect();

    // O primeiro movimento continua valendo: a3 antes de a2.
    expect(ordemDaLista($listas['A']))->toBe([['a3', 'a2', 'a1'], [1, 2, 3]]);
});

test('movimentos de listas diferentes feitos a partir da mesma tela desatualizada valem os dois', function () {
    [$quadro, $dono, $listas] = quadroParaOrdenar();

    $this->actingAs($dono)->patch(route('quadros.listas.mover', [$quadro, $listas['C']]), ['depois_de' => null])->assertRedirect();
    $this->actingAs($dono)->patch(route('quadros.listas.mover', [$quadro, $listas['A']]), ['depois_de' => $listas['B']->id])->assertRedirect();

    expect(ordemDoQuadro($quadro))->toBe(['C', 'B', 'A']);
});

test('move a lista: início, meio e fim, renumerando o quadro', function (?string $depoisDe, array $esperado) {
    [$quadro, $dono, $listas] = quadroParaOrdenar();

    app(MoverLista::class)->como($dono)->executar($listas['C'], $depoisDe ? $listas[$depoisDe]->id : null);

    expect(ordemDoQuadro($quadro))->toBe($esperado)
        ->and($quadro->listas()->orderBy('posicao')->pluck('posicao')->all())->toBe([1, 2, 3]);
})->with([
    'início' => [null, ['C', 'A', 'B']],
    'meio' => ['A', ['A', 'C', 'B']],
    'fim' => ['B', ['A', 'B', 'C']],
]);

test('mover para o mesmo lugar não grava evento', function () {
    [, $dono, $listas, $cartoes] = quadroParaOrdenar();
    $antes = EventoDominio::count();

    app(MoverCartao::class)->como($dono)->executar($cartoes['a2'], $listas['A'], $cartoes['a1']->id);
    app(MoverLista::class)->como($dono)->executar($listas['B'], $listas['A']->id);

    expect(EventoDominio::count())->toBe($antes);
});

test('os movimentos gravam eventos com o antes, o depois e o quadro', function () {
    [$quadro, $dono, $listas, $cartoes] = quadroParaOrdenar();

    app(MoverCartao::class)->como($dono)->executar($cartoes['a1'], $listas['B'], null);
    app(MoverLista::class)->como($dono)->executar($listas['A'], $listas['C']->id);

    $cartao = EventoDominio::where('tipo', 'CartaoMovido')->sole();
    expect($cartao->quadro_id)->toBe($quadro->id)
        ->and($cartao->user_id)->toBe($dono->id)
        ->and($cartao->antes)->toBe(['lista_id' => $listas['A']->id, 'posicao' => 1])
        ->and($cartao->depois)->toBe(['lista_id' => $listas['B']->id, 'posicao' => 1]);

    $lista = EventoDominio::where('tipo', 'ListaMovida')->sole();
    expect($lista->quadro_id)->toBe($quadro->id)
        ->and($lista->antes)->toBe(['posicao' => 1])
        ->and($lista->depois)->toBe(['posicao' => 3]);
});

test('mover cartão exige editar_cartoes e mover lista exige gerenciar_listas', function (string $papel, bool $moveCartao, bool $moveLista) {
    [$quadro, $dono, $listas, $cartoes] = quadroParaOrdenar();
    $pessoa = User::factory()->create();
    app(AdicionarMembro::class)->como($dono)->executar($quadro, $pessoa, Papel::where('nome', $papel)->sole());

    $cartao = $this->actingAs($pessoa)->patch(route('quadros.cartoes.mover', [$quadro, $cartoes['a1']]), [
        'lista_id' => $listas['B']->id, 'depois_de' => null,
    ]);
    $lista = $this->actingAs($pessoa)->patch(route('quadros.listas.mover', [$quadro, $listas['C']]), ['depois_de' => null]);

    $moveCartao ? $cartao->assertRedirect() : $cartao->assertForbidden();
    $moveLista ? $lista->assertRedirect() : $lista->assertForbidden();
    expect($cartoes['a1']->fresh()->lista_id === $listas['B']->id)->toBe($moveCartao)
        ->and(ordemDoQuadro($quadro)[0] === 'C')->toBe($moveLista);
})->with([
    'Gerente' => ['Gerente', true, true],
    'Supervisor' => ['Supervisor', true, true],
    'Usuário' => ['Usuário', true, false],
    'Leitor' => ['Leitor', false, false],
]);

test('o Administrador move sem ser membro; quem não é membro recebe 404', function () {
    [$quadro, , $listas, $cartoes] = quadroParaOrdenar();

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('quadros.cartoes.mover', [$quadro, $cartoes['a1']]), ['lista_id' => $listas['C']->id])
        ->assertRedirect();
    expect($cartoes['a1']->fresh()->lista_id)->toBe($listas['C']->id);

    $estranho = User::factory()->create();
    $this->actingAs($estranho)
        ->patch(route('quadros.cartoes.mover', [$quadro, $cartoes['a2']]), ['lista_id' => $listas['C']->id])
        ->assertNotFound();
    $this->actingAs($estranho)
        ->patch(route('quadros.listas.mover', [$quadro, $listas['A']]), ['depois_de' => null])
        ->assertNotFound();
});

test('não move cartão para lista de outro quadro nem para lista excluída', function () {
    [$quadro, $dono, $listas, $cartoes] = quadroParaOrdenar();
    [, , $outras] = quadroParaOrdenar();
    $listas['C']->delete();

    foreach ([$outras['A'], $listas['C']] as $destino) {
        $this->actingAs($dono)
            ->patch(route('quadros.cartoes.mover', [$quadro, $cartoes['a1']]), ['lista_id' => $destino->id])
            ->assertNotFound();
    }

    expect($cartoes['a1']->fresh()->lista_id)->toBe($listas['A']->id);
});

test('a ação recusa mover cartão para lista de outro quadro', function () {
    [, $dono, , $cartoes] = quadroParaOrdenar();
    [, , $outras] = quadroParaOrdenar();

    expect(fn () => app(MoverCartao::class)->como($dono)->executar($cartoes['a1'], $outras['A'], null))
        ->toThrow(AcaoRecusada::class);
});
