<?php

use App\Acoes\AdicionarMembro;
use App\Acoes\AlterarDataDeEntregaDoCartao;
use App\Acoes\AlterarDescricaoDoCartao;
use App\Acoes\CriarCartao;
use App\Acoes\CriarLista;
use App\Acoes\CriarQuadro;
use App\Acoes\ExcluirCartao;
use App\Models\EventoDominio;
use App\Models\Papel;
use App\Models\Quadro;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * Quadro com duas listas e três cartões, um deles na lixeira.
 */
function quadroParaExportar(User $gerente): Quadro
{
    $quadro = app(CriarQuadro::class)->executar($gerente, 'Lançamento é já');
    $aFazer = app(CriarLista::class)->como($gerente)->executar($quadro, 'A fazer');
    $feito = app(CriarLista::class)->como($gerente)->executar($quadro, 'Feito');

    $primeiro = app(CriarCartao::class)->como($gerente)->executar($aFazer, 'Escrever o texto', $gerente);
    app(AlterarDescricaoDoCartao::class)->como($gerente)->executar($primeiro, "**Urgente**\n\n- revisar");
    app(AlterarDataDeEntregaDoCartao::class)->como($gerente)->executar($primeiro, '2026-12-20');
    app(CriarCartao::class)->como($gerente)->executar($aFazer, 'Revisar', $gerente);
    $excluido = app(CriarCartao::class)->como($gerente)->executar($feito, 'Na lixeira', $gerente);
    app(ExcluirCartao::class)->como($gerente)->executar($excluido);

    return $quadro;
}

function arquivoJson(mixed $conteudo, string $nome = 'quadro.json'): UploadedFile
{
    $texto = is_string($conteudo) ? $conteudo : json_encode($conteudo);

    return UploadedFile::fake()->createWithContent($nome, $texto);
}

test('qualquer membro exporta o quadro em JSON, sem lixeira nem pessoas', function (string $papel) {
    $gerente = User::factory()->create();
    $quadro = quadroParaExportar($gerente);
    $membro = User::factory()->create();
    app(AdicionarMembro::class)->como($gerente)->executar($quadro, $membro, Papel::where('nome', $papel)->sole());
    $eventosAntes = EventoDominio::count();

    $resposta = $this->actingAs($membro)->get(route('quadros.exportar', $quadro));

    $resposta->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename=lancamento-e-ja.json');

    $dados = $resposta->json();
    expect($dados['formato'])->toBe('fluxo')
        ->and($dados['versao'])->toBe(1)
        ->and($dados['quadro'])->toBe([
            'nome' => 'Lançamento é já',
            'listas' => [
                ['nome' => 'A fazer', 'arquivado' => false, 'cartoes' => [
                    ['titulo' => 'Escrever o texto', 'descricao' => "**Urgente**\n\n- revisar", 'entrega' => '2026-12-20', 'arquivado' => false],
                    ['titulo' => 'Revisar', 'descricao' => null, 'entrega' => null, 'arquivado' => false],
                ]],
                ['nome' => 'Feito', 'arquivado' => false, 'cartoes' => []],
            ],
        ])
        ->and($resposta->getContent())->not->toContain($gerente->email);

    // Exportar não muda dados: nenhum evento.
    expect(EventoDominio::count())->toBe($eventosAntes);
})->with(['Gerente', 'Leitor']);

test('quem não é membro não exporta (404)', function () {
    $quadro = quadroParaExportar(User::factory()->create());

    $this->actingAs(User::factory()->create())
        ->get(route('quadros.exportar', $quadro))
        ->assertNotFound();
});

test('o Administrador exporta qualquer quadro', function () {
    $quadro = quadroParaExportar(User::factory()->create());
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('quadros.exportar', $quadro))->assertOk();
});

test('exportar e importar devolve o mesmo quadro, como quadro novo', function () {
    $dono = User::factory()->create();
    $original = quadroParaExportar($dono);
    $exportado = $this->actingAs($dono)->get(route('quadros.exportar', $original))->json();

    $quem = User::factory()->create();
    $resposta = $this->actingAs($quem)->post(route('quadros.importar'), [
        'arquivo' => arquivoJson($exportado),
    ]);

    $novo = Quadro::whereKeyNot($original->id)->sole();
    $resposta->assertRedirect(route('quadros.show', $novo));

    expect($novo->criado_por)->toBe($quem->id)
        ->and($novo->membroDe($quem)->papel->nome)->toBe('Gerente')
        ->and($novo->membros()->count())->toBe(1)
        ->and($novo->cartoes()->pluck('criado_por')->unique()->all())->toBe([$quem->id]);

    $reexportado = $this->actingAs($quem)->get(route('quadros.exportar', $novo))->json();
    expect($reexportado['quadro'])->toBe($exportado['quadro']);

    // O original continua igual.
    expect($original->fresh()->listas()->count())->toBe(2);

    $evento = EventoDominio::where('tipo', 'QuadroImportado')->sole();
    expect($evento->quadro_id)->toBe($novo->id)
        ->and($evento->user_id)->toBe($quem->id)
        ->and($evento->depois)->toBe(['nome' => 'Lançamento é já', 'listas' => 2, 'cartoes' => 2]);
});

