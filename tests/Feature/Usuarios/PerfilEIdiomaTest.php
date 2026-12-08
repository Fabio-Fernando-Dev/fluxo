<?php

use App\Models\EventoDominio;
use App\Models\User;

test('idioma e fuso horário são salvos no perfil e geram um evento', function () {
    $usuario = User::factory()->create(['name' => 'Ana']);

    $this->actingAs($usuario)
        ->patch(route('profile.update'), [
            'name' => 'Ana',
            'email' => $usuario->email,
            'idioma' => 'es',
            'fuso_horario' => 'America/Manaus',
        ])
        ->assertSessionHasNoErrors();

    $usuario->refresh();

    expect($usuario->idioma)->toBe('es')
        ->and($usuario->fuso_horario)->toBe('America/Manaus');

    $evento = EventoDominio::sole();

    expect($evento->tipo)->toBe('PerfilAtualizado')
        ->and($evento->antes)->toBe(['idioma' => null, 'fuso_horario' => null])
        ->and($evento->depois)->toBe(['idioma' => 'es', 'fuso_horario' => 'America/Manaus']);
});

test('"Automático" limpa o idioma e o fuso do perfil', function () {
    $usuario = User::factory()->create(['idioma' => 'en', 'fuso_horario' => 'Europe/Lisbon']);

    $this->actingAs($usuario)
        ->patch(route('profile.update'), [
            'name' => $usuario->name,
            'email' => $usuario->email,
            'idioma' => '',
            'fuso_horario' => '',
        ])
        ->assertSessionHasNoErrors();

    expect($usuario->refresh()->idioma)->toBeNull()
        ->and($usuario->fuso_horario)->toBeNull();
});

test('salvar o perfil sem mudanças não gera evento', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)->patch(route('profile.update'), [
        'name' => $usuario->name,
        'email' => $usuario->email,
    ]);

    expect(EventoDominio::count())->toBe(0);
});

test('idioma e fuso inválidos são recusados', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)
        ->patch(route('profile.update'), [
            'name' => $usuario->name,
            'email' => $usuario->email,
            'idioma' => 'fr',
            'fuso_horario' => 'Lugar/Nenhum',
        ])
        ->assertSessionHasErrors(['idioma', 'fuso_horario']);
});

test('sem idioma no perfil, vale o idioma do navegador', function () {
    $this->withHeader('Accept-Language', 'es-ES,es;q=0.9')
        ->get(route('login'))
        ->assertInertia(fn ($pagina) => $pagina->where('idioma', 'es'));

    $this->withHeader('Accept-Language', 'de-DE')
        ->get(route('login'))
        ->assertInertia(fn ($pagina) => $pagina->where('idioma', 'pt_BR'));
});

test('o idioma do perfil vale mais que o do navegador', function () {
    $usuario = User::factory()->create(['idioma' => 'en']);

    $this->actingAs($usuario)
        ->withHeader('Accept-Language', 'es-ES')
        ->get(route('dashboard'))
        ->assertInertia(fn ($pagina) => $pagina->where('idioma', 'en'));
});

test('o fuso do perfil vale mais que o do navegador', function () {
    $usuario = User::factory()->create(['fuso_horario' => 'Asia/Tokyo']);

    $this->actingAs($usuario)
        ->withUnencryptedCookie('fuso_horario', 'Europe/Lisbon')
        ->get(route('dashboard'))
        ->assertInertia(fn ($pagina) => $pagina->where('fusoHorario', 'Asia/Tokyo'));

    $outro = User::factory()->create();

    $this->actingAs($outro)
        ->withUnencryptedCookie('fuso_horario', 'Europe/Lisbon')
        ->get(route('dashboard'))
        ->assertInertia(fn ($pagina) => $pagina->where('fusoHorario', 'Europe/Lisbon'));
});

test('trocar a senha gera um evento sem a senha', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)
        ->from(route('security.edit'))
        ->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'nova-senha-123',
            'password_confirmation' => 'nova-senha-123',
        ])
        ->assertSessionHasNoErrors();

    $evento = EventoDominio::sole();

    expect($evento->tipo)->toBe('SenhaAlterada')
        ->and($evento->antes)->toBeNull()
        ->and($evento->depois)->toBeNull();
});

test('o perfil não tem mais a opção de excluir a conta', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)->delete('/settings/profile', ['password' => 'password'])->assertStatus(405);

    expect($usuario->fresh())->not->toBeNull();
});
