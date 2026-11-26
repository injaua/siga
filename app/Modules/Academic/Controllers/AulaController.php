<?php

namespace App\Modules\Academic\Controllers;

use App\Modules\Academic\Models\Aula;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Academic\Requests\SaveAulaRequest;
use App\Modules\Academic\Resources\AulaResource;
use App\Modules\Students\Support\AlunoRepresentado;
use App\Shared\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class AulaController extends Controller
{
    public function index(TurmaDisciplina $turmaDisciplina): AnonymousResourceCollection
    {
        Gate::authorize('view', $turmaDisciplina);

        return AulaResource::collection(
            $turmaDisciplina->aulas()
                ->withCount(['conteudos', 'materiais', 'tarefas', 'presencas'])
                ->orderByDesc('data')
                ->get()
        );
    }

    public function store(SaveAulaRequest $request, TurmaDisciplina $turmaDisciplina): AulaResource
    {
        Gate::authorize('leccionar', $turmaDisciplina);

        return new AulaResource($turmaDisciplina->aulas()->create($request->validated()));
    }

    /**
     * Detalhe da aula. O aluno (ou o seu encarregado) recebe apenas a submissão desse aluno em cada tarefa.
     */
    public function show(Request $request, Aula $aula): AulaResource
    {
        Gate::authorize('view', $aula->turmaDisciplina);

        $alunoId = AlunoRepresentado::doPedido($request)?->id;

        $aula->load([
            'turmaDisciplina' => fn ($query) => $query->with(['turma', 'disciplina', 'professor.user']),
            'conteudos',
            'materiais',
            'tarefas' => fn ($query) => $alunoId
                ? $query->with(['submissoes' => fn ($sub) => $sub->where('aluno_id', $alunoId)])
                : $query->withCount('submissoes'),
        ]);

        return new AulaResource($aula);
    }

    public function update(SaveAulaRequest $request, Aula $aula): AulaResource
    {
        Gate::authorize('leccionar', $aula->turmaDisciplina);

        $aula->update($request->validated());

        return new AulaResource($aula);
    }

    public function destroy(Aula $aula): Response
    {
        Gate::authorize('leccionar', $aula->turmaDisciplina);

        $aula->delete();

        return response()->noContent();
    }
}
