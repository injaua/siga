<?php

namespace App\Modules\Academic\Controllers;

use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Requests\SaveDisciplinaRequest;
use App\Modules\Academic\Resources\DisciplinaResource;
use App\Shared\Controllers\Controller;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class DisciplinaController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return DisciplinaResource::collection(
            Disciplina::query()->withCount('turmaDisciplinas')->orderBy('nome')->get()
        );
    }

    public function store(SaveDisciplinaRequest $request): DisciplinaResource
    {
        return new DisciplinaResource(Disciplina::query()->create($request->validated()));
    }

    public function update(SaveDisciplinaRequest $request, Disciplina $disciplina): DisciplinaResource
    {
        $disciplina->update($request->validated());

        return new DisciplinaResource($disciplina);
    }

    public function destroy(Disciplina $disciplina): Response
    {
        if ($disciplina->turmaDisciplinas()->exists()) {
            throw ValidationException::withMessages(['disciplina' => __('A disciplina está associada a turmas e não pode ser eliminada.')]);
        }

        $disciplina->delete();

        return response()->noContent();
    }
}
