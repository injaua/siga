<?php

namespace App\Modules\Transport\Controllers;

use App\Modules\Transport\Models\Rota;
use App\Modules\Transport\Requests\SaveRotaRequest;
use App\Shared\Controllers\RecursoController;
use App\Shared\Resources\RegistoResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Rota do transporte escolar: viatura, motorista, turno, horário, paragens e valor mensal.
 *
 * @extends RecursoController<Rota>
 */
class RotaController extends RecursoController
{
    protected array $pesquisaveis = ['nome', 'paragens'];

    protected array $filtraveis = ['viatura_id', 'activo'];

    protected array $relacoes = ['viatura:id,matricula,lotacao', 'motorista:id,nome,contacto'];

    protected string $ordenarPor = 'nome';

    protected string $direccao = 'asc';

    protected function modelo(): string
    {
        return Rota::class;
    }

    /**
     * @return Builder<Rota>
     */
    protected function consulta(Request $request): Builder
    {
        return parent::consulta($request)->withCount('inscricoes');
    }

    public function store(SaveRotaRequest $request): RegistoResource
    {
        return $this->resposta($this->criar($request->validated()));
    }

    public function update(SaveRotaRequest $request, Rota $rota): RegistoResource
    {
        return $this->resposta($this->alterar($rota, $request->validated()));
    }

    public function destroy(Rota $rota): Response
    {
        return $this->remover($rota);
    }
}
