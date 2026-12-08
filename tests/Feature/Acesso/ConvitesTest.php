<?php

use App\Acoes\GerarConvite;
use App\Acoes\GerarLinkRedefinicao;
use App\Enums\TipoLinkAcesso;
use App\Models\EventoDominio;
use App\Models\LinkAcesso;
use App\Models\User;
use Illuminate\Support\Facades\Session;

function gerarConvite(User $admin): string
{
    return basename(app(GerarConvite::class)->executar($admin)->url);
}

function dadosDaConta(array $extra = []): array
{
    return [
        'name' => 'Carla Nova',
        'email' => 'Carla@Exemplo.com',
        'password' => 'senha-forte-123',
        'password_confirmation' => 'senha-forte-123',
        ...$extra,
    ];
}

test('o Administrador gera um convite e vê o link uma única vez', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->from(route('admin.usuarios.index'))
        ->post(route('admin.convites.store'))
        ->assertRedirect(route('admin.usuarios.index'));

    $flash = Session::get('inertia.flash_data')['linkGerado'];
    $link = LinkAcesso::sole();
    $token = basename($flash['url']);

    expect($flash['tipo'])->toBe('convite')
        ->and($link->tipo)->toBe(TipoLinkAcesso::Convite)
        ->and($link->criado_por)->toBe($admin->id)
        ->and($link->token_hash)->toBe(LinkAcesso::hashDoToken($token))
        ->and($link->token_hash)->not->toContain($token)
        ->and($link->expira_em->diffInHours(now(), true))->toEqualWithDelta(48, 0.01)
        ->and(EventoDominio::sole()->tipo)->toBe('ConviteGerado');

    // Na próxima visita, o link já não aparece.
    $this->get(route('admin.usuarios.index'))
        ->assertInertia(fn ($pagina) => $pagina->has('convites', 1));

    expect(Session::get('inertia.flash_data'))->toBeNull();
});

test('quem não é Administrador não gera convite', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('admin.convites.store'))
        ->assertForbidden();

    expect(LinkAcesso::count())->toBe(0);
});

test('aceitar o convite cria uma conta pendente e já entra na tela de espera', function () {
    $admin = User::factory()->admin()->create();
    $token = gerarConvite($admin);

    $this->get(route('convite.mostrar', $token))
        ->assertOk()
        ->assertInertia(fn ($pagina) => $pagina->component('auth/AceitarConvite'));

    $this->post(route('convite.aceitar', $token), dadosDaConta())
        ->assertRedirect(route('aguardando-aprovacao'));

    $usuario = User::where('email', 'carla@exemplo.com')->sole();

    $this->assertAuthenticatedAs($usuario);

    expect($usuario->estaAprovado())->toBeFalse()
        ->and($usuario->ehAdmin())->toBeFalse()
        ->and(LinkAcesso::sole()->usado_em)->not->toBeNull()
        ->and(LinkAcesso::sole()->user_id)->toBe($usuario->id);

    $evento = EventoDominio::where('tipo', 'ConviteAceito')->sole();
    expect($evento->user_id)->toBe($usuario->id)
        ->and($evento->alvo_id)->toBe($usuario->id);
});

test('o convite só pode ser usado uma vez', function () {
    $token = gerarConvite(User::factory()->admin()->create());

    $this->post(route('convite.aceitar', $token), dadosDaConta());
    $this->post(route('logout'));

    $this->get(route('convite.mostrar', $token))
        ->assertNotFound()
        ->assertInertia(fn ($pagina) => $pagina->component('auth/LinkInvalido'));

    $this->post(route('convite.aceitar', $token), dadosDaConta(['email' => 'outra@exemplo.com']))
        ->assertRedirect(route('convite.mostrar', $token));

    expect(User::where('email', 'outra@exemplo.com')->exists())->toBeFalse();
});

test('link de convite vencido, revogado ou inexistente dá a mesma resposta', function (string $caso) {
    $token = gerarConvite(User::factory()->admin()->create());

    match ($caso) {
        'vencido' => $this->travel(49)->hours(),
        'revogado' => LinkAcesso::query()->update(['revogado_em' => now()]),
        'inexistente' => $token = str_repeat('x', 64),
    };

    $this->get(route('convite.mostrar', $token))
        ->assertNotFound()
        ->assertInertia(fn ($pagina) => $pagina->component('auth/LinkInvalido'));
})->with(['vencido', 'revogado', 'inexistente']);

