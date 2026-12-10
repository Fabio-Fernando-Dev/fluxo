<?php

use App\Acoes\AdicionarMembro;
use App\Acoes\CriarCartao;
use App\Acoes\CriarLista;
use App\Acoes\CriarQuadro;
use App\Models\Cartao;
use App\Models\EventoDominio;
use App\Models\Lista;
use App\Models\Papel;
use App\Models\Quadro;
use App\Models\User;

/**
 * Quadro com uma lista e um cartão, mais um membro com o papel pedido.
 *
 * @return array{Quadro, Lista, Cartao, User}
 */
function cenario(?string $papel = 'Gerente'): array
{
    $dono = User::factory()->create();
    $quadro = app(CriarQuadro::class)->executar($dono, 'Quadro');
    $lista = app(CriarLista::class)->como($dono)->executar($quadro, 'A fazer');
    $cartao = app(CriarCartao::class)->como($dono)->executar($lista, 'Primeiro', $dono);

    $pessoa = match ($papel) {
        'Gerente' => $dono,
        'Administrador' => User::factory()->admin()->create(),
        null => User::factory()->create(),
        default => tap(User::factory()->create(), fn (User $u) => app(AdicionarMembro::class)->como($dono)
            ->executar($quadro, $u, Papel::where('nome', $papel)->sole())),
    };

    return [$quadro, $lista, $cartao, $pessoa];
}

/**
 * Cada operação, a permissão que ela exige e como conferir que aconteceu.
 */
function operacoes(): array
{
    return [
        'criar lista' => ['gerenciar_listas', fn ($t, $q, $l, $c) => $t->post(route('quadros.listas.store', $q), ['nome' => 'Nova']),
            fn ($q, $l, $c) => $q->listas()->where('nome', 'Nova')->exists()],
        'renomear lista' => ['gerenciar_listas', fn ($t, $q, $l, $c) => $t->patch(route('quadros.listas.update', [$q, $l]), ['nome' => 'Feito']),
            fn ($q, $l, $c) => $l->fresh()->nome === 'Feito'],
        'excluir lista' => ['excluir', fn ($t, $q, $l, $c) => $t->delete(route('quadros.listas.destroy', [$q, $l])),
            fn ($q, $l, $c) => Lista::find($l->id) === null],
        'criar cartão' => ['editar_cartoes', fn ($t, $q, $l, $c) => $t->post(route('quadros.cartoes.store', [$q, $l]), ['titulo' => 'Novo']),
            fn ($q, $l, $c) => $l->cartoes()->where('titulo', 'Novo')->exists()],
        'renomear cartão' => ['editar_cartoes', fn ($t, $q, $l, $c) => $t->patch(route('quadros.cartoes.update', [$q, $c]), ['titulo' => 'Mudado']),
            fn ($q, $l, $c) => $c->fresh()->titulo === 'Mudado'],
        'excluir cartão' => ['excluir', fn ($t, $q, $l, $c) => $t->delete(route('quadros.cartoes.destroy', [$q, $c])),
            fn ($q, $l, $c) => Cartao::find($c->id) === null],
    ];
}

const PERMISSOES_DOS_PAPEIS = [
    'Gerente' => ['gerenciar_listas', 'excluir', 'editar_cartoes'],
    'Supervisor' => ['gerenciar_listas', 'editar_cartoes'],
    'Usuário' => ['editar_cartoes'],
    'Leitor' => [],
];

test('cada papel faz só o que a D10 permite com listas e cartões', function (string $papel, string $operacao) {
    [$permissao, $fazer, $conferir] = operacoes()[$operacao];
    [$quadro, $lista, $cartao, $pessoa] = cenario($papel);

    $resposta = $fazer($this->actingAs($pessoa), $quadro, $lista, $cartao);

    if (in_array($permissao, PERMISSOES_DOS_PAPEIS[$papel], true)) {
        $resposta->assertRedirect();
        expect($conferir($quadro, $lista, $cartao))->toBeTrue();
    } else {
        $resposta->assertForbidden();
        expect($conferir($quadro, $lista, $cartao))->toBeFalse();
    }
})->with(array_keys(PERMISSOES_DOS_PAPEIS))->with(array_keys(operacoes()));

