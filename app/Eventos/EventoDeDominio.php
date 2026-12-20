<?php

namespace App\Eventos;

use App\Models\EventoDominio;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Database\Eloquent\Model;

/**
 * Base dos eventos de domínio (D71), ex.: CartaoMovido.
 *
 * É criado e registrado por uma ação (App\Acoes\Acao). Por implementar
 * ShouldDispatchAfterCommit, os ouvintes só o recebem depois que a transação
 * da ação é confirmada; se ela for desfeita, o evento é descartado.
 */
abstract class EventoDeDominio implements ShouldDispatchAfterCommit
{
    /**
     * Preenchido pela ação ao registrar o evento.
     */
    public ?int $autorId = null;

    /**
     * Linha gravada em eventos_dominio, preenchida pela ação ao registrar.
     */
    public ?EventoDominio $registro = null;

    /**
     * @param  array<string, mixed>|null  $antes  Dados do alvo antes da mudança.
     * @param  array<string, mixed>|null  $depois  Dados do alvo depois da mudança.
     */
    public function __construct(
        public readonly ?Model $alvo = null,
        public readonly ?array $antes = null,
        public readonly ?array $depois = null,
        public readonly ?int $quadroId = null,
    ) {}

    /**
     * Nome gravado na coluna tipo. Por padrão, o nome curto da classe.
     */
    public function tipo(): string
    {
        return class_basename(static::class);
    }
}
