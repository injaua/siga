<?php

namespace App\Modules\Accounting\Controllers;

use App\Modules\Accounting\Models\ContaContabilistica;
use App\Modules\Accounting\Models\Lancamento;
use App\Modules\Accounting\Requests\SaveContaContabilisticaRequest;
use App\Modules\Accounting\Requests\SaveLancamentoRequest;
use App\Modules\Accounting\Services\ContabilidadeService;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/**
 * Contabilidade: plano de contas, lançamentos, balancete e demonstração de resultados.
 */
class ContabilidadeController extends Controller
{
    public function __construct(private readonly ContabilidadeService $contabilidade) {}

    public function contas(): AnonymousResourceCollection
    {
        $this->contabilidade->garantirPlano();

        return RegistoResource::collection(ContaContabilistica::query()->orderBy('codigo')->get());
    }

    public function criarConta(SaveContaContabilisticaRequest $request): RegistoResource
    {
        $this->contabilidade->garantirPlano();

        return new RegistoResource(ContaContabilistica::query()->create($request->validated()));
    }

    public function actualizarConta(SaveContaContabilisticaRequest $request, ContaContabilistica $conta): RegistoResource
    {
        $conta->update($conta->sistema ? $request->safe()->only(['nome']) : $request->validated());

        return new RegistoResource($conta);
    }

    public function eliminarConta(ContaContabilistica $conta): Response
    {
        if ($conta->sistema || $conta->linhas()->exists()) {
            throw ValidationException::withMessages(['conta' => __('As contas do plano base e as contas com lançamentos não podem ser eliminadas.')]);
        }

        $conta->delete();

        return response()->noContent();
    }

    public function lancamentos(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection(Lancamento::query()
            ->with(['linhas.conta:id,codigo,nome', 'user:id,name'])
            ->when($request->filled('inicio'), fn ($query) => $query->whereDate('data', '>=', $request->date('inicio')))
            ->when($request->filled('fim'), fn ($query) => $query->whereDate('data', '<=', $request->date('fim')))
            ->when($request->filled('conta_id'), fn ($query) => $query->whereHas('linhas', fn ($linhas) => $linhas->where('conta_id', $request->integer('conta_id'))))
            ->when($request->filled('q'), fn ($query) => $query->where('descricao', 'like', '%'.$request->string('q').'%'))
            ->latest('numero')
            ->paginate($request->integer('per_page', 20)));
    }

    public function lancar(SaveLancamentoRequest $request): RegistoResource
    {
        $lancamento = $this->contabilidade->lancar(
            $request->validated('data'),
            $request->validated('descricao'),
            $request->validated('linhas'),
            userId: $request->user()->id,
        );

        return new RegistoResource($lancamento->load('linhas.conta:id,codigo,nome'));
    }

    public function balancete(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->contabilidade->balancete($request->input('inicio'), $request->input('fim'))]);
    }

    public function resultados(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->contabilidade->resultados($request->input('inicio'), $request->input('fim'))]);
    }
}
