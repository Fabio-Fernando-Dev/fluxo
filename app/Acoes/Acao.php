<?php

namespace App\Acoes;

use App\Eventos\EventoDeDominio;
use App\Models\EventoDominio;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Base das ações (D71): toda mudança de dados passa por uma ação; controllers
 * não alteram dados diretamente.
 *
 * Cada ação expõe um método executar(...) com os próprios parâmetros e, dentro
 * dele, faz a mudança em $this->transacao() e registra o evento com
 * $this->registrar():
 *
 *     public function executar(Cartao $cartao, Lista $lista): Cartao
 *     {
 *         return $this->transacao(function () use ($cartao, $lista) {
 *             // ... altera os dados ...
 *             $this->registrar(new CartaoMovido($cartao, $antes, $depois, $quadroId));
 *
 *             return $cartao;
 *         });
 *     }
 */
abstract class Acao
{
    private ?User $autor = null;

    private bool $autorDefinido = false;

    private int $profundidade = 0;

    /**
     * Define quem faz a ação. Sem chamar este método, vale o usuário logado.
     */
    public function como(User $autor): static
    {
        $this->autor = $autor;
        $this->autorDefinido = true;

        return $this;
    }

    /**
     * Marca a ação como feita pelo sistema (ex.: tarefa do agendador): o
     * evento fica sem autor.
     */
    public function peloSistema(): static
    {
        $this->autor = null;
        $this->autorDefinido = true;

        return $this;
    }

    /**
     * Executa a mudança em uma transação. Se algo falhar, a mudança e os
     * eventos registrados são desfeitos juntos.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    protected function transacao(Closure $callback): mixed
    {
        $this->profundidade++;

        try {
            return DB::transaction($callback);
        } finally {
            $this->profundidade--;
        }
    }

    /**
     * Grava o evento em eventos_dominio, na transação atual, e o despacha aos
     * ouvintes, que só o recebem depois da confirmação.
     */
    protected function registrar(EventoDeDominio $evento): EventoDominio
    {
        if ($this->profundidade === 0) {
            throw new LogicException('Eventos de domínio só podem ser registrados dentro de transacao().');
        }

        $evento->autorId = $this->autorDefinido ? $this->autor?->id : $this->usuarioLogado()?->id;

        $evento->registro = EventoDominio::create([
            'tipo' => $evento->tipo(),
            'quadro_id' => $evento->quadroId,
            'user_id' => $evento->autorId,
            'alvo_tipo' => $evento->alvo?->getMorphClass(),
            'alvo_id' => $evento->alvo?->getKey(),
            'antes' => $evento->antes,
            'depois' => $evento->depois,
        ]);

        event($evento);

        return $evento->registro;
    }

    private function usuarioLogado(): ?User
    {
        $usuario = Auth::user();

        return $usuario instanceof User ? $usuario : null;
    }
}
