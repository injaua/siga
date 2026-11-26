<?php

namespace App\Modules\HumanResources\Controllers;

use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\HumanResources\Requests\SaveFuncionarioRequest;
use App\Shared\Controllers\RecursoController;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\Response;

/**
 * Funcionário da escola (docente ou não docente), com os dados contratuais e salariais.
 *
 * @extends RecursoController<Funcionario>
 */
class FuncionarioController extends RecursoController
{
    protected array $pesquisaveis = ['nome', 'bi', 'nuit', 'cargo'];

    protected array $filtraveis = ['departamento', 'estado', 'tipo_vinculo'];

    protected array $relacoes = ['user:id,name,email'];

    protected string $ordenarPor = 'nome';

    protected string $direccao = 'asc';

    protected function modelo(): string
    {
        return Funcionario::class;
    }

    public function store(SaveFuncionarioRequest $request): RegistoResource
    {
        return $this->resposta($this->criar($request->validated()));
    }

    public function update(SaveFuncionarioRequest $request, Funcionario $funcionario): RegistoResource
    {
        return $this->resposta($this->alterar($funcionario, $request->validated()));
    }

    public function destroy(Funcionario $funcionario): Response
    {
        return $this->remover($funcionario);
    }
}
