<?php

namespace App\Modules\Assessments\Controllers;

use App\Modules\Academic\Models\Aula;
use App\Modules\Assessments\Models\Tarefa;
use App\Modules\Assessments\Requests\SaveTarefaRequest;
use App\Modules\Assessments\Resources\TarefaResource;
use App\Modules\Students\Support\AlunoRepresentado;
use App\Shared\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class TarefaController extends Controller
{
    /**
     * Tarefas das turmas/disciplinas do utilizador.
     * Aluno: inclui a sua submissão. Professor: inclui contagem de submissões por avaliar.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();
        $aluno = AlunoRepresentado::doPedido($request);

        $query = Tarefa::query()
            ->whereHas('aula.turmaDisciplina', fn ($sub) => $sub
                ->visivelPara($user, $aluno)
                ->whereHas('turma.anoLectivo', fn ($ano) => $ano->where('activo', true)))
            ->with(['aula.turmaDisciplina' => fn ($sub) => $sub->with(['turma', 'disciplina'])])
            ->orderBy('data_limite');

        if ($aluno !== null) {
            $query->with(['submissoes' => fn ($sub) => $sub->where('aluno_id', $aluno?->id ?? 0)]);
        } else {
            $query->withCount([
                'submissoes',
                'submissoes as por_avaliar_count' => fn ($sub) => $sub->whereNull('avaliado_em'),
            ]);
        }

        return TarefaResource::collection($query->get());
    }

    public function store(SaveTarefaRequest $request, Aula $aula): TarefaResource
    {
        Gate::authorize('leccionar', $aula->turmaDisciplina);

        return new TarefaResource($aula->tarefas()->create($request->validated()));
    }

    public function show(Request $request, Tarefa $tarefa): TarefaResource
    {
        Gate::authorize('view', $tarefa->aula->turmaDisciplina);

        $alunoId = AlunoRepresentado::doPedido($request)?->id;

        $tarefa->load(['aula.turmaDisciplina' => fn ($sub) => $sub->with(['turma', 'disciplina'])]);

        if ($alunoId) {
            $tarefa->load(['submissoes' => fn ($sub) => $sub->where('aluno_id', $alunoId)]);
        } else {
            $tarefa->loadCount('submissoes');
        }

        return new TarefaResource($tarefa);
    }

    public function update(SaveTarefaRequest $request, Tarefa $tarefa): TarefaResource
    {
        Gate::authorize('leccionar', $tarefa->aula->turmaDisciplina);

        $tarefa->update($request->validated());

        return new TarefaResource($tarefa);
    }

    public function destroy(Tarefa $tarefa): Response
    {
        Gate::authorize('leccionar', $tarefa->aula->turmaDisciplina);

        $tarefa->delete();

        return response()->noContent();
    }
}
