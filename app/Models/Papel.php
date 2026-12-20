<?php

namespace App\Models;

use App\Enums\Permissao as PermissaoEnum;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Papel do catálogo único da organização (D10, D20). Os quatro padrão vêm
 * gravados pela migration; o nome deles é também chave de tradução.
 *
 * @property int $id
 * @property string $nome
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, Permissao> $permissoes
 */
class Papel extends Model
{
    public const GERENTE = 'Gerente';

    protected $table = 'papeis';

    protected $guarded = ['id'];

    /**
     * @return BelongsToMany<Permissao, $this>
     */
    public function permissoes(): BelongsToMany
    {
        return $this->belongsToMany(Permissao::class, 'papel_permissao', 'papel_id', 'permissao_id');
    }

    public static function gerente(): self
    {
        return self::where('nome', self::GERENTE)->firstOrFail();
    }

    public function tem(PermissaoEnum $permissao): bool
    {
        return $this->permissoes->contains('nome', $permissao->value);
    }
}
