<?php

use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/*
 * Os testes usam banco em memória, dentro de uma transação (RefreshDatabase),
 * e o VACUUM não roda em transação. Aqui o backup usa uma conexão própria,
 * "arquivo", para um SQLite numa pasta temporária, com as cópias em outra.
 */
beforeEach(function () {
    $this->temporaria = sys_get_temp_dir().'/fluxo-backup-'.bin2hex(random_bytes(4));
    $this->pasta = $this->temporaria.'/backups';
    File::ensureDirectoryExists($this->temporaria);

    $banco = $this->temporaria.'/banco.sqlite';
    touch($banco);
    config([
        'database.connections.arquivo' => ['driver' => 'sqlite', 'database' => $banco, 'prefix' => '', 'foreign_key_constraints' => true],
        'database.default' => 'arquivo',
        'fluxo.backups.pasta' => $this->pasta,
    ]);

    DB::connection('arquivo')->statement('CREATE TABLE notas (id INTEGER PRIMARY KEY, texto TEXT)');
    DB::connection('arquivo')->table('notas')->insert([['texto' => 'primeira'], ['texto' => 'segunda']]);
});

afterEach(function () {
    DB::purge('arquivo');
    config(['database.default' => 'sqlite']);
    File::deleteDirectory($this->temporaria);
});

test('cria uma cópia que abre como SQLite e contém os dados', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-10 06:00:00', 'UTC'));

    $this->artisan('fluxo:backup')->assertSuccessful();

    $copia = $this->pasta.'/fluxo-2026-12-10-060000.sqlite';
    expect(File::exists($copia))->toBeTrue();

    $pdo = new PDO('sqlite:'.$copia);
    expect($pdo->query('SELECT texto FROM notas ORDER BY id')->fetchAll(PDO::FETCH_COLUMN))->toBe(['primeira', 'segunda'])
        ->and($pdo->query('PRAGMA integrity_check')->fetchColumn())->toBe('ok');
});

test('apaga as cópias com mais de 14 dias e mantém as outras', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-20 06:00:00', 'UTC'));
    File::ensureDirectoryExists($this->pasta);

    $nomes = [
        'fluxo-2026-12-05-060000.sqlite', // 15 dias: apaga
        'fluxo-2026-11-01-060000.sqlite', // bem antiga: apaga
        'fluxo-2026-12-06-060000.sqlite', // 14 dias: fica
        'fluxo-2026-12-19-153000.sqlite', // ontem: fica
        'fluxo-2026-12-19-170000.sqlite', // duas no mesmo dia: ficam as duas
        'anotacoes.txt',                   // fora do padrão: não é tocado
        'fluxo-2020-01-01.sqlite',         // fora do padrão: não é tocado
    ];

    foreach ($nomes as $nome) {
        File::put($this->pasta.'/'.$nome, 'x');
    }

    $this->artisan('fluxo:backup')
        ->expectsOutputToContain('Cópias antigas apagadas: 2.')
        ->assertSuccessful();

    $restantes = collect(File::files($this->pasta))->map->getFilename()->sort()->values()->all();

    expect($restantes)->toBe([
        'anotacoes.txt',
        'fluxo-2020-01-01.sqlite',
        'fluxo-2026-12-06-060000.sqlite',
        'fluxo-2026-12-19-153000.sqlite',
        'fluxo-2026-12-19-170000.sqlite',
        'fluxo-2026-12-20-060000.sqlite',
    ]);
});

test('recusa banco em memória', function () {
    config(['database.connections.arquivo.database' => ':memory:']);
    DB::purge('arquivo');

    $this->artisan('fluxo:backup')
        ->expectsOutputToContain('só funciona com o banco SQLite em arquivo')
        ->assertFailed();

    expect(File::isDirectory($this->pasta))->toBeFalse();
});

test('está agendado todo dia às 3 h de Brasília', function () {
    $evento = collect(app(Schedule::class)->events())
        ->first(fn (Event $evento) => str_contains((string) $evento->command, 'fluxo:backup'));

    expect($evento)->not->toBeNull()
        ->and($evento->expression)->toBe('0 3 * * *')
        ->and($evento->timezone)->toBe('America/Sao_Paulo')
        ->and($evento->withoutOverlapping)->toBeTrue();
});
