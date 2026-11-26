<?php

namespace App\Modules\DistanceLearning\Controllers;

use App\Modules\DistanceLearning\Models\TutoriaCaa;
use App\Modules\DistanceLearning\Requests\SaveTutoriaCaaRequest;
use App\Shared\Controllers\RecursoController;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\Response;

/**
 * Sessão de tutoria ou encontro de orientação do CAA, divulgada aos alunos da classe.
 *
 * @extends RecursoController<TutoriaCaa>
 */
class TutoriaCaaController extends RecursoController
{
    protected array $pesquisaveis = ['tema', 'tutor'];

    protected array $filtraveis = ['classe', 'tipo'];

    protected array $relacoes = ['disciplina:id,nome'];

    protected string $ordenarPor = 'data';

    protected string $direccao = 'asc';

    protected function modelo(): string
    {
        return TutoriaCaa::class;
    }

    public function store(SaveTutoriaCaaRequest $request): RegistoResource
    {
        return $this->resposta($this->criar($request->validated()));
    }

    public function update(SaveTutoriaCaaRequest $request, TutoriaCaa $tutoria): RegistoResource
    {
        return $this->resposta($this->alterar($tutoria, $request->validated()));
    }

    public function destroy(TutoriaCaa $tutoria): Response
    {
        return $this->remover($tutoria);
    }
}
