<?php

namespace App\Modules\Grades\Controllers;

use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Grades\Requests\LancarNotasRequest;
use App\Modules\Grades\Services\AvaliacaoService;
use App\Modules\Schools\Models\Configuracao;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Pauta trimestral de uma turma/disciplina (lançamento de ACS, ACP e AT).
 */
class PautaController extends Controller
{
    public function __construct(private readonly AvaliacaoService $avaliacao) {}

    public function show(Request $request, TurmaDisciplina $turmaDisciplina): JsonResponse
    {
        Gate::authorize('acompanhar', $turmaDisciplina);

        $trimestre = $request->integer('trimestre') ?: (int) Configuracao::valor('trimestre_actual');

        return $this->resposta($turmaDisciplina, max(1, min(3, $trimestre)), $request);
    }

    public function update(LancarNotasRequest $request, TurmaDisciplina $turmaDisciplina): JsonResponse
    {
        $trimestre = $request->integer('trimestre');

        $this->avaliacao->lancarNotas($turmaDisciplina, $trimestre, $request->validated('notas'));

        return $this->resposta($turmaDisciplina, $trimestre, $request);
    }

    private function resposta(TurmaDisciplina $turmaDisciplina, int $trimestre, Request $request): JsonResponse
    {
        $turmaDisciplina->loadMissing(['turma.anoLectivo', 'disciplina', 'professor.user']);

        return response()->json([
            'data' => [
                'trimestre' => $trimestre,
                'turma' => $turmaDisciplina->turma->nome,
                'classe' => $turmaDisciplina->turma->classe,
                'ano_lectivo' => $turmaDisciplina->turma->anoLectivo->ano,
                'disciplina' => $turmaDisciplina->disciplina->nome,
                'professor' => $turmaDisciplina->professor?->user->name,
                'pode_editar' => $request->user()->can('leccionar', $turmaDisciplina),
                'alunos' => $this->avaliacao->pauta($turmaDisciplina, $trimestre),
            ],
        ]);
    }
}
