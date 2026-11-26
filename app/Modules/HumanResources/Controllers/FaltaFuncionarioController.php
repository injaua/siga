<?php

namespace App\Modules\HumanResources\Controllers;

use App\Modules\HumanResources\Models\FaltaFuncionario;
use App\Modules\HumanResources\Requests\SaveFaltaFuncionarioRequest;
use App\Shared\Controllers\RecursoController;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\Response;

/**
 * Falta de um funcionário; as injustificadas descontam no salário do mês.
 *
 * @extends RecursoController<FaltaFuncionario>
 */
class FaltaFuncionarioController extends RecursoController
{
    protected array $pesquisaveis = ['motivo'];

    protected array $filtraveis = ['funcionario_id', 'tipo'];

    protected array $relacoes = ['funcionario:id,nome,cargo'];

    protected string $ordenarPor = 'data';

    protected string $direccao = 'desc';

    protected function modelo(): string
    {
        return FaltaFuncionario::class;
    }

    public function store(SaveFaltaFuncionarioRequest $request): RegistoResource
    {
        return $this->resposta($this->criar($request->validated()));
    }

    public function update(SaveFaltaFuncionarioRequest $request, FaltaFuncionario $falta): RegistoResource
    {
        return $this->resposta($this->alterar($falta, $request->validated()));
    }

    public function destroy(FaltaFuncionario $falta): Response
    {
        return $this->remover($falta);
    }
}
