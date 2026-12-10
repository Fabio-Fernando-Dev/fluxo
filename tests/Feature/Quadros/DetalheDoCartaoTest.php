<?php

use App\Acoes\AdicionarMembro;
use App\Acoes\CriarCartao;
use App\Acoes\CriarLista;
use App\Acoes\CriarQuadro;
use App\Models\Cartao;
use App\Models\EventoDominio;
use App\Models\Papel;
use App\Models\Quadro;
use App\Models\User;
use App\Suporte\Markdown;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Quadro com um cartão e uma pessoa com o papel pedido (null = não membro).
 *
 * @return array{Quadro, Cartao, User}
 */
function cartaoAberto(?string $papel = 'Gerente'): array
{
    $dono = User::factory()->create();
    $quadro = app(CriarQuadro::class)->executar($dono, 'Quadro');
    $lista = app(CriarLista::class)->como($dono)->executar($quadro, 'A fazer');
    $cartao = app(CriarCartao::class)->como($dono)->executar($lista, 'Cartão', $dono);

    $pessoa = match ($papel) {
        'Gerente' => $dono,
        'Administrador' => User::factory()->admin()->create(),
        null => User::factory()->create(),
        default => tap(User::factory()->create(), fn (User $u) => app(AdicionarMembro::class)->como($dono)
            ->executar($quadro, $u, Papel::where('nome', $papel)->sole())),
    };

    return [$quadro, $cartao, $pessoa];
}

test('o cartão abre pelo próprio endereço, sobre o quadro', function () {
    [$quadro, $cartao, $dono] = cartaoAberto();
    $cartao->update(['descricao' => '**importante**', 'data_entrega' => '2026-12-20']);

    $this->actingAs($dono)->get(route('quadros.cartoes.show', [$quadro, $cartao]))
        ->assertOk()
        ->assertInertia(fn (Assert $pagina) => $pagina
            ->component('quadros/Quadro')
            ->where('cartao.id', $cartao->id)
            ->where('cartao.titulo', 'Cartão')
            ->where('cartao.lista', 'A fazer')
            ->where('cartao.descricao', '**importante**')
            ->where('cartao.descricaoHtml', "<p><strong>importante</strong></p>\n")
            ->where('cartao.entrega', '2026-12-20')
            ->where('cartao.criador', $dono->name)
            ->where('listas.0.cartoes.0.temDescricao', true)
            ->where('listas.0.cartoes.0.entrega', '2026-12-20'));

    $this->actingAs($dono)->get(route('quadros.show', $quadro))
        ->assertInertia(fn (Assert $pagina) => $pagina->where('cartao', null));
});

test('quem não é membro recebe 404; o Leitor e o Administrador abrem', function () {
    [$quadro, $cartao, $estranho] = cartaoAberto(null);
    $this->actingAs($estranho)->get(route('quadros.cartoes.show', [$quadro, $cartao]))->assertNotFound();

    foreach (['Leitor', 'Administrador'] as $papel) {
        [$quadro, $cartao, $pessoa] = cartaoAberto($papel);
        $this->actingAs($pessoa)->get(route('quadros.cartoes.show', [$quadro, $cartao]))->assertOk();
    }
});

test('cartão de outro quadro, excluído ou de lista excluída dá 404', function () {
    [$quadro, $cartao, $dono] = cartaoAberto();
    [, $deOutro] = cartaoAberto();

    $this->actingAs($dono)->get(route('quadros.cartoes.show', [$quadro, $deOutro]))->assertNotFound();

    $cartao->lista->delete();
    $this->actingAs($dono)->get(route('quadros.cartoes.show', [$quadro, $cartao]))->assertNotFound();

    $cartao->lista->restore();
    $cartao->delete();
    $this->actingAs($dono)->get(route('quadros.cartoes.show', [$quadro, $cartao]))->assertNotFound();
});

