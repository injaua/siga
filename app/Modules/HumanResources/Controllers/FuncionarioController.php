<?php

namespace App\Modules\HumanResources\Controllers;

use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\HumanResources\Requests\SaveFuncionarioRequest;
use App\Modules\HumanResources\Services\FuncionarioService;
use App\Shared\Controllers\RecursoController;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;

/**
 * Funcionário da escola (docente ou não docente), com os dados contratuais e salariais e,
 * opcionalmente, a conta de acesso com o perfil escolhido.
 *
 * @extends RecursoController<Funcionario>
 */
class FuncionarioController extends RecursoController
{
    protected array $pesquisaveis = ['nome', 'bi', 'nuit', 'cargo'];

    protected array $filtraveis = ['departamento', 'estado', 'tipo_vinculo'];

    protected array $relacoes = ['user:id,name,email', 'user.perfis:id,nome'];

    public function __construct(private readonly FuncionarioService $funcionarios) {}

    protected string $ordenarPor = 'nome';

    protected string $direccao = 'asc';

    protected function modelo(): string
    {
        return Funcionario::class;
    }

    /**
     * Perfis que quem regista o funcionário lhe pode atribuir.
     */
    public function perfis(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->funcionarios->perfisAtribuiveis($request->user())
            ->map(fn ($perfil) => ['value' => $perfil->id, 'label' => $perfil->nome, 'grupo' => $perfil->grupo, 'descricao' => $perfil->descricao])
            ->values()]);
    }

    public function store(SaveFuncionarioRequest $request): RegistoResource
    {
        $dados = $request->validated();
        $funcionario = $this->funcionarios->criar($dados);
        $this->auditar($funcionario, 'criado', Arr::except($dados, ['password']));

        return $this->resposta($funcionario);
    }

    public function update(SaveFuncionarioRequest $request, Funcionario $funcionario): RegistoResource
    {
        $dados = $request->validated();
        $this->funcionarios->actualizar($funcionario, $dados);
        $this->auditar($funcionario, 'actualizado', Arr::except($dados, ['password']));

        return $this->resposta($funcionario->refresh());
    }

    public function destroy(Funcionario $funcionario): Response
    {
        return $this->remover($funcionario);
    }
}
