<?php

namespace App\Modules\Cafeteria\Controllers;

use App\Modules\Cafeteria\Models\Ementa;
use App\Modules\Cafeteria\Requests\SaveEmentaRequest;
use App\Shared\Controllers\RecursoController;
use App\Shared\Resources\RegistoResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Refeição da ementa do refeitório num dia (pequeno-almoço, almoço, lanche ou jantar).
 *
 * @extends RecursoController<Ementa>
 */
class EmentaController extends RecursoController
{
    protected array $pesquisaveis = ['prato'];

    protected array $filtraveis = ['refeicao', 'data'];

    protected array $relacoes = [];

    protected string $ordenarPor = 'data';

    protected string $direccao = 'desc';

    protected function modelo(): string
    {
        return Ementa::class;
    }

    /**
     * @return Builder<Ementa>
     */
    protected function consulta(Request $request): Builder
    {
        return parent::consulta($request)->withCount('servidas');
    }

    public function store(SaveEmentaRequest $request): RegistoResource
    {
        return $this->resposta($this->criar($request->validated()));
    }

    public function update(SaveEmentaRequest $request, Ementa $ementa): RegistoResource
    {
        return $this->resposta($this->alterar($ementa, $request->validated()));
    }

    public function destroy(Ementa $ementa): Response
    {
        return $this->remover($ementa);
    }
}