test('um link de senha não serve como convite', function () {
    $admin = User::factory()->admin()->create();
    $usuario = User::factory()->create();
    $token = basename(app(GerarLinkRedefinicao::class)->executar($admin, $usuario)->url);

    $this->get(route('convite.mostrar', $token))->assertNotFound();
});

test('o e-mail do convite precisa ser único, sem diferenciar maiúsculas', function () {
    User::factory()->create(['email' => 'carla@exemplo.com']);
    $token = gerarConvite(User::factory()->admin()->create());

    $this->post(route('convite.aceitar', $token), dadosDaConta(['email' => 'CARLA@exemplo.com']))
        ->assertSessionHasErrors('email');

    expect(LinkAcesso::sole()->usado_em)->toBeNull();
    $this->assertGuest();
});

test('aceitar convite valida nome e confirmação da senha', function () {
    $token = gerarConvite(User::factory()->admin()->create());

    $this->post(route('convite.aceitar', $token), dadosDaConta(['name' => '', 'password_confirmation' => 'outra']))
        ->assertSessionHasErrors(['name', 'password']);
});

test('quem já está logado não abre o convite', function () {
    $token = gerarConvite(User::factory()->admin()->create());

    $this->actingAs(User::factory()->create())
        ->get(route('convite.mostrar', $token))
        ->assertRedirect();
});

test('o Administrador aprova uma conta pendente', function () {
    $admin = User::factory()->admin()->create();
    $pendente = User::factory()->pendente()->create();

    $this->actingAs($admin)
        ->from(route('admin.usuarios.index'))
        ->post(route('admin.usuarios.aprovar', $pendente))
        ->assertRedirect(route('admin.usuarios.index'));

    expect($pendente->refresh()->estaAprovado())->toBeTrue()
        ->and(EventoDominio::sole()->tipo)->toBe('ContaAprovada')
        ->and(EventoDominio::sole()->user_id)->toBe($admin->id);

    $this->actingAs($pendente)->get(route('dashboard'))->assertOk();
});

test('o Administrador recusa uma conta pendente e ela é apagada', function () {
    $admin = User::factory()->admin()->create();
    $token = gerarConvite($admin);
    $this->post(route('convite.aceitar', $token), dadosDaConta());
    $pendente = User::where('email', 'carla@exemplo.com')->sole();
    $this->post(route('logout'));

    $this->actingAs($admin)
        ->post(route('admin.usuarios.recusar', $pendente))
        ->assertRedirect();

    expect(User::find($pendente->id))->toBeNull();

    $evento = EventoDominio::where('tipo', 'ContaRecusada')->sole();
    expect($evento->user_id)->toBe($admin->id)
        ->and($evento->alvo_id)->toBe($pendente->id)
        ->and($evento->antes)->toBe(['name' => 'Carla Nova', 'email' => 'carla@exemplo.com']);
});

test('não se recusa nem se aprova de novo uma conta aprovada', function () {
    $admin = User::factory()->admin()->create();
    $usuario = User::factory()->create();

    $this->actingAs($admin)->post(route('admin.usuarios.recusar', $usuario));
    $this->actingAs($admin)->post(route('admin.usuarios.aprovar', $usuario));

    expect(User::find($usuario->id))->not->toBeNull()
        ->and(EventoDominio::count())->toBe(0);
});

test('o Administrador revoga um convite em aberto', function () {
    $admin = User::factory()->admin()->create();
    $token = gerarConvite($admin);

    $this->actingAs($admin)
        ->post(route('admin.links.revogar', LinkAcesso::sole()))
        ->assertRedirect();

    expect(LinkAcesso::sole()->revogado_em)->not->toBeNull()
        ->and(EventoDominio::where('tipo', 'LinkRevogado')->count())->toBe(1);

    $this->post(route('logout'));
    $this->get(route('convite.mostrar', $token))->assertNotFound();
});

test('o menu do Administrador mostra quantas contas aguardam aprovação', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->pendente()->count(2)->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertInertia(fn ($pagina) => $pagina->where('contasPendentes', 2));

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn ($pagina) => $pagina->where('contasPendentes', 0));
});
