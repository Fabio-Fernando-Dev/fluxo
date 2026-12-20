<?php

use App\Models\User;
use Illuminate\Support\Facades\DB;

// Com o pluralizador em português, constrained() sem o nome da tabela
// apontaria para "useres" (D83). Estes testes garantem a ligação com users.

test('uma chave de acesso pode ser cadastrada para um usuário', function () {
    $usuario = User::factory()->create();

    $usuario->passkeys()->create([
        'name' => 'Chrome em Linux',
        'credential_id' => 'credencial-de-teste',
        'credential' => ['chave' => 'valor'],
    ]);

    expect($usuario->passkeys()->count())->toBe(1);
});

test('as chaves de acesso são apagadas junto com o usuário', function () {
    $usuario = User::factory()->create();

    $usuario->passkeys()->create([
        'name' => 'Chrome em Linux',
        'credential_id' => 'credencial-de-teste',
        'credential' => ['chave' => 'valor'],
    ]);

    $usuario->delete();

    expect(DB::table('passkeys')->count())->toBe(0);
});
