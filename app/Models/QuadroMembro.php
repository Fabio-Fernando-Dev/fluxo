<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Participação de uma pessoa em um quadro, com um papel (D7).
 *
 * @property int $id
 * @property int $quadro_id
 * @property int $user_id
 * @property int $papel_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Quadro $quadro
 * @property-read User $usuario
 * @property-read Papel $papel
 */
class QuadroMembro extends Model
{
    protected $table = 'quadro_membros';

    protected $guarded = ['id'];

    /**
     * @return BelongsTo<Quadro, $this>
     */
    public function quadro(): BelongsTo
    {
        return $this->belongsTo(Quadro::class, 'quadro_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Papel, $this>
     */
    public function papel(): BelongsTo
    {
        return $this->belongsTo(Papel::class, 'papel_id');
    }
}
