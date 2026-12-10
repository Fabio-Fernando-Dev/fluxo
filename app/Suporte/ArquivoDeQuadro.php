<?php

namespace App\Suporte;

use App\Http\Controllers\Quadros\QuadroController;
use App\Models\Cartao;
use App\Models\Lista;
use App\Models\Quadro;
use Illuminate\Support\Str;

/**
 * Formato JSON de exportação e importação de um quadro.
 *
 *     {
 *       "formato": "fluxo",
 *       "versao": 1,
 *       "exportado_em": "2026-12-10T12:00:00+00:00",
 *       "quadro": {
 *         "nome": "Marketing",
 *         "listas": [
 *           {
 *             "nome": "A fazer",
 *             "arquivado": false,
 *             "cartoes": [
 *               {"titulo": "...", "descricao": null, "entrega": "2026-12-20", "arquivado": false}
 *             ]
 *           }
 *         ]
 *       }
 *     }
 *
 * A ordem das listas e dos cartões é a ordem dos arrays. Ficam de fora os
 * membros, os autores, os ids, a lixeira e o histórico: pessoas e ids valem só
 * para cada instalação. Uma versão nova do formato só acrescenta campos, e a
 * importação continua aceitando as anteriores.
 */
class ArquivoDeQuadro
{
    public const FORMATO = 'fluxo';

    public const VERSAO = 1;

    public const MAX_LISTAS = 200;

    public const MAX_CARTOES_POR_LISTA = 1000;

    public const MAX_CARTOES = 5000;

    /**
     * Tamanho máximo do arquivo, em KB (regra max de upload do Laravel).
     */
    public const MAX_KB = 10240;

    /**
     * @return array<string, mixed>
     */
    public static function exportar(Quadro $quadro): array
    {
        $listas = $quadro->listas()
            ->with(['cartoes' => fn ($consulta) => $consulta->orderBy('posicao')])
            ->orderBy('posicao')
            ->get();

        return [
            'formato' => self::FORMATO,
            'versao' => self::VERSAO,
            'exportado_em' => now()->toIso8601String(),
            'quadro' => [
                'nome' => $quadro->nome,
                'listas' => $listas->map(fn (Lista $lista) => [
                    'nome' => $lista->nome,
                    'arquivado' => $lista->arquivado_em !== null,
                    'cartoes' => $lista->cartoes->map(fn (Cartao $cartao) => [
                        'titulo' => $cartao->titulo,
                        'descricao' => $cartao->descricao,
                        'entrega' => $cartao->data_entrega?->toDateString(),
                        'arquivado' => $cartao->arquivado_em !== null,
                    ])->all(),
                ])->all(),
            ],
        ];
    }

    /**
     * Regras de validação do conteúdo do arquivo, com os limites da D76.
     *
     * @return array<string, mixed>
     */
    public static function regras(): array
    {
        return [
            'formato' => ['required', 'string', 'in:'.self::FORMATO],
            'versao' => ['required', 'integer', 'between:1,'.self::VERSAO],
            'quadro' => ['required', 'array'],
            'quadro.nome' => QuadroController::regrasDoNome(),
            'quadro.listas' => ['present', 'array', 'list', 'max:'.self::MAX_LISTAS],
            'quadro.listas.*' => ['array'],
            'quadro.listas.*.nome' => ['required', 'string', 'max:100'],
            'quadro.listas.*.arquivado' => ['sometimes', 'boolean'],
            'quadro.listas.*.cartoes' => ['sometimes', 'array', 'list', 'max:'.self::MAX_CARTOES_POR_LISTA],
            'quadro.listas.*.cartoes.*' => ['array'],
            'quadro.listas.*.cartoes.*.titulo' => ['required', 'string', 'max:255'],
            'quadro.listas.*.cartoes.*.descricao' => ['nullable', 'string', 'max:20000'],
            'quadro.listas.*.cartoes.*.entrega' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before:2100-01-01'],
            'quadro.listas.*.cartoes.*.arquivado' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Nome do arquivo baixado: o nome do quadro sem acentos nem espaços.
     */
    public static function nomeDoArquivo(Quadro $quadro): string
    {
        $base = Str::slug($quadro->nome);

        return ($base === '' ? 'quadro' : $base).'.json';
    }
}
