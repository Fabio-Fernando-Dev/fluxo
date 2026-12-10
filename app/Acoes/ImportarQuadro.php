<?php

namespace App\Acoes;

use App\Eventos\QuadroImportado;
use App\Models\Papel;
use App\Models\Quadro;
use App\Models\User;

/**
 * Cria um quadro novo a partir do conteúdo de um arquivo JSON já validado
 * (App\Suporte\ArquivoDeQuadro). Nunca mistura com um quadro existente. Quem
 * importa recebe o papel Gerente e vira o autor dos cartões.
 */
class ImportarQuadro extends Acao
{
    /**
     * @param  array{nome: string, listas: list<array{nome: string, arquivado?: bool, cartoes?: list<array{titulo: string, descricao?: string|null, entrega?: string|null, arquivado?: bool}>}>}  $dados
     */
    public function executar(User $criador, array $dados): Quadro
    {
        return $this->como($criador)->transacao(function () use ($criador, $dados) {
            $quadro = Quadro::create(['nome' => $dados['nome'], 'criado_por' => $criador->id]);

            $quadro->membros()->create([
                'user_id' => $criador->id,
                'papel_id' => Papel::gerente()->id,
            ]);

            $agora = now();
            $totalDeCartoes = 0;

            foreach ($dados['listas'] as $i => $dadosDaLista) {
                $lista = $quadro->listas()->create([
                    'nome' => $dadosDaLista['nome'],
                    'posicao' => $i + 1,
                    'arquivado_em' => ($dadosDaLista['arquivado'] ?? false) ? $agora : null,
                ]);

                foreach ($dadosDaLista['cartoes'] ?? [] as $j => $dadosDoCartao) {
                    $descricao = $dadosDoCartao['descricao'] ?? null;

                    $lista->cartoes()->create([
                        'titulo' => $dadosDoCartao['titulo'],
                        // Texto vazio vale como sem descrição, como na edição.
                        'descricao' => $descricao === '' ? null : $descricao,
                        'data_entrega' => $dadosDoCartao['entrega'] ?? null,
                        'posicao' => $j + 1,
                        'criado_por' => $criador->id,
                        'arquivado_em' => ($dadosDoCartao['arquivado'] ?? false) ? $agora : null,
                    ]);

                    $totalDeCartoes++;
                }
            }

            $this->registrar(new QuadroImportado(
                $quadro,
                depois: [
                    'nome' => $quadro->nome,
                    'listas' => count($dados['listas']),
                    'cartoes' => $totalDeCartoes,
                ],
                quadroId: $quadro->id,
            ));

            return $quadro;
        });
    }
}
