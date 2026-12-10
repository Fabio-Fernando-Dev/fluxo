<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use PDO;
use Throwable;

/**
 * Cópia do banco SQLite com VACUUM INTO (D24), que é segura com o sistema em
 * uso e no modo WAL. A cópia é conferida com PRAGMA integrity_check; depois,
 * as cópias com mais de 14 dias (pela data no nome) são apagadas. Roda todo
 * dia às 3 h de Brasília pelo agendador (routes/console.php, D75).
 *
 * Para restaurar: pare o sistema e copie o arquivo de volta para
 * database/database.sqlite.
 */
class Backup extends Command
{
    protected $signature = 'fluxo:backup';

    protected $description = 'Faz a cópia diária do banco e apaga as com mais de 14 dias';

    /** fluxo-AAAA-MM-DD-HHMMSS.sqlite, com data e hora em UTC. */
    private const PADRAO = '/^fluxo-(\d{4}-\d{2}-\d{2})-\d{6}\.sqlite$/';

    public function handle(): int
    {
        $conexao = DB::connection();

        if ($conexao->getDriverName() !== 'sqlite' || $conexao->getDatabaseName() === ':memory:') {
            $this->error('O backup só funciona com o banco SQLite em arquivo.');

            return self::FAILURE;
        }

        $pasta = (string) config('fluxo.backups.pasta');
        File::ensureDirectoryExists($pasta);

        $agora = Carbon::now('UTC');
        $destino = $pasta.DIRECTORY_SEPARATOR.'fluxo-'.$agora->format('Y-m-d-His').'.sqlite';

        $conexao->statement('VACUUM INTO ?', [$destino]);

        if (! $this->copiaIntegra($destino)) {
            File::delete($destino);
            $this->error('A cópia falhou na conferência de integridade e foi apagada.');
            Log::error('Backup do banco falhou na conferência de integridade.', ['arquivo' => $destino]);

            return self::FAILURE;
        }

        $apagadas = $this->apagarAntigas($pasta, $agora);
        $tamanho = round(File::size($destino) / 1024, 1);

        $this->info("Backup criado: {$destino} ({$tamanho} KB).");
        $this->info("Cópias antigas apagadas: {$apagadas}.");
        Log::info('Backup do banco criado.', ['arquivo' => $destino, 'kb' => $tamanho, 'antigas_apagadas' => $apagadas]);

        return self::SUCCESS;
    }

    private function copiaIntegra(string $arquivo): bool
    {
        try {
            $pdo = new PDO('sqlite:'.$arquivo);

            $resultado = $pdo->query('PRAGMA integrity_check');

            return $resultado !== false && $resultado->fetchColumn() === 'ok';
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Apaga as cópias cuja data no nome é anterior a hoje menos 14 dias.
     * Arquivos fora do padrão de nome não são tocados.
     */
    private function apagarAntigas(string $pasta, Carbon $agora): int
    {
        $limite = $agora->copy()->startOfDay()->subDays((int) config('fluxo.backups.dias'))->toDateString();
        $apagadas = 0;

        foreach (File::files($pasta) as $arquivo) {
            if (preg_match(self::PADRAO, $arquivo->getFilename(), $partes) === 1 && $partes[1] < $limite) {
                File::delete($arquivo->getPathname());
                $apagadas++;
            }
        }

        return $apagadas;
    }
}
