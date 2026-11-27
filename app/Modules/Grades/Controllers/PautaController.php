<?php

namespace App\Modules\Grades\Controllers;

use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Grades\Requests\LancarDecRequest;
use App\Modules\Grades\Requests\LancarNotasRequest;
use App\Modules\Grades\Services\AvaliacaoService;
use App\Modules\Grades\Services\ImportacaoDecService;
use App\Modules\Schools\Models\Configuracao;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Lançamento de notas de uma turma/disciplina: o DEC (o ano inteiro numa folha, com ACS e AT)
 * e a pauta de um trimestre (mantida para quem a usa).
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

    /**
     * DEC: o ano inteiro da turma/disciplina numa folha (ACS e AT de cada trimestre, MT e média final).
     */
    public function dec(Request $request, TurmaDisciplina $turmaDisciplina): JsonResponse
    {
        Gate::authorize('acompanhar', $turmaDisciplina);

        return $this->respostaDec($turmaDisciplina, $request);
    }

    public function guardarDec(LancarDecRequest $request, TurmaDisciplina $turmaDisciplina): JsonResponse
    {
        $this->avaliacao->lancarNotasDec($turmaDisciplina, $request->validated('notas'));

        return $this->respostaDec($turmaDisciplina, $request);
    }

    /**
     * Lê um DEC em Excel ou CSV e devolve as notas do trimestre actual para rever na folha (não grava).
     */
    public function importarDec(Request $request, TurmaDisciplina $turmaDisciplina, ImportacaoDecService $importacao): JsonResponse
    {
        Gate::authorize('lancarNotas', $turmaDisciplina);
        $request->validate(['ficheiro' => ['required', 'file', 'max:5120', 'extensions:xlsx,csv']], [
            'ficheiro.extensions' => __('Envie o DEC em Excel (.xlsx) ou CSV.'),
        ]);
        $ficheiro = $request->file('ficheiro');

        return response()->json(['data' => $importacao->ler($turmaDisciplina, $ficheiro->getRealPath(), strtolower($ficheiro->getClientOriginalExtension()))]);
    }

    private function respostaDec(TurmaDisciplina $turmaDisciplina, Request $request): JsonResponse
    {
        $turmaDisciplina->loadMissing(['turma.anoLectivo', 'disciplina', 'professor.user']);

        return response()->json([
            'data' => [
                'turma' => $turmaDisciplina->turma->nome,
                'classe' => $turmaDisciplina->turma->classe,
                'turno' => $turmaDisciplina->turma->turno,
                'ano_lectivo' => $turmaDisciplina->turma->anoLectivo->ano,
                'disciplina' => $turmaDisciplina->disciplina->nome,
                'professor' => $turmaDisciplina->professor?->user->name,
                // Só o trimestre actual está aberto ao lançamento (e à importação).
                'trimestre_actual' => $this->avaliacao->trimestreActual(),
                'pode_editar' => $request->user()->can('leccionar', $turmaDisciplina),
                'alunos' => $this->avaliacao->dec($turmaDisciplina),
            ],
        ]);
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
