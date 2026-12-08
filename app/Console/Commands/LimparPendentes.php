<?php

namespace App\Console\Commands;

use App\Acoes\RecusarConta;
use App\Models\User;
use Illuminate\Console\Command;

/**
 * Apaga contas pendentes há mais de 7 dias (D66). Roda todo dia pelo
 * agendador (routes/console.php); o evento fica sem autor.
 */
class LimparPendentes extends Command
{
    protected $signature = 'fluxo:limpar-pendentes';

    protected $description = 'Apaga contas que aguardam aprovação há mais de 7 dias';

    public function handle(RecusarConta $recusar): int
    {
        $vencidas = User::whereNull('aprovado_em')
            ->where('created_at', '<', now()->subDays(7))
            ->get();

        foreach ($vencidas as $usuario) {
            $recusar->peloSistema()->executar($usuario);
        }

        $this->info("Contas pendentes apagadas: {$vencidas->count()}.");

        return self::SUCCESS;
    }
}
