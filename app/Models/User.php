<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $eh_admin
 * @property Carbon|null $aprovado_em
 * @property Carbon|null $desativado_em
 * @property string|null $idioma
 * @property string|null $fuso_horario
 */
#[Fillable(['name', 'email', 'password', 'idioma', 'fuso_horario'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Nome fixo: com o pluralizador em português (D83), o Laravel deduziria
     * "useres". A tabela users é imposta pelo framework e fica em inglês.
     */
    protected $table = 'users';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'eh_admin' => 'boolean',
            'aprovado_em' => 'datetime',
            'desativado_em' => 'datetime',
        ];
    }

    /**
     * O Administrador global (D13).
     */
    public function ehAdmin(): bool
    {
        return $this->eh_admin;
    }

    /**
     * Conta não desativada (D35).
     */
    public function estaAtivo(): bool
    {
        return $this->desativado_em === null;
    }

    /**
     * Conta aprovada pelo Administrador (D64). Sem aprovação, está pendente.
     */
    public function estaAprovado(): bool
    {
        return $this->aprovado_em !== null;
    }

    /**
     * Pode usar o sistema: ativa e aprovada.
     */
    public function podeAcessar(): bool
    {
        return $this->estaAtivo() && $this->estaAprovado();
    }
}
