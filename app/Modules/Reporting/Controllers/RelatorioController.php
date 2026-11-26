<?php

namespace App\Modules\Reporting\Controllers;

use App\Modules\Academic\Models\Turma;
use App\Modules\Reporting\Services\RelatorioService;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Relatórios por turma: lista nominal, desempenho (mapa de aproveitamento) e frequência.
 */
class RelatorioController extends Controller
{
    public function __construct(private readonly RelatorioService $relatorios) {}

    public function listaNominal(Turma $turma): JsonResponse
    {
        return response()->json(['data' => $this->relatorios->listaNominal($turma)]);
    }

    /**
     * MT do trimestre indicado, ou MFD quando trimestre = 0.
     */
    public function desempenho(Request $request, Turma $turma): JsonResponse
    {
        return response()->json(['data' => $this->relatorios->desempenho($turma, $request->integer('trimestre'))]);
    }

    public function frequencia(Turma $turma): JsonResponse
    {
        return response()->json(['data' => $this->relatorios->frequencia($turma)]);
    }
}