test('Markdown malicioso é neutralizado', function (string $entrada, array $proibidos) {
    $html = Markdown::paraHtml($entrada);

    foreach ($proibidos as $trecho) {
        expect(mb_strtolower($html))->not->toContain($trecho);
    }
})->with([
    'script' => ['<script>alert(1)</script>', ['<script']],
    'imagem com onerror' => ['<img src=x onerror=alert(1)>', ['<img']],
    // O HTML digitado aparece como texto (escapado): não sobra tag nenhuma.
    'HTML com evento' => ['<a href="https://e.com" onclick="alert(1)">x</a>', ['<a ']],
    'link javascript:' => ['[clique](javascript:alert(1))', ['javascript:']],
    'link javascript: com maiúsculas' => ['[clique](JaVaScRiPt:alert(1))', ['javascript:']],
    'link data:' => ['[clique](data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==)', ['data:']],
    'link vbscript:' => ['[clique](vbscript:msgbox(1))', ['vbscript:']],
    'autolink javascript:' => ['<javascript:alert(1)>', ['href="javascript']],
    'iframe' => ['<iframe src="https://e.com"></iframe>', ['<iframe']],
    'imagem Markdown' => ['![texto](https://e.com/rastreio.png)', ['<img', 'rastreio.png']],
    'imagem com javascript:' => ['![x](javascript:alert(1))', ['<img', 'javascript:']],
    'style' => ['<style>body{display:none}</style>', ['<style']],
]);

test('o Markdown aceito vira HTML e os links abrem em outra aba', function () {
    $html = Markdown::paraHtml("# Título\n\n**negrito** *itálico* ~~riscado~~ `código`\n\n- um\n- dois\n\n| a | b |\n|---|---|\n| 1 | 2 |\n\n[site](https://example.com) ![só o texto](https://e.com/i.png)");

    expect($html)
        ->toContain('<h1>Título</h1>')
        ->toContain('<strong>negrito</strong>')
        ->toContain('<em>itálico</em>')
        ->toContain('<del>riscado</del>')
        ->toContain('<code>código</code>')
        ->toContain('<li>um</li>')
        ->toContain('<table>')
        ->toContain('<a rel="nofollow noopener noreferrer" target="_blank" href="https://example.com">site</a>')
        ->toContain('só o texto');
});

test('o atraso respeita o fuso de quem vê', function () {
    // 02h de 10/12 em UTC = 23h de 09/12 em São Paulo.
    $this->travelTo(CarbonImmutable::parse('2026-12-10 02:00:00', 'UTC'));
    [$quadro, $cartao, $dono] = cartaoAberto();
    $cartao->update(['data_entrega' => '2026-12-09']);

    $leitor = User::factory()->create(['fuso_horario' => 'UTC']);
    app(AdicionarMembro::class)->como($dono)->executar($quadro, $leitor, Papel::where('nome', 'Leitor')->sole());
    $dono->update(['fuso_horario' => 'America/Sao_Paulo']);

    $atrasadoPara = fn (User $pessoa) => $this->actingAs($pessoa)
        ->get(route('quadros.cartoes.show', [$quadro, $cartao]))
        ->assertOk()
        ->viewData('page')['props'];

    expect($atrasadoPara($dono)['cartao']['atrasado'])->toBeFalse()
        ->and($atrasadoPara($dono)['listas'][0]['cartoes'][0]['atrasado'])->toBeFalse()
        ->and($atrasadoPara($leitor)['cartao']['atrasado'])->toBeTrue()
        ->and($atrasadoPara($leitor)['listas'][0]['cartoes'][0]['atrasado'])->toBeTrue();
});

test('vence hoje não é atraso; sem data, também não', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 12:00:00', 'UTC'));
    [, $cartao] = cartaoAberto();

    expect($cartao->estaAtrasado('UTC'))->toBeFalse();
    $cartao->update(['data_entrega' => '2026-12-10']);
    expect($cartao->fresh()->estaAtrasado('UTC'))->toBeFalse();
    $cartao->update(['data_entrega' => '2026-12-09']);
    expect($cartao->fresh()->estaAtrasado('UTC'))->toBeTrue();
});

test('descrição e data são salvas cada uma com seu evento', function () {
    [$quadro, $cartao, $dono] = cartaoAberto();

    $this->actingAs($dono)->patch(route('quadros.cartoes.descricao', [$quadro, $cartao]), ['descricao' => 'Texto'])->assertRedirect();
    $this->actingAs($dono)->patch(route('quadros.cartoes.entrega', [$quadro, $cartao]), ['data_entrega' => '2026-12-31'])->assertRedirect();

    $cartao->refresh();
    expect($cartao->descricao)->toBe('Texto')
        ->and($cartao->data_entrega->toDateString())->toBe('2026-12-31');

    $descricao = EventoDominio::where('tipo', 'DescricaoDoCartaoAlterada')->sole();
    expect($descricao->quadro_id)->toBe($quadro->id)
        ->and($descricao->user_id)->toBe($dono->id)
        ->and($descricao->antes)->toBe(['descricao' => null])
        ->and($descricao->depois)->toBe(['descricao' => 'Texto']);

    $data = EventoDominio::where('tipo', 'DataDeEntregaDoCartaoAlterada')->sole();
    expect($data->antes)->toBe(['data_entrega' => null])
        ->and($data->depois)->toBe(['data_entrega' => '2026-12-31']);
});

