<?php

namespace App\Modules\Admissions\Controllers;

use App\Modules\Academic\Models\Turma;
use App\Modules\Admissions\Models\Transferencia;
use App\Modules\Admissions\Services\TransferenciaService;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Students\Models\Aluno;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use App\Shared\Support\NaEscola;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Transferências entre escolas da rede: enviadas (escola de origem) e recebidas (escola de destino).
 */
class TransferenciaController extends Controller
{
    public function __construct(
        private readonly TransferenciaService $transferencias,
        private readonly ContextoEscola $contexto,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $recebidas = $request->input('sentido') === 'recebidas';

        $query = Transferencia::query()
            ->where($recebidas ? 'escola_destino_id' : 'escola_origem_id', $this->contexto->id())
            ->with(['escolaOrigem:id,nome', 'escolaDestino:id,nome', 'aluno' => fn ($q) => $q->withoutGlobalScopes()->with('user:id,name'), 'documento' => fn ($q) => $q->withoutGlobalScopes()->select('id', 'numero', 'estado')])
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->string('estado')))
            ->latest('id');

        return RegistoResource::collection($this->paginar($query, $request));
    }

    public function escolas(): JsonResponse
    {
        return response()->json(['data' => $this->transferencias->escolasDaRede()]);
    }

    public function store(Request $request): RegistoResource
    {
        $dados = $request->validate([
            'aluno_id' => ['required', 'integer', NaEscola::existe('alunos')],
            'escola_destino_id' => ['required', 'integer', Rule::exists('entidades', 'id')],
            'motivo' => ['nullable', 'string', 'max:255'],
        ]);

        return new RegistoResource($this->transferencias->pedir(
            Aluno::query()->findOrFail($dados['aluno_id']),
            Entidade::query()->findOrFail($dados['escola_destino_id']),
            $dados['motivo'] ?? null,
            $request->user(),
        ));
    }

    public function aceitar(Request $request, Transferencia $transferencia): RegistoResource
    {
        $this->exigirEscola($transferencia, 'escola_destino_id');
        $dados = $request->validate(['turma_id' => ['required', 'integer', NaEscola::existe('turmas')]]);

        return new RegistoResource($this->transferencias->aceitar($transferencia, Turma::query()->findOrFail($dados['turma_id']), $request->user()));
    }

    public function recusar(Request $request, Transferencia $transferencia): RegistoResource
    {
        $this->exigirEscola($transferencia, 'escola_destino_id');
        $dados = $request->validate(['resposta' => ['required', 'string', 'max:255']]);

        return new RegistoResource($this->transferencias->recusar($transferencia, $dados['resposta'], $request->user()));
    }

    public function cancelar(Transferencia $transferencia): RegistoResource
    {
        $this->exigirEscola($transferencia, 'escola_origem_id');

        return new RegistoResource($this->transferencias->cancelar($transferencia));
    }

    public function guia(Transferencia $transferencia): Response
    {
        abort_unless(in_array($this->contexto->id(), [$transferencia->escola_origem_id, $transferencia->escola_destino_id], true), 404);

        return response($this->transferencias->guia($transferencia))->header('Content-Type', 'text/html; charset=UTF-8');
    }

    private function exigirEscola(Transferencia $transferencia, string $coluna): void
    {
        abort_unless($transferencia->{$coluna} === $this->contexto->id(), 404);
    }
}
