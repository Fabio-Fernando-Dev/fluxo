<?php

use App\Models\EventoDominio;
use App\Models\User;
use Illuminate\Support\Facades\DB;

test('o Administrador desativa uma conta e ela perde o acesso na hora', function () {
    $admin = User::factory()->admin()->create();
    $usuario = User::factory()->create(['remember_token' => 'token-antigo']);

    DB::table('sessions')->insert([
        'id' => 'sessao-do-usuario',
        'user_id' => $usuario->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'teste',
        'payload' => '',
        'last_activity' => now()->timestamp,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.usuarios.desativar', $usuario))
        ->assertRedirect();

    $usuario->refresh();

    expect($usuario->estaAtivo())->toBeFalse()
        ->and($usuario->remember_token)->not->toBe('token-antigo')
        ->and(DB::table('sessions')->where('user_id', $usuario->id)->count())->toBe(0);

    $evento = EventoDominio::sole();

    expect($evento->tipo)->toBe('UsuarioDesativado')
        ->and($evento->user_id)->toBe($admin->id)
        ->and($evento->alvo_id)->toBe($usuario->id);

    // Uma sessão que ainda estivesse aberta é encerrada no pedido seguinte.
    $this->actingAs($usuario)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Esta conta está desativada.');

    $this->assertGuest();
});

test('uma conta desativada não consegue entrar', function () {
    $usuario = User::factory()->desativado()->create();

    $this->post(route('login.store'), [
        'email' => $usuario->email,
        'password' => 'password',
    ])->assertSessionHasErrors(['email' => 'Esta conta está desativada.']);

    $this->assertGuest();
});

test('uma conta pendente não consegue entrar', function () {
    $usuario = User::factory()->pendente()->create();

    $this->post(route('login.store'), [
        'email' => $usuario->email,
        'password' => 'password',
    ])->assertSessionHasErrors(['email' => 'Esta conta ainda aguarda a aprovação do Administrador.']);

    $this->assertGuest();
});

test('uma sessão de conta pendente é encerrada', function () {
    $usuario = User::factory()->pendente()->create();

    $this->actingAs($usuario)
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});

test('o Administrador não pode ser desativado', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->from(route('admin.usuarios.index'))
        ->post(route('admin.usuarios.desativar', $admin))
        ->assertRedirect(route('admin.usuarios.index'));

    expect($admin->refresh()->estaAtivo())->toBeTrue()
        ->and(EventoDominio::count())->toBe(0);
});

test('o Administrador reativa uma conta desativada', function () {
    $admin = User::factory()->admin()->create();
    $usuario = User::factory()->desativado()->create();

    $this->actingAs($admin)
        ->post(route('admin.usuarios.reativar', $usuario))
        ->assertRedirect();

    expect($usuario->refresh()->estaAtivo())->toBeTrue()
        ->and(EventoDominio::sole()->tipo)->toBe('UsuarioReativado');

    $this->post(route('logout'));

    $this->post(route('login.store'), [
        'email' => $usuario->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($usuario);
});

test('quem não é Administrador não acessa a administração', function () {
    $usuario = User::factory()->create();
    $outro = User::factory()->create();

    $this->actingAs($usuario)->get(route('admin.usuarios.index'))->assertForbidden();
    $this->actingAs($usuario)->post(route('admin.usuarios.desativar', $outro))->assertForbidden();
    $this->actingAs($usuario)->post(route('admin.usuarios.reativar', $outro))->assertForbidden();

    expect($outro->refresh()->estaAtivo())->toBeTrue();
});

test('o Administrador vê a lista de usuários com a situação de cada um', function () {
    $admin = User::factory()->admin()->create(['name' => 'A Admin']);
    User::factory()->desativado()->create(['name' => 'B Desativado']);
    User::factory()->pendente()->create(['name' => 'C Pendente']);

    $this->actingAs($admin)
        ->get(route('admin.usuarios.index'))
        ->assertInertia(fn ($pagina) => $pagina
            ->component('admin/Usuarios')
            ->where('usuarios.0.situacao', 'ativo')
            ->where('usuarios.0.ehAdmin', true)
            ->where('usuarios.1.situacao', 'desativado')
            ->where('usuarios.2.situacao', 'pendente'));
});