test('itens arquivados voltam arquivados', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)->post(route('quadros.importar'), [
        'arquivo' => arquivoJson([
            'formato' => 'fluxo',
            'versao' => 1,
            'quadro' => ['nome' => 'Antigo', 'listas' => [
                ['nome' => 'Velha', 'arquivado' => true, 'cartoes' => [
                    ['titulo' => 'Guardado', 'arquivado' => true],
                    ['titulo' => 'Ativo'],
                ]],
            ]],
        ]),
    ])->assertSessionHasNoErrors();

    $lista = Quadro::sole()->listas()->sole();
    expect($lista->arquivado_em)->not->toBeNull()
        ->and($lista->cartoes()->orderBy('posicao')->pluck('titulo')->all())->toBe(['Guardado', 'Ativo'])
        ->and($lista->cartoes()->whereNotNull('arquivado_em')->pluck('titulo')->all())->toBe(['Guardado']);
});

test('arquivo inválido é recusado e nada é gravado', function (mixed $conteudo) {
    $this->actingAs(User::factory()->create())
        ->post(route('quadros.importar'), ['arquivo' => arquivoJson($conteudo)])
        ->assertSessionHasErrors('arquivo');

    expect(Quadro::count())->toBe(0)
        ->and(EventoDominio::where('tipo', 'QuadroImportado')->count())->toBe(0);
})->with([
    'não é JSON' => ['isto não é json'],
    'JSON sem ser objeto' => ['"texto"'],
    'outro formato' => [['formato' => 'trello', 'versao' => 1, 'quadro' => ['nome' => 'X', 'listas' => []]]],
    'versão futura' => [['formato' => 'fluxo', 'versao' => 2, 'quadro' => ['nome' => 'X', 'listas' => []]]],
    'sem nome' => [['formato' => 'fluxo', 'versao' => 1, 'quadro' => ['listas' => []]]],
    'nome longo demais' => [['formato' => 'fluxo', 'versao' => 1, 'quadro' => ['nome' => str_repeat('a', 101), 'listas' => []]]],
    'lista sem nome' => [['formato' => 'fluxo', 'versao' => 1, 'quadro' => ['nome' => 'X', 'listas' => [['cartoes' => []]]]]],
    'título longo demais' => [['formato' => 'fluxo', 'versao' => 1, 'quadro' => ['nome' => 'X', 'listas' => [['nome' => 'L', 'cartoes' => [['titulo' => str_repeat('a', 256)]]]]]]],
    'descrição longa demais' => [['formato' => 'fluxo', 'versao' => 1, 'quadro' => ['nome' => 'X', 'listas' => [['nome' => 'L', 'cartoes' => [['titulo' => 'T', 'descricao' => str_repeat('a', 20001)]]]]]]],
    'data inválida' => [['formato' => 'fluxo', 'versao' => 1, 'quadro' => ['nome' => 'X', 'listas' => [['nome' => 'L', 'cartoes' => [['titulo' => 'T', 'entrega' => '20/12/2026']]]]]]],
    'ano fora do limite' => [['formato' => 'fluxo', 'versao' => 1, 'quadro' => ['nome' => 'X', 'listas' => [['nome' => 'L', 'cartoes' => [['titulo' => 'T', 'entrega' => '0202-01-01']]]]]]],
]);

test('arquivo com cartões demais é recusado', function () {
    $cartoes = array_fill(0, 1000, ['titulo' => 'T']);
    $listas = array_fill(0, 6, ['nome' => 'L', 'cartoes' => $cartoes]);

    $this->actingAs(User::factory()->create())
        ->post(route('quadros.importar'), ['arquivo' => arquivoJson([
            'formato' => 'fluxo', 'versao' => 1, 'quadro' => ['nome' => 'X', 'listas' => $listas],
        ])])
        ->assertSessionHasErrors('arquivo');

    expect(Quadro::count())->toBe(0);
});

test('o arquivo é obrigatório', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('quadros.importar'))
        ->assertSessionHasErrors('arquivo');
});
