<?php

namespace App\Modules\Health\Controllers;

use App\Modules\Health\Models\VacinaAluno;
use App\Modules\Health\Requests\SaveVacinaAlunoRequest;
use App\Shared\Controllers\RecursoController;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\Response;

/**
 * Vacina administrada a um aluno.
 *
 * @extends RecursoController<VacinaAluno>
 */
class VacinaAlunoController extends RecursoController
{
    protected array $pesquisaveis = ['vacina'];

    protected array $filtraveis = ['aluno_id'];

    protected array $relacoes = ['aluno.user:id,name'];

    protected string $ordenarPor = 'data';

    protected string $direccao = 'desc';

    protected function modelo(): string
    {
        return VacinaAluno::class;
    }

    public function store(SaveVacinaAlunoRequest $request): RegistoResource
    {
        return $this->resposta($this->criar($request->validated()));
    }

    public function update(SaveVacinaAlunoRequest $request, VacinaAluno $vacina): RegistoResource
    {
        return $this->resposta($this->alterar($vacina, $request->validated()));
    }

    public function destroy(VacinaAluno $vacina): Response
    {
        return $this->remover($vacina);
    }
}
