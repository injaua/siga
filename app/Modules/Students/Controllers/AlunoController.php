<?php

namespace App\Modules\Students\Controllers;

use App\Modules\Students\Models\Aluno;
use App\Modules\Students\Repositories\AlunoRepository;
use App\Modules\Students\Requests\SaveAlunoRequest;
use App\Modules\Students\Resources\AlunoResource;
use App\Modules\Students\Services\AlunoService;
use App\Shared\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class AlunoController extends Controller
{
    public function __construct(
        private readonly AlunoRepository $repositorio,
        private readonly AlunoService $alunos,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return AlunoResource::collection($this->repositorio->pesquisar($request->only(['q', 'turma_id', 'sem_turma', 'per_page'])));
    }

    public function store(SaveAlunoRequest $request): AlunoResource
    {
        $aluno = $this->alunos->criar($request->validated());

        return new AlunoResource($aluno->load(['user', 'matriculaActual.turma']));
    }

    public function show(Aluno $aluno): AlunoResource
    {
        return new AlunoResource($aluno->load([
            'user',
            'matriculaActual.turma',
            'matriculas' => fn ($query) => $query->with(['turma', 'anoLectivo'])->latest('data_matricula'),
        ]));
    }

    public function update(SaveAlunoRequest $request, Aluno $aluno): AlunoResource
    {
        $this->alunos->actualizar($aluno, $request->validated());

        return new AlunoResource($aluno->refresh()->load(['user', 'matriculaActual.turma']));
    }

    public function destroy(Aluno $aluno): Response
    {
        $aluno->user->delete();

        return response()->noContent();
    }
}
