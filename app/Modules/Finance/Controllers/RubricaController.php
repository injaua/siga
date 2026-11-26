<?php

namespace App\Modules\Finance\Controllers;

use App\Modules\Finance\Models\Rubrica;
use App\Modules\Finance\Requests\SaveRubricaRequest;
use App\Shared\Controllers\RecursoController;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/**
 * Rubrica de cobrança da escola (propina mensal, taxa de matrícula, exame, uniforme, multa…).
 *
 * @extends RecursoController<Rubrica>
 */
class RubricaController extends RecursoController
{
    protected array $pesquisaveis = ['nome'];

    protected array $filtraveis = ['tipo', 'classe', 'activo'];

    protected array $relacoes = [];

    protected string $ordenarPor = 'nome';

    protected string $direccao = 'asc';

    protected function modelo(): string
    {
        return Rubrica::class;
    }

    public function store(SaveRubricaRequest $request): RegistoResource
    {
        return $this->resposta($this->criar($request->validated()));
    }

    public function update(SaveRubricaRequest $request, Rubrica $rubrica): RegistoResource
    {
        return $this->resposta($this->alterar($rubrica, $request->validated()));
    }

    public function destroy(Rubrica $rubrica): Response
    {
        if ($rubrica->cobrancas()->exists()) {
            throw ValidationException::withMessages(['rubrica' => __('O registo tem movimentos associados e não pode ser eliminado.')]);
        }

        return $this->remover($rubrica);
    }
}
