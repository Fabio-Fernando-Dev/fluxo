<?php

namespace App\Console\Commands;

use App\Acoes\TransferirAdministrador;
use App\Excecoes\AcaoRecusada;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

use function Laravel\Prompts\confirm;

/**
 * Passa o cargo de Administrador para outro usuário (D28). A troca só é
 * possível por este comando, nunca pela interface.
 */
class TransferirAdmin extends Command
{
    protected $signature = 'fluxo:transferir-admin {email : E-mail do novo Administrador}';

    protected $description = 'Passa o cargo de Administrador para outro usuário';

    public function handle(TransferirAdministrador $transferir): int
    {
        $novo = User::where('email', Str::lower($this->argument('email')))->first();

        if ($novo === null) {
            $this->error('Nenhum usuário com esse e-mail.');

            return self::FAILURE;
        }

        $atual = User::where('eh_admin', true)->first();

        $pergunta = $atual
            ? "Passar o cargo de Administrador de {$atual->email} para {$novo->email}?"
            : "Tornar {$novo->email} o Administrador?";

        if (! confirm($pergunta, default: false)) {
            $this->line('Nada foi alterado.');

            return self::FAILURE;
        }

        try {
            $transferir->peloSistema()->executar($novo);
        } catch (AcaoRecusada $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("{$novo->email} agora é o Administrador.");

        if (! $novo->hasEnabledTwoFactorAuthentication()) {
            $this->line('No próximo login, será pedido que ative a autenticação em dois fatores.');
        }

        return self::SUCCESS;
    }
}
