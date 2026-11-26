<?php

namespace App\Modules\Admissions\Controllers;

use App\Modules\Academic\Models\Turma;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Admissions\Requests\SaveMatriculaRequest;
use App\Modules\Admissions\Resources\MatriculaResource;
use App\Modules\Admissions\Services\MatriculaService;
use App\Modules\Students\Models\Aluno;
use App\Shared\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class MatriculaController extends Controller
{
    public function __construct(private readonly MatriculaService $matriculas) {}

    public function store(SaveMatriculaRequest $request): MatriculaResource
    {
        $matricula = $this->matriculas->matricular(
            Aluno::query()->findOrFail($request->validated('aluno_id')),
            Turma::query()->findOrFail($request->validated('turma_id')),
            $request->validated('data_matricula'),
        );

        return new MatriculaResource($matricula->load(['turma', 'anoLectivo', 'aluno.user']));
    }

    /**
     * Altera o estado (ex.: transferida, desistente) ou a turma dentro do mesmo ano lectivo.
     */
    public function update(SaveMatriculaRequest $request, Matricula $matricula): MatriculaResource
    {
        $dados = $request->validated();

        if (isset($dados['turma_id'])) {
            $turma = Turma::query()->findOrFail($dados['turma_id']);

            if ($turma->ano_lectivo_id !== $matricula->ano_lectivo_id) {
                throw ValidationException::withMessages(['turma_id' => __('A nova turma deve pertencer ao mesmo ano lectivo.')]);
            }
        }

        $matricula->update($dados);

        return new MatriculaResource($matricula->load(['turma', 'anoLectivo', 'aluno.user']));
    }

    public function destroy(Matricula $matricula): Response
    {
        $matricula->delete();

        return response()->noContent();
    }
}
