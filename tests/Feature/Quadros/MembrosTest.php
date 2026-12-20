<?php

use App\Acoes\AdicionarMembro;
use App\Acoes\CriarQuadro;
use App\Acoes\DesativarUsuario;
use App\Models\EventoDominio;
use App\Models\Papel;
use App\Models\Permissao;
use App\Models\User;
use Illuminate\Database\QueryException;

function papel(string $nome): Papel
{
    return Papel::where('nome', $nome)->sole();
}

test('o Gerente adiciona um membro com um papel', function () {
    $gerente = User::factory()->create();
    $quadro = app(CriarQuadro::class)->executar($gerente, 'Quadro');
    $novo = User::factory()->create();

    $this->actingAs($gerente)
        ->post(route('quadros.membros.store', $quadro), ['user_id' => $novo->id, 'papel_id' => papel('Leitor')->id])
        ->assertRedirect();

    expect($quadro->membroDe($novo)->papel->nome)->toBe('Leitor');

    $evento = EventoDominio::where('tipo', 'MembroAdicionado')->sole();
    expect($evento->quadro_id)->toBe($quadro->id)
        ->and($evento->user_id)->toBe($gerente->id)
        ->and($evento->depois)->toBe(['user_id' => $novo->id, 'papel' => 'Leitor']);
});

test('não se adiciona conta desativada, pendente ou quem já é membro', function (string $caso) {
    $gerente = User::factory()->create();
    $quadro = app(CriarQuadro::class)->executar($gerente, 'Quadro');

    $alvo = match ($caso) {
        'desativada' => User::factory()->desativado()->create(),
        'pendente' => User::factory()->pendente()->create(),
        'já membro' => $gerente,
    };

    $this->actingAs($gerente)
        ->post(route('quadros.membros.store', $quadro), ['user_id' => $alvo->id, 'papel_id' => papel('Leitor')->id])
        ->assertRedirect();

    expect($quadro->membros()->count())->toBe(1)
        ->and(EventoDominio::where('tipo', 'MembroAdicionado')->count())->toBe(0);
})->with(['desativada', 'pendente', 'já membro']);

test('membro sem a permissão não adiciona, não muda papel e não remove', function (string $papelDoMembro) {
    $gerente = User::factory()->create();
    $quadro = app(CriarQuadro::class)->executar($gerente, 'Quadro');
    $membro = User::factory()->create();
    app(AdicionarMembro::class)->executar($quadro, $membro, papel($papelDoMembro));
    $outro = User::factory()->create();
    $doGerente = $quadro->membroDe($gerente);

    $this->actingAs($membro)
        ->post(route('quadros.membros.store', $quadro), ['user_id' => $outro->id, 'papel_id' => papel('Leitor')->id])
        ->assertForbidden();
    $this->actingAs($membro)
        ->patch(route('quadros.membros.update', [$quadro, $doGerente]), ['papel_id' => papel('Leitor')->id])
        ->assertForbidden();
    $this->actingAs($membro)
        ->delete(route('quadros.membros.destroy', [$quadro, $doGerente]))
        ->assertForbidden();

    expect($quadro->membros()->count())->toBe(2)
        ->and($doGerente->fresh()->papel->nome)->toBe('Gerente');
})->with(['Supervisor', 'Usuário', 'Leitor']);

test('o Gerente muda o papel de um membro', function () {
    $gerente = User::factory()->create();
    $quadro = app(CriarQuadro::class)->executar($gerente, 'Quadro');
    $membro = app(AdicionarMembro::class)->executar($quadro, User::factory()->create(), papel('Leitor'));

    $this->actingAs($gerente)
        ->patch(route('quadros.membros.update', [$quadro, $membro]), ['papel_id' => papel('Supervisor')->id])
        ->assertRedirect();

    expect($membro->fresh()->papel->nome)->toBe('Supervisor');

    $evento = EventoDominio::where('tipo', 'PapelDoMembroAlterado')->sole();
    expect($evento->antes['papel'])->toBe('Leitor')
        ->and($evento->depois['papel'])->toBe('Supervisor');
});

test('o Gerente remove um membro, que deixa de ver o quadro', function () {
    $gerente = User::factory()->create();
    $quadro = app(CriarQuadro::class)->executar($gerente, 'Quadro');
    $pessoa = User::factory()->create();
    $membro = app(AdicionarMembro::class)->executar($quadro, $pessoa, papel('Usuário'));

    $this->actingAs($gerente)
        ->delete(route('quadros.membros.destroy', [$quadro, $membro]))
        ->assertRedirect();

    expect($quadro->temMembro($pessoa))->toBeFalse()
        ->and(EventoDominio::where('tipo', 'MembroRemovido')->sole()->antes)->toBe(['user_id' => $pessoa->id, 'papel' => 'Usuário']);

    $this->actingAs($pessoa)->get(route('quadros.show', $quadro))->assertNotFound();
});

