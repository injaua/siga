<?php

namespace App\Modules\Inventory\Controllers;

use App\Modules\Inventory\Models\Bem;
use App\Modules\Inventory\Requests\SaveBemRequest;
use App\Modules\Inventory\Requests\SaveOcorrenciaBemRequest;
use App\Modules\Inventory\Services\InventarioService;
use App\Shared\Controllers\RecursoController;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Bem do património da escola (mobiliário, equipamento, viaturas…).
 *
 * @extends RecursoController<Bem>
 */
class BemController extends RecursoController
{
    protected array $pesquisaveis = ['nome', 'codigo', 'numero_serie', 'localizacao'];

    protected array $filtraveis = ['categoria', 'estado', 'localizacao'];

    protected array $relacoes = [];

    protected string $ordenarPor = 'nome';

    protected string $direccao = 'asc';

    protected function modelo(): string
    {
        return Bem::class;
    }

    public function store(SaveBemRequest $request): RegistoResource
    {
        return $this->resposta($this->criar($request->validated()));
    }

    public function update(SaveBemRequest $request, Bem $bem): RegistoResource
    {
        return $this->resposta($this->alterar($bem, $request->validated()));
    }

    public function ocorrencias(Bem $bem): AnonymousResourceCollection
    {
        return RegistoResource::collection($bem->ocorrencias()->with('user:id,name')->get());
    }

    public function registarOcorrencia(SaveOcorrenciaBemRequest $request, Bem $bem, InventarioService $inventario): RegistoResource
    {
        return new RegistoResource($inventario->registarOcorrencia($bem, $request->validated(), $request->user()->id)->load('bem'));
    }

    public function resumo(InventarioService $inventario): JsonResponse
    {
        return response()->json(['data' => $inventario->resumo()]);
    }

    public function destroy(Bem $bem): Response
    {
        return $this->remover($bem);
    }
}
