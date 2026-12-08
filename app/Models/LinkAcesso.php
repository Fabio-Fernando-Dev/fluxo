<?php

namespace App\Models;

use App\Enums\TipoLinkAcesso;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Convite ou link de redefinição de senha (D14, D25). O token em si nunca é
 * gravado, só o hash (D51): o link é mostrado uma única vez, ao ser gerado.
 *
 * @property int $id
 * @property TipoLinkAcesso $tipo
 * @property string $token_hash
 * @property int|null $user_id
 * @property int|null $criado_por
 * @property Carbon $expira_em
 * @property Carbon|null $usado_em
 * @property Carbon|null $revogado_em
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class LinkAcesso extends Model
{
    /**
     * Nome fixo: o pluralizador em português deduziria "link_acessos".
     */
    protected $table = 'links_acesso';

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoLinkAcesso::class,
            'expira_em' => 'datetime',
            'usado_em' => 'datetime',
            'revogado_em' => 'datetime',
        ];
    }

    public static function hashDoToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Encontra um link ainda válido pelo token. Vencido, usado, revogado ou
     * inexistente dá no mesmo: null.
     */
    public static function validoPeloToken(string $token, TipoLinkAcesso $tipo): ?self
    {
        return self::query()
            ->where('token_hash', self::hashDoToken($token))
            ->where('tipo', $tipo)
            ->emAberto()
            ->first();
    }

    /**
     * Links que ainda podem ser usados.
     *
     * @param  Builder<self>  $query
     */
    public function scopeEmAberto(Builder $query): void
    {
        $query->whereNull('usado_em')
            ->whereNull('revogado_em')
            ->where('expira_em', '>', now());
    }

    public function estaEmAberto(): bool
    {
        return $this->usado_em === null && $this->revogado_em === null && $this->expira_em->isFuture();
    }

    /**
     * A conta cuja senha será redefinida.
     *
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * O Administrador que gerou o link.
     *
     * @return BelongsTo<User, $this>
     */
    public function criador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'criado_por');
    }
}