test('um membro de outro quadro não pode ser alterado por este endereço', function () {
    $gerente = User::factory()->create();
    $quadro = app(CriarQuadro::class)->executar($gerente, 'Meu');
    $outroQuadro = app(CriarQuadro::class)->executar(User::factory()->create(), 'Outro');
    $membroDeOutro = $outroQuadro->membros()->sole();

    $this->actingAs($gerente)
        ->delete(route('quadros.membros.destroy', [$quadro, $membroDeOutro]))
        ->assertNotFound();

    expect($outroQuadro->membros()->count())->toBe(1);
});

describe('D22: o último gestor', function () {
    test('não pode ser removido nem rebaixado, nem pelo Administrador', function (string $quem, string $acao) {
        $gerente = User::factory()->create();
        $quadro = app(CriarQuadro::class)->executar($gerente, 'Quadro');
        app(AdicionarMembro::class)->executar($quadro, User::factory()->create(), papel('Supervisor'));
        $ultimo = $quadro->membroDe($gerente);
        $autor = $quem === 'Administrador' ? User::factory()->admin()->create() : $gerente;

        $requisicao = $this->actingAs($autor)->from(route('quadros.show', $quadro));

        $acao === 'remover'
            ? $requisicao->delete(route('quadros.membros.destroy', [$quadro, $ultimo]))->assertRedirect(route('quadros.show', $quadro))
            : $requisicao->patch(route('quadros.membros.update', [$quadro, $ultimo]), ['papel_id' => papel('Supervisor')->id])->assertRedirect(route('quadros.show', $quadro));

        expect($ultimo->fresh()?->papel->nome)->toBe('Gerente')
            ->and(EventoDominio::whereIn('tipo', ['MembroRemovido', 'PapelDoMembroAlterado'])->count())->toBe(0);
    })->with(['o próprio Gerente', 'Administrador'])->with(['remover', 'rebaixar']);

    test('pode sair quando há outro gestor', function () {
        $gerente = User::factory()->create();
        $quadro = app(CriarQuadro::class)->executar($gerente, 'Quadro');
        app(AdicionarMembro::class)->executar($quadro, User::factory()->create(), Papel::gerente());

        $this->actingAs($gerente)
            ->patch(route('quadros.membros.update', [$quadro, $quadro->membroDe($gerente)]), ['papel_id' => papel('Leitor')->id])
            ->assertRedirect();

        expect($quadro->membroDe($gerente)->papel->nome)->toBe('Leitor');
    });

    test('trocar de um papel gestor para outro gestor é permitido', function () {
        $gerente = User::factory()->create();
        $quadro = app(CriarQuadro::class)->executar($gerente, 'Quadro');
        $papelGestor = Papel::create(['nome' => 'Coordenador']);
        $papelGestor->permissoes()->attach(Permissao::where('nome', 'gerenciar_membros')->sole());

        $this->actingAs($gerente)
            ->patch(route('quadros.membros.update', [$quadro, $quadro->membroDe($gerente)]), ['papel_id' => $papelGestor->id])
            ->assertRedirect();

        expect($quadro->membroDe($gerente)->papel->nome)->toBe('Coordenador');
    });

    test('papel em uso não pode ser excluído', function () {
        app(CriarQuadro::class)->executar(User::factory()->create(), 'Quadro');

        expect(fn () => Papel::gerente()->delete())->toThrow(QueryException::class);
    });
});

test('membro desativado continua no quadro, marcado como desativado', function () {
    $admin = User::factory()->admin()->create();
    $gerente = User::factory()->create();
    $quadro = app(CriarQuadro::class)->executar($gerente, 'Quadro');
    $pessoa = User::factory()->create();
    app(AdicionarMembro::class)->executar($quadro, $pessoa, papel('Usuário'));

    app(DesativarUsuario::class)->como($admin)->executar($pessoa);

    $this->actingAs($gerente)
        ->get(route('quadros.show', $quadro))
        ->assertInertia(fn ($pagina) => $pagina
            ->where('membros', fn ($membros) => collect($membros)->firstWhere('userId', $pessoa->id)['desativado'] === true));

    expect($quadro->temMembro($pessoa))->toBeTrue();
});

test('o painel oferece como candidatos só contas ativas e aprovadas fora do quadro', function () {
    $gerente = User::factory()->create(['name' => 'Gerente']);
    $quadro = app(CriarQuadro::class)->executar($gerente, 'Quadro');
    $livre = User::factory()->create(['name' => 'Livre']);
    User::factory()->desativado()->create();
    User::factory()->pendente()->create();

    $this->actingAs($gerente)
        ->get(route('quadros.show', $quadro))
        ->assertInertia(fn ($pagina) => $pagina
            ->has('candidatos', 1)
            ->where('candidatos.0.id', $livre->id));
});
