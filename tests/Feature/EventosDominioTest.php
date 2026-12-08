<?php

use App\Models\EventoDominio;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Suporte\RenomearUsuario;
use Tests\Suporte\UsuarioRenomeado;

test('a mudança e o evento são gravados juntos', function () {
    $autor = User::factory()->create();
    $alvo = User::factory()->create(['name' => 'Nome antigo']);

    $this->actingAs($autor);

    (new RenomearUsuario)->executar($alvo, 'Nome novo');

    expect($alvo->refresh()->name)->toBe('Nome novo');

    $evento = EventoDominio::sole();

    expect($evento->tipo)->toBe('UsuarioRenomeado')
        ->and($evento->user_id)->toBe($autor->id)
        ->and($evento->quadro_id)->toBe(7)
        ->and($evento->alvo_tipo)->toBe($alvo->getMorphClass())
        ->and($evento->alvo_id)->toBe($alvo->id)
        ->and($evento->antes)->toBe(['name' => 'Nome antigo'])
        ->and($evento->depois)->toBe(['name' => 'Nome novo'])
        ->and($evento->created_at)->not->toBeNull()
        ->and($evento->autor->is($autor))->toBeTrue()
        ->and($evento->alvo->is($alvo))->toBeTrue();
});

test('uma falha desfaz a mudança e o evento', function () {
    $alvo = User::factory()->create(['name' => 'Nome antigo']);

    expect(fn () => (new RenomearUsuario)->executar($alvo, 'Nome novo', falharDepoisDeRegistrar: true))
        ->toThrow(RuntimeException::class, 'Falha simulada.');

    expect($alvo->refresh()->name)->toBe('Nome antigo')
        ->and(EventoDominio::count())->toBe(0);
});

test('os ouvintes só recebem o evento depois da confirmação da transação', function () {
    $alvo = User::factory()->create(['name' => 'Nome antigo']);
    $nivelForaDaAcao = DB::transactionLevel();
    $recebidos = [];

    Event::listen(UsuarioRenomeado::class, function (UsuarioRenomeado $evento) use (&$recebidos) {
        $recebidos[] = ['evento' => $evento, 'nivel' => DB::transactionLevel()];
    });

    (new RenomearUsuario)->executar($alvo, 'Nome novo');

    expect($recebidos)->toHaveCount(1)
        ->and($recebidos[0]['nivel'])->toBe($nivelForaDaAcao)
        ->and($recebidos[0]['evento']->registro?->id)->toBe(EventoDominio::sole()->id);
});

test('os ouvintes não recebem o evento quando a transação falha', function () {
    $alvo = User::factory()->create();
    $recebidos = 0;

    Event::listen(UsuarioRenomeado::class, function () use (&$recebidos) {
        $recebidos++;
    });

    try {
        (new RenomearUsuario)->executar($alvo, 'Nome novo', falharDepoisDeRegistrar: true);
    } catch (RuntimeException) {
        // esperado
    }

    expect($recebidos)->toBe(0);
});

test('o autor pode ser definido explicitamente ou ser o sistema', function () {
    $logado = User::factory()->create();
    $outro = User::factory()->create();
    $alvo = User::factory()->create();

    $this->actingAs($logado);

    (new RenomearUsuario)->como($outro)->executar($alvo, 'Por outro');
    (new RenomearUsuario)->peloSistema()->executar($alvo, 'Pelo sistema');

    expect(EventoDominio::orderBy('id')->pluck('user_id')->all())->toBe([$outro->id, null]);
});

test('um evento não pode ser registrado fora de uma transação da ação', function () {
    $alvo = User::factory()->create();

    expect(fn () => (new RenomearUsuario)->registrarSemTransacao($alvo))
        ->toThrow(LogicException::class);

    expect(EventoDominio::count())->toBe(0);
});

test('um evento gravado não pode ser alterado nem apagado', function () {
    $alvo = User::factory()->create(['name' => 'Nome antigo']);

    (new RenomearUsuario)->executar($alvo, 'Nome novo');

    $evento = EventoDominio::sole();

    expect(fn () => $evento->update(['tipo' => 'Outro']))
        ->toThrow(LogicException::class, 'Eventos de domínio não podem ser alterados.');

    expect(fn () => $evento->delete())
        ->toThrow(LogicException::class, 'Eventos de domínio não podem ser apagados.');

    expect(EventoDominio::sole()->tipo)->toBe('UsuarioRenomeado');
});
