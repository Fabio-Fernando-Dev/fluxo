<?php

namespace App\Acoes;

use App\Eventos\CartaoMovido;
use App\Excecoes\AcaoRecusada;
use App\Models\Cartao;
use App\Models\Lista;

/**
 * Move um cartão por intenção (D4): para a lista de destino, logo depois de
 * outro cartão (ou no início). Só entre listas do mesmo quadro (D63). As
 * listas afetadas são renumeradas 1, 2, 3…; itens excluídos ficam de fora.
 */
class MoverCartao extends Acao
{
    public function executar(Cartao $cartao, Lista $destino, ?int $depoisDe): Cartao
    {
        return $this->transacao(function () use ($cartao, $destino, $depoisDe) {
            $cartao = Cartao::query()->lockForUpdate()->findOrFail($cartao->id);
            $origem = $cartao->lista;

            if ($origem->quadro_id !== $destino->quadro_id) {
                throw new AcaoRecusada('Cartões só podem ser movidos entre listas do mesmo quadro.');
            }

            $antes = ['lista_id' => $origem->id, 'posicao' => $cartao->posicao];

            $novaOrdem = Ordem::encaixar($this->idsDaLista($destino, sem: $cartao->id), $cartao->id, $depoisDe);
            $posicoes = Ordem::posicoes($novaOrdem);

            if ($origem->id === $destino->id && $this->idsDaLista($origem) === $novaOrdem) {
                return $cartao;
            }

            if ($origem->id !== $destino->id) {
                $cartao->update(['lista_id' => $destino->id]);
                $this->gravarPosicoes(Ordem::posicoes($this->idsDaLista($origem)));
            }

            $this->gravarPosicoes($posicoes);
            $cartao->refresh();

            $this->registrar(new CartaoMovido(
                $cartao,
                antes: $antes,
                depois: ['lista_id' => $destino->id, 'posicao' => $cartao->posicao],
                quadroId: $destino->quadro_id,
            ));

            return $cartao;
        });
    }

    /**
     * @return list<int>
     */
    private function idsDaLista(Lista $lista, ?int $sem = null): array
    {
        return array_values($lista->cartoes()
            ->when($sem !== null, fn ($consulta) => $consulta->whereKeyNot($sem))
            ->orderBy('posicao')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all());
    }

    /**
     * @param  array<int, int>  $posicoes
     */
    private function gravarPosicoes(array $posicoes): void
    {
        foreach ($posicoes as $id => $posicao) {
            Cartao::whereKey($id)->where('posicao', '!=', $posicao)->update(['posicao' => $posicao]);
        }
    }
}
