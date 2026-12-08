<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * Registro de um evento de domínio (D71). Gravado pela ação, na mesma
 * transação da mudança. A tabela só recebe inserções.
 *
 * @property int $id
 * @property string $tipo
 * @property int|null $quadro_id
 * @property int|null $user_id
 * @property string|null $alvo_tipo
 * @property int|null $alvo_id
 * @property array<string, mixed>|null $antes
 * @property array<string, mixed>|null $depois
 * @property Carbon $created_at
 */
#[Fillable(['tipo', 'quadro_id', 'user_id', 'alvo_tipo', 'alvo_id', 'antes', 'depois'])]
class EventoDominio extends Model
{
    /**
     * Nome fixo: o pluralizador em português deduziria "evento_dominios".
     */
    protected $table = 'eventos_dominio';

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Eventos de domínio não podem ser alterados.');
        });

        static::deleting(function (): never {
            throw new LogicException('Eventos de domínio não podem ser apagados.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'antes' => 'array',
            'depois' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Quem fez a ação. Vazio em ações do sistema.
     *
     * @return BelongsTo<User, $this>
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * O item que mudou (cartão, lista, quadro...).
     *
     * @return MorphTo<Model, $this>
     */
    public function alvo(): MorphTo
    {
        return $this->morphTo('alvo', 'alvo_tipo', 'alvo_id');
    }
}
