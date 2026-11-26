<?php

namespace App\Modules\Movements\Stock\Controllers;

use App\Modules\Movements\Stock\Models\Artigo;
use App\Modules\Movements\Stock\Requests\SaveArtigoRequest;
use App\Shared\Controllers\RecursoController;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/**
 * Artigo de consumo do armazém (material de escritório, limpeza, cantina, laboratório…), com o stock actual.
 *
 * @extends RecursoController<Artigo>
 */
class ArtigoController extends RecursoController
{
    protected array $pesquisaveis = ['nome', 'codigo'];

    protected array $filtraveis = ['categoria'];

    protected array $relacoes = [];

    protected string $ordenarPor = 'nome';

    protected string $direccao = 'asc';

    protected function modelo(): string
    {
        return Artigo::class;
    }

    public function store(SaveArtigoRequest $request): RegistoResource
    {
        return $this->resposta($this->criar($request->validated()));
    }

    public function update(SaveArtigoRequest $request, Artigo $artigo): RegistoResource
    {
        return $this->resposta($this->alterar($artigo, $request->validated()));
    }

    public function destroy(Artigo $artigo): Response
    {
        if ($artigo->movimentos()->exists()) {
            throw ValidationException::withMessages(['artigo' => __('O registo tem movimentos associados e não pode ser eliminado.')]);
        }

        return $this->remover($artigo);
    }
}
