<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Cartão (D37). O quadro vem pela lista, sem quadro_id próprio (D60).
 *
 * @property int $id
 * @property int $lista_id
 * @property string $titulo
 * @property string|null $descricao
 * @property Carbon|null $data_entrega
 * @property int $posicao
 * @property int|null $criado_por
 * @property Carbon|null $arquivado_em
 * @property Carbon|null $excluido_em
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Lista $lista
 */
class Cartao extends Model
{
    use SoftDeletes;

    public const DELETED_AT = 'excluido_em';

    protected $table = 'cartoes';

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'posicao' => 'integer',
            'data_entrega' => 'date',
            'arquivado_em' => 'datetime',
            'excluido_em' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Lista, $this>
     */
    public function lista(): BelongsTo
    {
        return $this->belongsTo(Lista::class, 'lista_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function criador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'criado_por');
    }

    /**
     * Atrasado = data de entrega anterior a hoje no fuso de quem vê (D31).
     */
    public function estaAtrasado(string $fuso): bool
    {
        return $this->data_entrega !== null
            && $this->data_entrega->toDateString() < now($fuso)->toDateString();
    }
}
