<?php

namespace App\Acoes;

use App\Eventos\ListaMovida;
use App\Models\Lista;

/**
 * Move uma lista por intenção (D4): logo depois de outra lista do quadro, ou
 * no início. As listas do quadro são renumeradas 1, 2, 3…; as excluídas
 * ficam de fora.
 */
class MoverLista extends Acao
{
    public function executar(Lista $lista, ?int $depoisDe): Lista
    {
        return $this->transacao(function () use ($lista, $depoisDe) {
            $lista = Lista::query()->lockForUpdate()->findOrFail($lista->id);
            $antes = ['posicao' => $lista->posicao];

            $ordemAtual = $this->idsDoQuadro($lista);
            $semALista = array_values(array_filter($ordemAtual, fn (int $id) => $id !== $lista->id));
            $novaOrdem = Ordem::encaixar($semALista, $lista->id, $depoisDe);

            if ($novaOrdem === $ordemAtual) {
                return $lista;
            }

            foreach (Ordem::posicoes($novaOrdem) as $id => $posicao) {
                Lista::whereKey($id)->where('posicao', '!=', $posicao)->update(['posicao' => $posicao]);
            }

            $lista->refresh();

            $this->registrar(new ListaMovida(
                $lista,
                antes: $antes,
                depois: ['posicao' => $lista->posicao],
                quadroId: $lista->quadro_id,
            ));

            return $lista;
        });
    }

    /**
     * @return list<int>
     */
    private function idsDoQuadro(Lista $lista): array
    {
        return array_values(Lista::query()
            ->where('quadro_id', $lista->quadro_id)
            ->orderBy('posicao')
            ->orderBy('id')
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all());
    }
}
