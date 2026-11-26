<?php

namespace App\Modules\Academic\Controllers;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Services\TransicaoAnoService;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use App\Shared\Support\NaEscola;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Abertura do ano seguinte e transição dos alunos (renovação das matrículas em lote).
 */
class TransicaoAnoController extends Controller
{
    public function __construct(private readonly TransicaoAnoService $transicao) {}

    public function abrir(Request $request, AnoLectivo $anoLectivo): RegistoResource
    {
        $dados = $request->validate([
            'ano' => ['required', 'integer', 'between:2000,2100'],
            'data_inicio' => ['required', 'date'],
            'data_fim' => ['required', 'date', 'after:data_inicio'],
            'copiar_turmas' => ['sometimes', 'boolean'],
            'copiar_atribuicoes' => ['sometimes', 'boolean'],
        ]);

        return new RegistoResource($this->transicao->abrirAno($anoLectivo, $dados)->loadCount('turmas'));
    }

    public function previa(Request $request, AnoLectivo $anoLectivo): JsonResponse
    {
        $destino = AnoLectivo::query()->findOrFail($request->validate(['destino_id' => ['required', 'integer', NaEscola::existe('anos_lectivos')]])['destino_id']);

        return response()->json(['data' => [
            'alunos' => $this->transicao->previa($anoLectivo, $destino),
            'turmas' => $destino->turmas()->orderBy('classe')->orderBy('nome')->get(['id', 'nome', 'classe', 'turno']),
        ]]);
    }

    public function executar(Request $request, AnoLectivo $anoLectivo): JsonResponse
    {
        $dados = $request->validate([
            'destino_id' => ['required', 'integer', NaEscola::existe('anos_lectivos'), Rule::notIn([$anoLectivo->id])],
            'decisoes' => ['required', 'array', 'min:1'],
            'decisoes.*.matricula_id' => ['required', 'integer'],
            'decisoes.*.accao' => ['required', Rule::in(['matricular', 'concluir', 'ignorar'])],
            'decisoes.*.turma_id' => ['nullable', 'integer'],
            'activar_destino' => ['sometimes', 'boolean'],
        ]);

        return response()->json(['data' => $this->transicao->executar(
            $anoLectivo,
            AnoLectivo::query()->findOrFail($dados['destino_id']),
            $dados['decisoes'],
            $request->boolean('activar_destino'),
        )]);
    }
}
