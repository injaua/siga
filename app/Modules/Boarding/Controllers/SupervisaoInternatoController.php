<?php

namespace App\Modules\Boarding\Controllers;

use App\Modules\Boarding\Models\SupervisaoInternato;
use App\Modules\Boarding\Requests\SaveSupervisaoInternatoRequest;
use App\Shared\Controllers\RecursoController;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\Response;

/**
 * Supervisão diária de uma área do internato (dormitórios, balneários, refeitório), com o estado encontrado.
 *
 * @extends RecursoController<SupervisaoInternato>
 */
class SupervisaoInternatoController extends RecursoController
{
    protected array $pesquisaveis = ['area', 'observacoes'];

    protected array $filtraveis = ['estado'];

    protected array $relacoes = ['user:id,name'];

    protected string $ordenarPor = 'data';

    protected string $direccao = 'desc';

    protected function modelo(): string
    {
        return SupervisaoInternato::class;
    }

    public function store(SaveSupervisaoInternatoRequest $request): RegistoResource
    {
        return $this->resposta($this->criar([...$request->validated(), 'user_id' => $request->user()->id]));
    }

    public function update(SaveSupervisaoInternatoRequest $request, SupervisaoInternato $supervisao): RegistoResource
    {
        return $this->resposta($this->alterar($supervisao, $request->validated()));
    }

    public function destroy(SupervisaoInternato $supervisao): Response
    {
        return $this->remover($supervisao);
    }
}