test('limpar a descrição e a data; salvar sem mudar não grava evento', function () {
    [$quadro, $cartao, $dono] = cartaoAberto();
    $cartao->update(['descricao' => 'Texto', 'data_entrega' => '2026-12-31']);
    $antes = EventoDominio::count();

    $this->actingAs($dono)->patch(route('quadros.cartoes.descricao', [$quadro, $cartao]), ['descricao' => 'Texto']);
    $this->actingAs($dono)->patch(route('quadros.cartoes.entrega', [$quadro, $cartao]), ['data_entrega' => '2026-12-31']);
    expect(EventoDominio::count())->toBe($antes);

    $this->actingAs($dono)->patch(route('quadros.cartoes.descricao', [$quadro, $cartao]), ['descricao' => '   ']);
    $this->actingAs($dono)->patch(route('quadros.cartoes.entrega', [$quadro, $cartao]), ['data_entrega' => null]);

    $cartao->refresh();
    expect($cartao->descricao)->toBeNull()
        ->and($cartao->data_entrega)->toBeNull()
        ->and(EventoDominio::count())->toBe($antes + 2);
});

test('limites: descrição até 20.000 caracteres e data no formato AAAA-MM-DD, de 2000 a 2099', function () {
    [$quadro, $cartao, $dono] = cartaoAberto();

    $this->actingAs($dono)->patch(route('quadros.cartoes.descricao', [$quadro, $cartao]), ['descricao' => str_repeat('a', 20000)])
        ->assertSessionHasNoErrors();
    $this->actingAs($dono)->patch(route('quadros.cartoes.descricao', [$quadro, $cartao]), ['descricao' => str_repeat('a', 20001)])
        ->assertSessionHasErrors('descricao');

    foreach (['31/12/2026', '2026-13-01', '2026-12-31 10:00', 'amanhã', '0202-12-09', '1999-12-31', '2100-01-01'] as $invalida) {
        $this->actingAs($dono)->patch(route('quadros.cartoes.entrega', [$quadro, $cartao]), ['data_entrega' => $invalida])
            ->assertSessionHasErrors('data_entrega');
    }

    expect($cartao->fresh()->data_entrega)->toBeNull();
});

test('editar descrição e data exige editar_cartoes', function (string $papel, bool $pode) {
    [$quadro, $cartao, $pessoa] = cartaoAberto($papel);

    $descricao = $this->actingAs($pessoa)->patch(route('quadros.cartoes.descricao', [$quadro, $cartao]), ['descricao' => 'Nova']);
    $data = $this->actingAs($pessoa)->patch(route('quadros.cartoes.entrega', [$quadro, $cartao]), ['data_entrega' => '2026-12-31']);

    if ($pode) {
        $descricao->assertRedirect();
        $data->assertRedirect();
    } else {
        $descricao->assertForbidden();
        $data->assertForbidden();
    }

    $cartao->refresh();
    expect($cartao->descricao === 'Nova')->toBe($pode)
        ->and($cartao->data_entrega !== null)->toBe($pode);
})->with([
    'Gerente' => ['Gerente', true],
    'Supervisor' => ['Supervisor', true],
    'Usuário' => ['Usuário', true],
    'Leitor' => ['Leitor', false],
    'Administrador sem ser membro' => ['Administrador', true],
]);

test('quem não é membro não edita: 404', function () {
    [$quadro, $cartao, $estranho] = cartaoAberto(null);

    $this->actingAs($estranho)->patch(route('quadros.cartoes.descricao', [$quadro, $cartao]), ['descricao' => 'x'])->assertNotFound();
    $this->actingAs($estranho)->patch(route('quadros.cartoes.entrega', [$quadro, $cartao]), ['data_entrega' => '2026-12-31'])->assertNotFound();
});
