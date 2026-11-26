<?php

namespace App\Modules\Boarding\Controllers;

use App\Modules\Boarding\Models\Quarto;
use App\Modules\Boarding\Requests\SaveQuartoRequest;
use App\Shared\Controllers\RecursoController;
use App\Shared\Resources\RegistoResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Quarto (ou dormitório) do internato, com a capacidade e o sexo dos alunos que o ocupam.
 *
 * @extends RecursoController<Quarto>
 */
class QuartoController extends RecursoController
{
    protected array $pesquisaveis = ['nome', 'bloco'];

    protected array $filtraveis = ['activo'];

    protected array $relacoes = [];

    protected string $ordenarPor = 'nome';

    protected string $direccao = 'asc';

    protected function modelo(): string
    {
        return Quarto::class;
    }

    /**
     * @return Builder<Quarto>
     */
    protected function consulta(Request $request): Builder
    {
        return parent::consulta($request)->withCount(['alojamentos' => fn ($query) => $query->where('estado', 'activo')]);
    }

    public function store(SaveQuartoRequest $request): RegistoResource
    {
        return $this->resposta($this->criar($request->validated()));
    }

    public function update(SaveQuartoRequest $request, Quarto $quarto): RegistoResource
    {
        return $this->resposta($this->alterar($quarto, $request->validated()));
    }

    public function destroy(Quarto $quarto): Response
    {
        return $this->remover($quarto);
    }
}
