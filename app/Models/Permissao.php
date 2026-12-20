<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Registro de uma permissão no banco. O nome é um valor do enum
 * App\Enums\Permissao (D21).
 *
 * @property int $id
 * @property string $nome
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Permissao extends Model
{
    protected $table = 'permissoes';

    protected $guarded = ['id'];

    /**
     * @return BelongsToMany<Papel, $this>
     */
    public function papeis(): BelongsToMany
    {
        return $this->belongsToMany(Papel::class, 'papel_permissao', 'permissao_id', 'papel_id');
    }
}
