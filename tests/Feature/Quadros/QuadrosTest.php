<?php

use App\Acoes\AdicionarMembro;
use App\Acoes\CriarQuadro;
use App\Models\EventoDominio;
use App\Models\Papel;
use App\Models\Quadro;
use App\Models\User;

test('qualquer usuário cria um quadro e vira Gerente dele', function () {
    $usuario = User::factory()->create();

    $resposta = $this->actingAs($usuario)->post(route('quadros.store'), ['nome' => 'Marketing']);

    $quadro = Quadro::sole();
    $resposta->assertRedirect(route('quadros.show', $quadro));

    expect($quadro->nome)->toBe('Marketing')
        ->and($quadro->criado_por)->toBe($usuario->id)
        ->and($quadro->membroDe($usuario)->papel->nome)->toBe('Gerente');

    $evento = EventoDominio::sole();
    expect($evento->tipo)->toBe('QuadroCriado')
        ->and($evento->quadro_id)->toBe($quadro->id)
        ->and($evento->user_id)->toBe($usuario->id);
});

test('o nome do quadro é obrigatório e tem até 100 caracteres', function (string $nome) {
    $this->actingAs(User::factory()->create())
        ->post(route('quadros.store'), ['nome' => $nome])
        ->assertSessionHasErrors('nome');

    expect(Quadro::count())->toBe(0);
})->with(['vazio' => '', 'longo demais' => str_repeat('a', 101)]);

test('o nome pode ter exatamente 100 caracteres', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('quadros.store'), ['nome' => str_repeat('a', 100)])
        ->assertSessionHasNoErrors();
});

test('o início mostra só os quadros dos quais a pessoa é membro', function () {
    $usuario = User::factory()->create();
    $outro = User::factory()->create();
    $meu = app(CriarQuadro::class)->executar($usuario, 'B meu');
    $convidado = app(CriarQuadro::class)->executar($outro, 'A onde fui adicionado');
    app(AdicionarMembro::class)->executar($convidado, $usuario, Papel::where('nome', 'Leitor')->sole());
    app(CriarQuadro::class)->executar($outro, 'Alheio');
    $arquivado = app(CriarQuadro::class)->executar($usuario, 'Velho');
    $arquivado->update(['arquivado_em' => now()]);

    $this->actingAs($usuario)
        ->get(route('inicio'))
        ->assertInertia(fn ($pagina) => $pagina
            ->component('Inicio')
            ->has('quadros', 2)
            ->where('quadros.0.nome', 'A onde fui adicionado')
            ->where('quadros.0.membros', 2)
            ->where('quadros.1.id', $meu->id)
            ->has('arquivados', 1)
            ->where('arquivados.0.nome', 'Velho'));
});

test('quem gerencia o quadro o renomeia', function () {
    $gerente = User::factory()->create();
    $quadro = app(CriarQuadro::class)->executar($gerente, 'Antigo');

    $this->actingAs($gerente)
        ->patch(route('quadros.update', $quadro), ['nome' => 'Novo'])
        ->assertRedirect();

    expect($quadro->fresh()->nome)->toBe('Novo');

    $evento = EventoDominio::where('tipo', 'QuadroRenomeado')->sole();
    expect($evento->antes)->toBe(['nome' => 'Antigo'])
        ->and($evento->depois)->toBe(['nome' => 'Novo'])
        ->and($evento->quadro_id)->toBe($quadro->id);
});

test('membro sem a permissão não renomeia o quadro', function (string $papel) {
    $quadro = app(CriarQuadro::class)->executar(User::factory()->create(), 'Antigo');
    $membro = User::factory()->create();
    app(AdicionarMembro::class)->executar($quadro, $membro, Papel::where('nome', $papel)->sole());

    $this->actingAs($membro)
        ->patch(route('quadros.update', $quadro), ['nome' => 'Novo'])
        ->assertForbidden();

    expect($quadro->fresh()->nome)->toBe('Antigo');
})->with(['Supervisor', 'Usuário', 'Leitor']);
