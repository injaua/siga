<?php

namespace App\Modules\Movements\Gatehouse\Controllers;

use App\Modules\Movements\Gatehouse\Models\RegistoPortaria;
use App\Modules\Movements\Gatehouse\Requests\SaveRegistoPortariaRequest;
use App\Shared\Controllers\RecursoController;
use App\Shared\Resources\RegistoResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/**
 * Portaria: entrada e saída de pessoas. Com "presentes", apenas quem ainda está na escola.
 *
 * @extends RecursoController<RegistoPortaria>
 */
class PortariaController extends RecursoController
{
    protected array $pesquisaveis = ['nome', 'documento', 'motivo', 'pessoa_visitada'];

    protected array $filtraveis = ['tipo_pessoa'];

    protected array $relacoes = ['aluno.user:id,name', 'user:id,name'];

    protected string $ordenarPor = 'entrada_em';

    protected function modelo(): string
    {
        return RegistoPortaria::class;
    }

    /**
     * @return Builder<RegistoPortaria>
     */
    protected function consulta(Request $request): Builder
    {
        return parent::consulta($request)
            ->when($request->boolean('presentes'), fn (Builder $query) => $query->whereNull('saida_em'))
            ->when($request->filled('data'), fn (Builder $query) => $query->whereDate('entrada_em', $request->date('data')));
    }

    public function store(SaveRegistoPortariaRequest $request): RegistoResource
    {
        return $this->resposta($this->criar([...$request->validated(), 'entrada_em' => now(), 'user_id' => $request->user()->id]));
    }

    public function update(SaveRegistoPortariaRequest $request, RegistoPortaria $registo): RegistoResource
    {
        return $this->resposta($this->alterar($registo, $request->validated()));
    }

    /**
     * Regista a saída da pessoa (uma única vez).
     */
    public function saida(RegistoPortaria $registo): RegistoResource
    {
        if ($registo->saida_em !== null) {
            throw ValidationException::withMessages(['saida_em' => __('A saída já foi registada.')]);
        }

        return $this->resposta($this->alterar($registo, ['saida_em' => now()]));
    }

    public function destroy(RegistoPortaria $registo): Response
    {
        return $this->remover($registo);
    }
}
