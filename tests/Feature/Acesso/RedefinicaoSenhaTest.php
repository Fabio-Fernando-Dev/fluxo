<?php

use App\Acoes\GerarLinkRedefinicao;
use App\Enums\TipoLinkAcesso;
use App\Models\EventoDominio;
use App\Models\LinkAcesso;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;

function gerarLinkSenha(User $admin, User $usuario): string
{
    return basename(app(GerarLinkRedefinicao::class)->executar($admin, $usuario)->url);
}

test('o Administrador gera um link de senha e vê o link uma única vez', function () {
    $admin = User::factory()->admin()->create();
    $usuario = User::factory()->create(['name' => 'Davi']);

    $this->actingAs($admin)
        ->from(route('admin.usuarios.index'))
        ->post(route('admin.usuarios.link-senha', $usuario))
        ->assertRedirect(route('admin.usuarios.index'));

    $flash = Session::get('inertia.flash_data')['linkGerado'];
    $link = LinkAcesso::sole();

    expect($flash['tipo'])->toBe('redefinicao_senha')
        ->and($flash['para'])->toBe('Davi')
        ->and($link->tipo)->toBe(TipoLinkAcesso::RedefinicaoSenha)
        ->and($link->user_id)->toBe($usuario->id)
        ->and($link->token_hash)->toBe(LinkAcesso::hashDoToken(basename($flash['url'])))
        ->and($link->expira_em->diffInHours(now(), true))->toEqualWithDelta(4, 0.01);

    $evento = EventoDominio::sole();
    expect($evento->tipo)->toBe('LinkRedefinicaoGerado')
        ->and($evento->user_id)->toBe($admin->id)
        ->and($evento->alvo_id)->toBe($usuario->id);
});

test('um link novo revoga os anteriores da mesma conta', function () {
    $admin = User::factory()->admin()->create();
    $usuario = User::factory()->create();
    $outro = User::factory()->create();

    $antigo = gerarLinkSenha($admin, $usuario);
    gerarLinkSenha($admin, $outro);
    $novo = gerarLinkSenha($admin, $usuario);

    $this->get(route('redefinir-senha.mostrar', $antigo))->assertNotFound();
    $this->get(route('redefinir-senha.mostrar', $novo))->assertOk();
    expect(LinkAcesso::emAberto()->count())->toBe(2);
});

test('não há link de senha para conta desativada ou pendente', function (string $estado) {
    $admin = User::factory()->admin()->create();
    $usuario = User::factory()->{$estado}()->create();

    $this->actingAs($admin)
        ->post(route('admin.usuarios.link-senha', $usuario))
        ->assertRedirect();

    expect(LinkAcesso::count())->toBe(0);
})->with(['desativado', 'pendente']);

test('redefinir a senha troca a senha, encerra as sessões e mantém o 2FA', function () {
    $admin = User::factory()->admin()->create();
    $usuario = User::factory()->withTwoFactor()->create(['remember_token' => 'token-antigo']);
    $token = gerarLinkSenha($admin, $usuario);

    DB::table('sessions')->insert([
        'id' => 'sessao-antiga',
        'user_id' => $usuario->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'teste',
        'payload' => '',
        'last_activity' => now()->timestamp,
    ]);

    $this->get(route('redefinir-senha.mostrar', $token))
        ->assertOk()
        ->assertInertia(fn ($pagina) => $pagina
            ->component('auth/RedefinirSenha')
            ->where('email', $usuario->email));

    $this->post(route('redefinir-senha.salvar', $token), [
        'password' => 'nova-senha-forte-1',
        'password_confirmation' => 'nova-senha-forte-1',
    ])->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Senha redefinida. Entre com a nova senha.');

    $usuario->refresh();

    expect(Hash::check('nova-senha-forte-1', $usuario->password))->toBeTrue()
        ->and($usuario->remember_token)->not->toBe('token-antigo')
        ->and($usuario->hasEnabledTwoFactorAuthentication())->toBeTrue()
        ->and(DB::table('sessions')->where('user_id', $usuario->id)->count())->toBe(0)
        ->and(LinkAcesso::sole()->usado_em)->not->toBeNull();

    $evento = EventoDominio::where('tipo', 'SenhaRedefinida')->sole();
    expect($evento->user_id)->toBe($usuario->id)
        ->and($evento->depois)->not->toHaveKey('password');

    $this->assertGuest();
});

test('o link de senha só pode ser usado uma vez', function () {
    $usuario = User::factory()->create();
    $token = gerarLinkSenha(User::factory()->admin()->create(), $usuario);

    $this->post(route('redefinir-senha.salvar', $token), [
        'password' => 'nova-senha-forte-1',
        'password_confirmation' => 'nova-senha-forte-1',
    ]);

    $this->post(route('redefinir-senha.salvar', $token), [
        'password' => 'outra-senha-forte-2',
        'password_confirmation' => 'outra-senha-forte-2',
    ])->assertRedirect(route('redefinir-senha.mostrar', $token));

    expect(Hash::check('nova-senha-forte-1', $usuario->refresh()->password))->toBeTrue();
});

test('o link de senha vence em 4 horas', function () {
    $token = gerarLinkSenha(User::factory()->admin()->create(), User::factory()->create());

    $this->travel(4)->hours();
    $this->travel(1)->minutes();

    $this->get(route('redefinir-senha.mostrar', $token))
        ->assertNotFound()
        ->assertInertia(fn ($pagina) => $pagina->component('auth/LinkInvalido'));
});

test('desativar a conta revoga os links de senha em aberto', function () {
    $admin = User::factory()->admin()->create();
    $usuario = User::factory()->create();
    $token = gerarLinkSenha($admin, $usuario);

    $this->actingAs($admin)->post(route('admin.usuarios.desativar', $usuario));
    $this->post(route('logout'));

    expect(LinkAcesso::sole()->revogado_em)->not->toBeNull();
    $this->get(route('redefinir-senha.mostrar', $token))->assertNotFound();
});

test('a redefinição valida a confirmação da senha', function () {
    $token = gerarLinkSenha(User::factory()->admin()->create(), User::factory()->create());

    $this->post(route('redefinir-senha.salvar', $token), [
        'password' => 'nova-senha-forte-1',
        'password_confirmation' => 'diferente',
    ])->assertSessionHasErrors('password');

    expect(LinkAcesso::sole()->usado_em)->toBeNull();
});

test('o Administrador revoga um link de senha em aberto', function () {
    $admin = User::factory()->admin()->create();
    $token = gerarLinkSenha($admin, User::factory()->create());

    $this->actingAs($admin)->post(route('admin.links.revogar', LinkAcesso::sole()));
    $this->post(route('logout'));

    $this->get(route('redefinir-senha.mostrar', $token))->assertNotFound();
});
