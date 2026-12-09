<?php

use App\Acoes\AdicionarMembro;
use App\Acoes\CriarQuadro;
use App\Enums\Permissao;
use App\Models\Papel;
use App\Models\Permissao as RegistroDePermissao;
use App\Models\User;

/**
 * Tabela da D10, escrita aqui de novo de propósito: se a migration dos papéis
 * padrão mudar, este teste aponta.
 */
const MATRIZ_D10 = [
    'Gerente' => ['comentar', 'editar_cartoes', 'atribuir_responsaveis', 'gerenciar_listas', 'gerenciar_etiquetas', 'arquivar', 'excluir', 'gerenciar_membros', 'gerenciar_quadro'],
    'Supervisor' => ['comentar', 'editar_cartoes', 'atribuir_responsaveis', 'gerenciar_listas', 'gerenciar_etiquetas', 'arquivar'],
    'Usuário' => ['comentar', 'editar_cartoes'],
    'Leitor' => [],
];

function quadroComMembro(string $papel): array
{
    $quadro = app(CriarQuadro::class)->executar(User::factory()->create(), 'Quadro de teste');
    $membro = User::factory()->create();

    if ($papel !== 'Gerente') {
        app(AdicionarMembro::class)->executar($quadro, $membro, Papel::where('nome', $papel)->sole());
    } else {
        app(AdicionarMembro::class)->executar($quadro, $membro, Papel::gerente());
    }

    return [$quadro, $membro];
}

test('o banco tem exatamente as permissões do enum', function () {
    expect(RegistroDePermissao::pluck('nome')->sort()->values()->all())
        ->toBe(collect(Permissao::cases())->map->value->sort()->values()->all());
});

test('os quatro papéis padrão vêm gravados', function () {
    expect(Papel::orderBy('id')->pluck('nome')->all())->toBe(['Gerente', 'Supervisor', 'Usuário', 'Leitor']);
});

test('cada papel tem exatamente as permissões da D10', function (string $papel, Permissao $permissao) {
    [$quadro, $membro] = quadroComMembro($papel);

    expect($membro->can('permissao', [$quadro, $permissao]))
        ->toBe(in_array($permissao->value, MATRIZ_D10[$papel], true));
})->with(array_keys(MATRIZ_D10))->with(Permissao::cases());

test('qualquer membro vê o quadro, seja qual for o papel', function (string $papel) {
    [$quadro, $membro] = quadroComMembro($papel);

    $this->actingAs($membro)->get(route('quadros.show', $quadro))->assertOk();
})->with(array_keys(MATRIZ_D10));

test('quem não é membro não vê o quadro nem sabe que ele existe', function () {
    $quadro = app(CriarQuadro::class)->executar(User::factory()->create(), 'Secreto');
    $estranho = User::factory()->create();

    $this->actingAs($estranho)->get(route('quadros.show', $quadro))->assertNotFound();
    $this->actingAs($estranho)->patch(route('quadros.update', $quadro), ['nome' => 'X'])->assertNotFound();
    $this->actingAs($estranho)->post(route('quadros.membros.store', $quadro), [
        'user_id' => $estranho->id,
        'papel_id' => Papel::gerente()->id,
    ])->assertNotFound();

    expect($estranho->can('permissao', [$quadro, Permissao::Comentar]))->toBeFalse()
        ->and($quadro->fresh()->nome)->toBe('Secreto')
        ->and($quadro->temMembro($estranho))->toBeFalse();
});

test('o Administrador tem todas as permissões sem ser membro', function (Permissao $permissao) {
    $quadro = app(CriarQuadro::class)->executar(User::factory()->create(), 'Quadro');
    $admin = User::factory()->admin()->create();

    expect($quadro->temMembro($admin))->toBeFalse()
        ->and($admin->can('permissao', [$quadro, $permissao]))->toBeTrue();
})->with(Permissao::cases());

test('o Administrador abre, renomeia e gerencia membros de quadro do qual não é membro', function () {
    $quadro = app(CriarQuadro::class)->executar(User::factory()->create(), 'Quadro');
    $admin = User::factory()->admin()->create();
    $novo = User::factory()->create();

    $this->actingAs($admin)->get(route('quadros.show', $quadro))
        ->assertOk()
        ->assertInertia(fn ($pagina) => $pagina->where('permissoes', collect(Permissao::cases())->map->value->all()));

    $this->actingAs($admin)->patch(route('quadros.update', $quadro), ['nome' => 'Novo nome'])->assertRedirect();
    $this->actingAs($admin)->post(route('quadros.membros.store', $quadro), [
        'user_id' => $novo->id,
        'papel_id' => Papel::where('nome', 'Leitor')->sole()->id,
    ])->assertRedirect();

    expect($quadro->fresh()->nome)->toBe('Novo nome')
        ->and($quadro->temMembro($novo))->toBeTrue()
        ->and($quadro->temMembro($admin))->toBeFalse();
});

test('a tela do quadro informa só as permissões do papel', function () {
    [$quadro, $membro] = quadroComMembro('Usuário');

    $this->actingAs($membro)->get(route('quadros.show', $quadro))
        ->assertInertia(fn ($pagina) => $pagina
            ->component('quadros/Quadro')
            ->where('permissoes', ['comentar', 'editar_cartoes'])
            ->where('candidatos', []));
});
