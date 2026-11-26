<?php

namespace App\Modules\Transport\Controllers;

use App\Modules\Transport\Models\Viatura;
use App\Modules\Transport\Requests\SaveViaturaRequest;
use App\Shared\Controllers\RecursoController;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\Response;

/**
 * Viatura do transporte escolar, com a lotação e a validade do seguro e da inspecção.
 *
 * @extends RecursoController<Viatura>
 */
class ViaturaController extends RecursoController
{
    protected array $pesquisaveis = ['matricula', 'marca', 'modelo'];

    protected array $filtraveis = ['estado'];

    protected array $relacoes = [];

    protected string $ordenarPor = 'matricula';

    protected string $direccao = 'asc';

    protected function modelo(): string
    {
        return Viatura::class;
    }

    public function store(SaveViaturaRequest $request): RegistoResource
    {
        return $this->resposta($this->criar($request->validated()));
    }

    public function update(SaveViaturaRequest $request, Viatura $viatura): RegistoResource
    {
        return $this->resposta($this->alterar($viatura, $request->validated()));
    }

    public function destroy(Viatura $viatura): Response
    {
        return $this->remover($viatura);
    }
}
