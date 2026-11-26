<?php

namespace App\Modules\Academic\Controllers;

use App\Modules\Academic\Models\Aula;
use App\Modules\Academic\Models\ConteudoAula;
use App\Modules\Academic\Requests\SaveConteudoAulaRequest;
use App\Modules\Academic\Resources\ConteudoAulaResource;
use App\Shared\Controllers\Controller;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ConteudoAulaController extends Controller
{
    public function store(SaveConteudoAulaRequest $request, Aula $aula): ConteudoAulaResource
    {
        Gate::authorize('leccionar', $aula->turmaDisciplina);

        return new ConteudoAulaResource($aula->conteudos()->create($request->validated()));
    }

    public function update(SaveConteudoAulaRequest $request, ConteudoAula $conteudo): ConteudoAulaResource
    {
        Gate::authorize('leccionar', $conteudo->aula->turmaDisciplina);

        $conteudo->update($request->validated());

        return new ConteudoAulaResource($conteudo);
    }

    public function destroy(ConteudoAula $conteudo): Response
    {
        Gate::authorize('leccionar', $conteudo->aula->turmaDisciplina);

        $conteudo->delete();

        return response()->noContent();
    }
}
