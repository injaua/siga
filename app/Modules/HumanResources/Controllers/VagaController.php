<?php

namespace App\Modules\HumanResources\Controllers;

use App\Modules\HumanResources\Models\Vaga;
use App\Modules\HumanResources\Requests\SaveVagaRequest;
use App\Shared\Controllers\RecursoController;
use App\Shared\Resources\RegistoResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Vaga de recrutamento (processo de contratação).
 *
 * @extends RecursoController<Vaga>
 */
class VagaController extends RecursoController
{
    protected array $pesquisaveis = ['titulo', 'cargo'];

    protected array $filtraveis = ['estado'];

    protected array $relacoes = [];

    protected string $ordenarPor = 'id';

    protected string $direccao = 'desc';

    protected function modelo(): string
    {
        return Vaga::class;
    }

    /**
     * @return Builder<Vaga>
     */
    protected function consulta(Request $request): Builder
    {
        return parent::consulta($request)->withCount('candidaturas');
    }

    public function store(SaveVagaRequest $request): RegistoResource
    {
        return $this->resposta($this->criar($request->validated()));
    }

    public function update(SaveVagaRequest $request, Vaga $vaga): RegistoResource
    {
        return $this->resposta($this->alterar($vaga, $request->validated()));
    }

    public function destroy(Vaga $vaga): Response
    {
        return $this->remover($vaga);
    }
}
