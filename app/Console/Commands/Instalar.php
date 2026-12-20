<?php

namespace App\Console\Commands;

use App\Acoes\CriarAdministrador;
use App\Excecoes\AcaoRecusada;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Cria o Administrador global (D28). Roda uma vez, depois das migrations.
 */
class Instalar extends Command
{
    protected $signature = 'fluxo:instalar';

    protected $description = 'Cria o Administrador do Fluxo';

    public function handle(CriarAdministrador $criarAdministrador): int
    {
        if (User::where('eh_admin', true)->exists()) {
            $this->error('Já existe um Administrador. Para trocá-lo, use fluxo:transferir-admin.');

            return self::FAILURE;
        }

        $nome = text(
            label: 'Nome do Administrador',
            required: true,
            validate: fn (string $valor) => $this->validar('nome', $valor, ['string', 'max:255']),
        );

        $email = Str::lower(text(
            label: 'E-mail do Administrador',
            required: true,
            validate: fn (string $valor) => $this->validar('e-mail', Str::lower($valor), [
                'email', 'max:255', Rule::unique(User::class, 'email'),
            ]),
        ));

        $senha = password(
            label: 'Senha',
            required: true,
            validate: fn (string $valor) => $this->validar('senha', $valor, [Password::defaults()]),
        );

        password(
            label: 'Repita a senha',
            required: true,
            validate: fn (string $valor) => $valor === $senha ? null : 'As senhas não conferem.',
        );

        try {
            $admin = $criarAdministrador->peloSistema()->executar($nome, $email, $senha);
        } catch (AcaoRecusada $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Administrador criado: {$admin->email}.");
        $this->line('No primeiro login, será pedido que ative a autenticação em dois fatores.');

        return self::SUCCESS;
    }

    /**
     * @param  array<int, mixed>  $regras
     */
    private function validar(string $campo, string $valor, array $regras): ?string
    {
        $validador = Validator::make([$campo => $valor], [$campo => $regras]);

        return $validador->fails() ? $validador->errors()->first($campo) : null;
    }
}
