<?php

namespace App\Models;

use App\Enums\Permissao;
use App\Models\Permissao as RegistroDePermissao;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Quadro (D37). Só membros e o Administrador o veem (D30).
 *
 * @property int $id
 * @property string $nome
 * @property int|null $criado_por
 * @property Carbon|null $arquivado_em
 * @property Carbon|null $excluido_em
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, QuadroMembro> $membros
 * @property-read Collection<int, Lista> $listas
 */
class Quadro extends Model
{
    use SoftDeletes;

    /**
     * A lixeira usa excluido_em (D32, D37).
     */
    public const DELETED_AT = 'excluido_em';

    protected $table = 'quadros';

    protected $guarded = ['id'];

    /**
     * Permissões já calculadas neste pedido, por usuário.
     *
     * @var array<int, list<Permissao>>
     */
    private array $permissoesPorUsuario = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'arquivado_em' => 'datetime',
            'excluido_em' => 'datetime',
        ];
    }

    /**
     * @return HasMany<QuadroMembro, $this>
     */
    public function membros(): HasMany
    {
        return $this->hasMany(QuadroMembro::class, 'quadro_id');
    }

    /**
     * @return HasMany<Lista, $this>
     */
    public function listas(): HasMany
    {
        return $this->hasMany(Lista::class, 'quadro_id');
    }

    /**
     * Cartões do quadro, pela lista (D60). Cartão de lista excluída fica de
     * fora, porque a lista excluída fica de fora da junção.
     *
     * @return HasManyThrough<Cartao, Lista, $this>
     */
    public function cartoes(): HasManyThrough
    {
        return $this->hasManyThrough(Cartao::class, Lista::class, 'quadro_id', 'lista_id')
            ->whereNull('listas.excluido_em');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function criador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'criado_por');
    }

    public function membroDe(User $usuario): ?QuadroMembro
    {
        return $this->membros()->where('user_id', $usuario->id)->with('papel.permissoes')->first();
    }

    public function temMembro(User $usuario): bool
    {
        return $this->membros()->where('user_id', $usuario->id)->exists();
    }

    /**
     * Permissões que o papel da pessoa dá neste quadro. Quem não é membro não
     * tem nenhuma. O Administrador é liberado à parte, no Gate::before (D69).
     *
     * @return list<Permissao>
     */
    public function permissoesDe(User $usuario): array
    {
        if (! array_key_exists($usuario->id, $this->permissoesPorUsuario)) {
            $registros = $this->membroDe($usuario)?->papel->permissoes->all() ?? [];

            $this->permissoesPorUsuario[$usuario->id] = array_values(array_map(
                fn (RegistroDePermissao $registro) => Permissao::from($registro->nome),
                $registros,
            ));
        }

        return $this->permissoesPorUsuario[$usuario->id];
    }

    public function permite(User $usuario, Permissao $permissao): bool
    {
        return in_array($permissao, $this->permissoesDe($usuario), true);
    }

    /**
     * Esquece as permissões calculadas (depois de mudar papéis).
     */
    public function esquecerPermissoes(): void
    {
        $this->permissoesPorUsuario = [];
    }
}