test('o Administrador faz tudo sem ser membro', function (string $operacao) {
    [, $fazer, $conferir] = operacoes()[$operacao];
    [$quadro, $lista, $cartao, $admin] = cenario('Administrador');

    $fazer($this->actingAs($admin), $quadro, $lista, $cartao)->assertRedirect();

    expect($conferir($quadro, $lista, $cartao))->toBeTrue()
        ->and($quadro->temMembro($admin))->toBeFalse();
})->with(array_keys(operacoes()));

test('quem não é membro recebe 404 em tudo', function (string $operacao) {
    [, $fazer, $conferir] = operacoes()[$operacao];
    [$quadro, $lista, $cartao, $estranho] = cenario(null);

    $fazer($this->actingAs($estranho), $quadro, $lista, $cartao)->assertNotFound();

    expect($conferir($quadro, $lista, $cartao))->toBeFalse();
})->with(array_keys(operacoes()));

test('lista ou cartão de outro quadro dá 404 pelo endereço deste quadro', function () {
    [$quadro, , , $gerente] = cenario();
    [, $listaAlheia, $cartaoAlheio] = cenario();

    $this->actingAs($gerente)->patch(route('quadros.listas.update', [$quadro, $listaAlheia]), ['nome' => 'X'])->assertNotFound();
    $this->actingAs($gerente)->delete(route('quadros.listas.destroy', [$quadro, $listaAlheia]))->assertNotFound();
    $this->actingAs($gerente)->post(route('quadros.cartoes.store', [$quadro, $listaAlheia]), ['titulo' => 'X'])->assertNotFound();
    $this->actingAs($gerente)->patch(route('quadros.cartoes.update', [$quadro, $cartaoAlheio]), ['titulo' => 'X'])->assertNotFound();
    $this->actingAs($gerente)->delete(route('quadros.cartoes.destroy', [$quadro, $cartaoAlheio]))->assertNotFound();

    expect($listaAlheia->fresh()->nome)->toBe('A fazer')
        ->and($cartaoAlheio->fresh()->titulo)->toBe('Primeiro')
        ->and($listaAlheia->cartoes()->count())->toBe(1);
});

test('os limites de tamanho valem para lista e cartão', function () {
    [$quadro, $lista, $cartao, $gerente] = cenario();

    $this->actingAs($gerente)->post(route('quadros.listas.store', $quadro), ['nome' => str_repeat('a', 101)])->assertSessionHasErrors('nome');
    $this->actingAs($gerente)->post(route('quadros.listas.store', $quadro), ['nome' => ''])->assertSessionHasErrors('nome');
    $this->actingAs($gerente)->patch(route('quadros.listas.update', [$quadro, $lista]), ['nome' => str_repeat('a', 101)])->assertSessionHasErrors('nome');
    $this->actingAs($gerente)->post(route('quadros.cartoes.store', [$quadro, $lista]), ['titulo' => str_repeat('a', 256)])->assertSessionHasErrors('titulo');
    $this->actingAs($gerente)->post(route('quadros.cartoes.store', [$quadro, $lista]), ['titulo' => ''])->assertSessionHasErrors('titulo');
    $this->actingAs($gerente)->patch(route('quadros.cartoes.update', [$quadro, $cartao]), ['titulo' => str_repeat('a', 256)])->assertSessionHasErrors('titulo');

    $this->actingAs($gerente)->post(route('quadros.listas.store', $quadro), ['nome' => str_repeat('a', 100)])->assertSessionHasNoErrors();
    $this->actingAs($gerente)->post(route('quadros.cartoes.store', [$quadro, $lista]), ['titulo' => str_repeat('a', 255)])->assertSessionHasNoErrors();
});

