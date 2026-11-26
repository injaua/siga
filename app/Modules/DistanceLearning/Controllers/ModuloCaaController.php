<?php

namespace App\Modules\DistanceLearning\Controllers;

use App\Modules\DistanceLearning\Models\ModuloCaa;
use App\Modules\DistanceLearning\Requests\SaveModuloCaaRequest;
use App\Shared\Controllers\RecursoController;
use App\Shared\Resources\RegistoResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Módulo de estudo do ensino à distância (disciplina e classe), distribuído aos alunos do CAA.
 *
 * @extends RecursoController<ModuloCaa>
 */
class ModuloCaaController extends RecursoController
{
    protected array $pesquisaveis = ['titulo'];

    protected array $filtraveis = ['disciplina_id', 'classe'];

    protected array $relacoes = ['disciplina:id,nome'];

    protected string $ordenarPor = 'classe';

    protected string $direccao = 'asc';

    protected function modelo(): string
    {
        return ModuloCaa::class;
    }

    /**
     * @return Builder<ModuloCaa>
     */
    protected function consulta(Request $request): Builder
    {
        return parent::consulta($request)->withCount('entregas');
    }

    public function store(SaveModuloCaaRequest $request): RegistoResource
    {
        return $this->resposta($this->criar($request->validated()));
    }

    public function update(SaveModuloCaaRequest $request, ModuloCaa $modulo): RegistoResource
    {
        return $this->resposta($this->alterar($modulo, $request->validated()));
    }

    public function destroy(ModuloCaa $modulo): Response
    {
        return $this->remover($modulo);
    }
}
