<?php

namespace App\Modules\Health\Controllers;

use App\Modules\Health\Models\AtendimentoSaude;
use App\Modules\Health\Requests\SaveAtendimentoSaudeRequest;
use App\Shared\Controllers\RecursoController;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\Response;

/**
 * Atendimento de saúde de um aluno na escola (motivo e acção cifrados).
 *
 * @extends RecursoController<AtendimentoSaude>
 */
class AtendimentoSaudeController extends RecursoController
{
    protected array $pesquisaveis = ['encaminhado_para'];

    protected array $filtraveis = ['aluno_id'];

    protected array $relacoes = ['aluno.user:id,name'];

    protected string $ordenarPor = 'data_hora';

    protected string $direccao = 'desc';

    protected function modelo(): string
    {
        return AtendimentoSaude::class;
    }

    public function store(SaveAtendimentoSaudeRequest $request): RegistoResource
    {
        return $this->resposta($this->criar([...$request->validated(), 'user_id' => $request->user()->id]));
    }

    public function update(SaveAtendimentoSaudeRequest $request, AtendimentoSaude $atendimento): RegistoResource
    {
        return $this->resposta($this->alterar($atendimento, $request->validated()));
    }

    public function destroy(AtendimentoSaude $atendimento): Response
    {
        return $this->remover($atendimento);
    }
}
