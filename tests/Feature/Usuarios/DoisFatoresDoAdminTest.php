<?php

use App\Models\User;

test('o Administrador sem 2FA é levado para a tela de segurança', function () {
    $admin = User::factory()->create(['eh_admin' => true]);

    $this->actingAs($admin)->get(route('dashboard'))->assertRedirect(route('security.edit'));
    $this->actingAs($admin)->get(route('admin.usuarios.index'))->assertRedirect(route('security.edit'));
    $this->actingAs($admin)->get(route('profile.edit'))->assertRedirect(route('security.edit'));
});

test('o Administrador sem 2FA ainda acessa a tela de segurança e o que ela precisa', function () {
    $admin = User::factory()->create(['eh_admin' => true]);

    $this->actingAs($admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk()
        ->assertInertia(fn ($pagina) => $pagina->where('exigeDoisFatores', true));

    $this->actingAs($admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->post(route('two-factor.enable'))
        ->assertRedirect();
});

test('o Administrador com 2FA usa o sistema normalmente', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($pagina) => $pagina->where('exigeDoisFatores', false));
});

test('o Administrador não pode desativar o 2FA', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->delete(route('two-factor.disable'))
        ->assertForbidden();

    expect($admin->refresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
});

test('o 2FA continua opcional para os demais usuários', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)->get(route('dashboard'))->assertOk();
});
