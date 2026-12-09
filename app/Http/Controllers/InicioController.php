<?php

namespace App\Http\Controllers;

use App\Models\Quadro;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Início (D52): os quadros dos quais a pessoa é membro. Os arquivados ficam
 * numa seção à parte (D58).
 */
class InicioController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var User $usuario */
        $usuario = $request->user();

        $quadros = Quadro::query()
            ->whereHas('membros', fn (Builder $consulta) => $consulta->where('user_id', $usuario->id))
            ->withCount('membros')
            ->orderBy('nome')
            ->get();

        $resumo = fn (Quadro $quadro) => [
            'id' => $quadro->id,
            'nome' => $quadro->nome,
            'membros' => $quadro->membros_count,
        ];

        return Inertia::render('Inicio', [
            'quadros' => $quadros->whereNull('arquivado_em')->values()->map($resumo),
            'arquivados' => $quadros->whereNotNull('arquivado_em')->values()->map($resumo),
        ]);
    }
}
