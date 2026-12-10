<?php

namespace App\Http\Controllers\Quadros;

use App\Acoes\ImportarQuadro;
use App\Http\Controllers\Controller;
use App\Models\Quadro;
use App\Models\User;
use App\Suporte\ArquivoDeQuadro;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Exportar um quadro para JSON e importar um JSON como quadro novo.
 */
class ArquivoDeQuadroController extends Controller
{
    /**
     * Qualquer membro exporta: o Leitor já vê tudo o que vai no arquivo.
     */
    public function exportar(Quadro $quadro): JsonResponse
    {
        Gate::authorize('view', $quadro);

        return response()
            ->json(
                ArquivoDeQuadro::exportar($quadro),
                options: JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
            )
            ->header('Content-Disposition', HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT,
                ArquivoDeQuadro::nomeDoArquivo($quadro),
            ));
    }

    /**
     * Qualquer usuário ativo importa, como quem cria um quadro, e vira Gerente.
     */
    public function importar(Request $request, ImportarQuadro $importar): RedirectResponse
    {
        $request->validate([
            'arquivo' => ['required', 'file', 'max:'.ArquivoDeQuadro::MAX_KB],
        ]);

        /** @var UploadedFile $arquivo */
        $arquivo = $request->file('arquivo');
        $dados = json_decode((string) file_get_contents($arquivo->getRealPath()), true);

        if (! is_array($dados)) {
            throw ValidationException::withMessages([
                'arquivo' => __('O arquivo não é um JSON válido.'),
            ]);
        }

        $validador = Validator::make($dados, ArquivoDeQuadro::regras());
        $recusa = ValidationException::withMessages([
            'arquivo' => __('O arquivo não é uma exportação válida do Fluxo, ou passa dos limites de tamanho.'),
        ]);

        if ($validador->fails()) {
            throw $recusa;
        }

        /** @var array{nome: string, listas: list<array{nome: string, arquivado?: bool, cartoes?: list<array{titulo: string, descricao?: string|null, entrega?: string|null, arquivado?: bool}>}>} $quadro */
        $quadro = $validador->validated()['quadro'];

        $totalDeCartoes = array_sum(array_map(fn (array $lista) => count($lista['cartoes'] ?? []), $quadro['listas']));

        if ($totalDeCartoes > ArquivoDeQuadro::MAX_CARTOES) {
            throw $recusa;
        }

        /** @var User $usuario */
        $usuario = $request->user();

        return redirect()->route('quadros.show', $importar->executar($usuario, $quadro));
    }
}
