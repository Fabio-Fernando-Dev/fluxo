<?php

use App\Models\EventoDominio;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;

test('fluxo:instalar cria o Administrador aprovado', function () {
    $this->artisan('fluxo:instalar')
        ->expectsQuestion('Nome do Administrador', 'Ana Admin')
        ->expectsQuestion('E-mail do Administrador', 'Ana@Exemplo.com')
        ->expectsQuestion('Senha', 'senha-bem-forte-123')
        ->expectsQuestion('Repita a senha', 'senha-bem-forte-123')
        ->assertSuccessful();

    $admin = User::sole();

    expect($admin->ehAdmin())->toBeTrue()
        ->and($admin->email)->toBe('ana@exemplo.com')
        ->and($admin->estaAprovado())->toBeTrue()
        ->and(Hash::check('senha-bem-forte-123', $admin->password))->toBeTrue();

    $evento = EventoDominio::sole();

    expect($evento->tipo)->toBe('AdministradorCriado')
        ->and($evento->user_id)->toBeNull()
        ->and($evento->alvo_id)->toBe($admin->id);
});

test('fluxo:instalar recusa criar um segundo Administrador', function () {
    User::factory()->admin()->create();

    $this->artisan('fluxo:instalar')
        ->expectsOutputToContain('Já existe um Administrador')
        ->assertFailed();

    expect(User::count())->toBe(1);
});

test('o banco não aceita dois Administradores', function () {
    User::factory()->admin()->create();

    expect(fn () => User::factory()->admin()->create())->toThrow(QueryException::class);
});

test('fluxo:transferir-admin passa o cargo para outro usuário', function () {
    $antigo = User::factory()->admin()->create(['email' => 'antigo@exemplo.com']);
    $novo = User::factory()->create(['email' => 'novo@exemplo.com']);

    $this->artisan('fluxo:transferir-admin', ['email' => 'novo@exemplo.com'])
        ->expectsConfirmation('Passar o cargo de Administrador de antigo@exemplo.com para novo@exemplo.com?', 'yes')
        ->assertSuccessful();

    expect($antigo->refresh()->ehAdmin())->toBeFalse()
        ->and($novo->refresh()->ehAdmin())->toBeTrue();

    $evento = EventoDominio::sole();

    expect($evento->tipo)->toBe('AdministradorTransferido')
        ->and($evento->antes)->toBe(['admin_id' => $antigo->id])
        ->and($evento->depois)->toBe(['admin_id' => $novo->id]);
});

test('fluxo:transferir-admin não muda nada sem confirmação', function () {
    $antigo = User::factory()->admin()->create();
    $novo = User::factory()->create();

    $this->artisan('fluxo:transferir-admin', ['email' => $novo->email])
        ->expectsConfirmation("Passar o cargo de Administrador de {$antigo->email} para {$novo->email}?", 'no')
        ->assertFailed();

    expect($antigo->refresh()->ehAdmin())->toBeTrue()
        ->and($novo->refresh()->ehAdmin())->toBeFalse();
});

test('fluxo:transferir-admin recusa conta desativada ou pendente', function (string $estado) {
    $antigo = User::factory()->admin()->create();
    $novo = User::factory()->{$estado}()->create();

    $this->artisan('fluxo:transferir-admin', ['email' => $novo->email])
        ->expectsConfirmation("Passar o cargo de Administrador de {$antigo->email} para {$novo->email}?", 'yes')
        ->expectsOutputToContain('conta ativa e aprovada')
        ->assertFailed();

    expect($antigo->refresh()->ehAdmin())->toBeTrue();
})->with(['desativado', 'pendente']);
