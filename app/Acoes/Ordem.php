<?php

namespace App\Acoes;

/**
 * Encaixe por intenção (D4): "coloque X logo depois de A", ou "no início" sem
 * A. Se A não estiver mais ali, X vai para o fim. Trabalha sobre a ordem atual
 * lida do banco, então movimentos de itens diferentes nunca se sobrescrevem.
 */
final class Ordem
{
    /**
     * @param  list<int>  $ordemAtual  ids na ordem atual, já sem o item movido
     * @return list<int> a nova ordem, com o item encaixado
     */
    public static function encaixar(array $ordemAtual, int $item, ?int $depoisDe): array
    {
        if ($depoisDe === null) {
            return [$item, ...$ordemAtual];
        }

        $indice = array_search($depoisDe, $ordemAtual, true);

        if ($indice === false) {
            return [...$ordemAtual, $item];
        }

        array_splice($ordemAtual, $indice + 1, 0, [$item]);

        return $ordemAtual;
    }

    /**
     * Posição (1, 2, 3…) de cada id na ordem dada.
     *
     * @param  list<int>  $ordem
     * @return array<int, int> id => posição
     */
    public static function posicoes(array $ordem): array
    {
        $posicoes = [];

        foreach ($ordem as $indice => $id) {
            $posicoes[$id] = $indice + 1;
        }

        return $posicoes;
    }
}
