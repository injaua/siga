<?php

namespace App\Modules\Tasks\Controllers;

use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Tasks\Models\TarefaInterna;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use App\Shared\Support\NaEscola;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Tarefas da equipa: cada um vê as que lhe foram atribuídas e as que criou; quem gere as tarefas
 * atribui-as a qualquer pessoa da escola e acompanha todas. O responsável actualiza o estado.
 */
class TarefaInternaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        return RegistoResource::collection(TarefaInterna::query()
            ->with(['responsavel:id,name', 'autor:id,name'])
            ->when(! $user->temPermissao('tarefas_internas.gerir') || $request->boolean('minhas'), fn ($query) => $query->where(fn ($sub) => $sub
                ->where('responsavel_id', $user->id)->orWhere('criado_por', $user->id)))
            ->when($request->filled('estado'), fn ($query) => $request->input('estado') === 'abertas'
                ? $query->whereIn('estado', ['pendente', 'em_curso'])
                : $query->where('estado', $request->string('estado')))
            ->when($request->filled('responsavel_id'), fn ($query) => $query->where('responsavel_id', $request->integer('responsavel_id')))
            ->when($request->filled('q'), fn ($query) => $query->where('titulo', 'like', '%'.$request->string('q').'%'))
            ->orderByRaw("case estado when 'em_curso' then 0 when 'pendente' then 1 else 2 end")
            ->orderByRaw('prazo is null, prazo')
            ->paginate($request->integer('per_page', 20)));
    }

    /**
     * Pessoas da escola a quem se podem atribuir tarefas.
     */
    public function equipa(Request $request): JsonResponse
    {
        return response()->json(['data' => User::query()
            ->where('entidade_id', app(ContextoEscola::class)->id())
            ->where('ativo', true)
            ->whereDoesntHave('aluno')
            ->whereDoesntHave('encarregado')
            // Com âmbito pedagógico, os professores do âmbito (e os funcionários).
            ->tap(fn ($query) => app(AmbitoPedagogico::class)->filtrarUtilizadores($query, $request->user()))
            ->orderBy('name')
            ->get(['id', 'name'])]);
    }

    /**
     * Sem permissão para gerir, só se criam tarefas para o próprio.
     */
    public function store(Request $request): RegistoResource
    {
        $dados = $this->validar($request);

        if (! $request->user()->temPermissao('tarefas_internas.gerir')) {
            $dados['responsavel_id'] = $request->user()->id;
        }

        return new RegistoResource(TarefaInterna::query()->create([...$dados, 'criado_por' => $request->user()->id])->load('responsavel:id,name'));
    }

    /**
     * O autor e quem gere alteram tudo; o responsável altera o estado e as notas.
     */
    public function update(Request $request, TarefaInterna $tarefa): RegistoResource
    {
        $user = $request->user();
        $gere = $tarefa->criado_por === $user->id || $user->temPermissao('tarefas_internas.gerir');
        abort_unless($gere || $tarefa->responsavel_id === $user->id, Response::HTTP_FORBIDDEN);

        $dados = $gere ? $this->validar($request) : $request->validate([
            'estado' => ['required', Rule::in(TarefaInterna::ESTADOS)],
            'notas' => ['nullable', 'string', 'max:5000'],
        ]);

        if (isset($dados['estado'])) {
            $dados['concluida_em'] = $dados['estado'] === 'concluida' ? ($tarefa->concluida_em ?? now()) : null;
        }

        $tarefa->update($dados);

        return new RegistoResource($tarefa->load(['responsavel:id,name', 'autor:id,name']));
    }

    public function destroy(Request $request, TarefaInterna $tarefa): Response
    {
        abort_unless($tarefa->criado_por === $request->user()->id || $request->user()->temPermissao('tarefas_internas.gerir'), Response::HTTP_FORBIDDEN);

        $tarefa->delete();

        return response()->noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function validar(Request $request): array
    {
        return $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'descricao' => ['nullable', 'string', 'max:5000'],
            'responsavel_id' => ['required', 'integer', NaEscola::utilizador()],
            'prioridade' => ['required', Rule::in(TarefaInterna::PRIORIDADES)],
            'prazo' => ['nullable', 'date'],
            'estado' => ['sometimes', Rule::in(TarefaInterna::ESTADOS)],
            'notas' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