test('listas e cartões novos entram no fim, e a tela os mostra em ordem', function () {
    [$quadro, $lista, , $gerente] = cenario();

    $this->actingAs($gerente)->post(route('quadros.listas.store', $quadro), ['nome' => 'Fazendo']);
    $this->actingAs($gerente)->post(route('quadros.cartoes.store', [$quadro, $lista]), ['titulo' => 'Segundo']);

    expect($quadro->listas()->orderBy('posicao')->pluck('nome')->all())->toBe(['A fazer', 'Fazendo'])
        ->and($lista->cartoes()->orderBy('posicao')->pluck('posicao')->all())->toBe([1, 2]);

    $this->actingAs($gerente)->get(route('quadros.show', $quadro))
        ->assertInertia(fn ($pagina) => $pagina
            ->where('listas.0.nome', 'A fazer')
            ->where('listas.0.cartoes.0.titulo', 'Primeiro')
            ->where('listas.0.cartoes.1.titulo', 'Segundo')
            ->where('listas.1.nome', 'Fazendo')
            ->has('listas.1.cartoes', 0));
});

test('excluir a lista esconde os cartões dela, que ficam guardados para a lixeira', function () {
    [$quadro, $lista, $cartao, $gerente] = cenario();

    $this->actingAs($gerente)->delete(route('quadros.listas.destroy', [$quadro, $lista]))->assertRedirect();

    $this->actingAs($gerente)->get(route('quadros.show', $quadro))
        ->assertInertia(fn ($pagina) => $pagina->has('listas', 0));

    expect(Lista::withTrashed()->find($lista->id)->excluido_em)->not->toBeNull()
        ->and($cartao->fresh()->excluido_em)->toBeNull()
        ->and($quadro->cartoes()->count())->toBe(0);

    // Restaurar a lista traz os cartões de volta, junto (D39).
    Lista::withTrashed()->find($lista->id)->restore();
    expect($quadro->cartoes()->pluck('titulo')->all())->toBe(['Primeiro']);

    // Endereços da lista excluída deixam de valer.
    $lista->delete();
    $this->actingAs($gerente)->post(route('quadros.cartoes.store', [$quadro, $lista]), ['titulo' => 'X'])->assertNotFound();
});

test('excluir o cartão o tira da tela e o guarda para a lixeira', function () {
    [$quadro, $lista, $cartao, $gerente] = cenario();

    $this->actingAs($gerente)->delete(route('quadros.cartoes.destroy', [$quadro, $cartao]))->assertRedirect();

    $this->actingAs($gerente)->get(route('quadros.show', $quadro))
        ->assertInertia(fn ($pagina) => $pagina->has('listas.0.cartoes', 0));

    expect(Cartao::withTrashed()->find($cartao->id)->excluido_em)->not->toBeNull();
});

test('as operações gravam eventos com o quadro e o autor', function () {
    [$quadro, $lista, $cartao, $gerente] = cenario();
    $inicio = EventoDominio::max('id');

    $this->actingAs($gerente)->patch(route('quadros.listas.update', [$quadro, $lista]), ['nome' => 'Feito']);
    $this->actingAs($gerente)->patch(route('quadros.cartoes.update', [$quadro, $cartao]), ['titulo' => 'Mudado']);
    $this->actingAs($gerente)->delete(route('quadros.cartoes.destroy', [$quadro, $cartao]));
    $this->actingAs($gerente)->delete(route('quadros.listas.destroy', [$quadro, $lista]));

    $eventos = EventoDominio::where('id', '>', $inicio)->orderBy('id')->get();

    expect($eventos->pluck('tipo')->all())->toBe(['ListaRenomeada', 'CartaoRenomeado', 'CartaoExcluido', 'ListaExcluida'])
        ->and($eventos->pluck('quadro_id')->unique()->all())->toBe([$quadro->id])
        ->and($eventos->pluck('user_id')->unique()->all())->toBe([$gerente->id])
        ->and($eventos[1]->antes)->toBe(['titulo' => 'Primeiro'])
        ->and($eventos[1]->depois)->toBe(['titulo' => 'Mudado']);

    $criacoes = EventoDominio::whereIn('tipo', ['ListaCriada', 'CartaoCriado'])->get();
    expect($criacoes->pluck('quadro_id')->unique()->all())->toBe([$quadro->id]);
});
