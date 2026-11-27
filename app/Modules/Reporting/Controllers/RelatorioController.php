<?php

namespace App\Modules\Reporting\Controllers;

use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Reporting\Services\RelatorioService;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Relatórios por turma: lista nominal, desempenho (mapa de aproveitamento) e frequência.
 */
class RelatorioController extends Controller
{
    public function __construct(private readonly RelatorioService $relatorios) {}

    public function listaNominal(Request $request, Turma $turma): JsonResponse
    {
        $this->exigirAmbito($request, $turma);

        return response()->json(['data' => $this->relatorios->listaNominal($turma)]);
    }

    /**
     * MT do trimestre indicado, ou MFD quando trimestre = 0.
     */
    public function desempenho(Request $request, Turma $turma): JsonResponse
    {
        $this->exigirAmbito($request, $turma);

        return response()->json(['data' => $this->relatorios->desempenho($turma, $request->integer('trimestre'))]);
    }

    public function frequencia(Request $request, Turma $turma): JsonResponse
    {
        $this->exigirAmbito($request, $turma);

        return response()->json(['data' => $this->relatorios->frequencia($turma)]);
    }

    /**
     * Com âmbito pedagógico (ciclo, classe, turma ou disciplina), só as turmas do âmbito.
     */
    private function exigirAmbito(Request $request, Turma $turma): void
    {
        abort_unless(app(AmbitoPedagogico::class)->abrangeTurma($request->user(), $turma, 'relatorios.pedagogicos'), Response::HTTP_FORBIDDEN, __('Esta turma não está no seu âmbito.'));
    }
}
