<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Lista de um quadro (D37). Excluir a lista esconde os cartões dela junto, e
 * restaurá-la os traz de volta (D39).
 *
 * @property int $id
 * @property int $quadro_id
 * @property string $nome
 * @property int $posicao
 * @property Carbon|null $arquivado_em
 * @property Carbon|null $excluido_em
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Quadro $quadro
 * @property-read Collection<int, Cartao> $cartoes
 */
class Lista extends Model
{
    use SoftDeletes;

    public const DELETED_AT = 'excluido_em';

    protected $table = 'listas';

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'posicao' => 'integer',
            'arquivado_em' => 'datetime',
            'excluido_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Quadro, $this>
     */
    public function quadro(): BelongsTo
    {
        return $this->belongsTo(Quadro::class, 'quadro_id');
    }

    /**
     * @return HasMany<Cartao, $this>
     */
    public function cartoes(): HasMany
    {
        return $this->hasMany(Cartao::class, 'lista_id');
    }
}
