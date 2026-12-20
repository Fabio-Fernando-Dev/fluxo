<?php

use App\Models\EventoDominio;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;

test('apaga contas pendentes há mais de 7 dias, sem autor no evento', function () {
    $antiga = User::factory()->pendente()->create(['created_at' => now()->subDays(8)]);
    $recente = User::factory()->pendente()->create(['created_at' => now()->subDays(6)]);
    $aprovadaAntiga = User::factory()->create(['created_at' => now()->subDays(30)]);

    $this->artisan('fluxo:limpar-pendentes')
        ->expectsOutputToContain('Contas pendentes apagadas: 1.')
        ->assertSuccessful();

    expect(User::find($antiga->id))->toBeNull()
        ->and(User::find($recente->id))->not->toBeNull()
        ->and(User::find($aprovadaAntiga->id))->not->toBeNull();

    $evento = EventoDominio::sole();
    expect($evento->tipo)->toBe('ContaRecusada')
        ->and($evento->user_id)->toBeNull()
        ->and($evento->alvo_id)->toBe($antiga->id);
});

test('a limpeza roda todo dia às 3h30 de Brasília', function () {
    $evento = collect(app(Schedule::class)->events())
        ->first(fn ($evento) => str_contains($evento->command, 'fluxo:limpar-pendentes'));

    expect($evento)->not->toBeNull()
        ->and($evento->expression)->toBe('30 3 * * *')
        ->and($evento->timezone)->toBe('America/Sao_Paulo');
});
