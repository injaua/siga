<?php

namespace App\Modules\Finance\Controllers;

use App\Modules\Finance\Models\Cobranca;
use App\Modules\Finance\Models\Pagamento;
use App\Modules\Finance\Models\Rubrica;
use App\Modules\Finance\Requests\FinancasRequest;
use App\Modules\Finance\Services\FinancasService;
use App\Modules\Students\Support\AlunoRepresentado;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Propinas e cobranças, pagamentos e recibos; o aluno e o encarregado consultam as suas.
 */
class FinancasController extends Controller
{
    public function __construct(private readonly FinancasService $financas) {}

    public function cobrancas(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection(Cobranca::query()
            ->with(['aluno.user:id,name', 'aluno.matriculaActual.turma:id,nome'])
            ->when($request->filled('estado'), fn ($query) => $request->input('estado') === 'vencida'
                ? $query->whereIn('estado', ['pendente', 'parcial'])->whereDate('vencimento', '<', today())
                : $query->where('estado', $request->string('estado')))
            ->when($request->filled('aluno_id'), fn ($query) => $query->where('aluno_id', $request->integer('aluno_id')))
            ->when($request->filled('referencia'), fn ($query) => $query->where('referencia', $request->string('referencia')))
            ->when($request->filled('turma_id'), fn ($query) => $query->whereHas('aluno.matriculaActual', fn ($m) => $m->where('turma_id', $request->integer('turma_id'))))
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($sub) => $sub
                ->where('descricao', 'like', '%'.$request->string('q').'%')
                ->orWhereHas('aluno.user', fn ($user) => $user->where('name', 'like', '%'.$request->string('q').'%'))
                ->orWhereHas('aluno', fn ($aluno) => $aluno->where('numero_matricula', 'like', '%'.$request->string('q').'%'))))
            ->orderBy('vencimento')
            ->orderBy('id')
            ->paginate($request->integer('per_page', 20)));
    }

    public function resumo(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->financas->resumo($request->input('referencia'))]);
    }

    public function gerar(FinancasRequest $request): JsonResponse
    {
        $total = $this->financas->gerarCobrancas(
            Rubrica::query()->findOrFail($request->integer('rubrica_id')),
            $request->validated('referencia'),
            $request->validated('vencimento'),
            $request->validated('classe'),
            $request->validated('turma_id'),
        );

        return response()->json(['data' => ['emitidas' => $total]]);
    }

    public function store(FinancasRequest $request): RegistoResource
    {
        return new RegistoResource(Cobranca::query()->create($request->validated()));
    }

    public function anular(Cobranca $cobranca): RegistoResource
    {
        return new RegistoResource($this->financas->anular($cobranca));
    }

    public function pagar(FinancasRequest $request, Cobranca $cobranca): RegistoResource
    {
        return new RegistoResource($this->financas->registarPagamento($cobranca, $request->validated(), $request->user()->id)->load('cobranca'));
    }

    public function pagamentos(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection(Pagamento::query()
            ->with(['cobranca.aluno.user:id,name', 'user:id,name'])
            ->when($request->filled('inicio'), fn ($query) => $query->whereDate('data', '>=', $request->date('inicio')))
            ->when($request->filled('fim'), fn ($query) => $query->whereDate('data', '<=', $request->date('fim')))
            ->when($request->filled('q'), fn ($query) => $query->where('recibo', 'like', '%'.$request->string('q').'%'))
            ->latest('id')
            ->paginate($request->integer('per_page', 20)));
    }

    /**
     * Cobranças do próprio aluno ou do educando do encarregado.
     */
    public function minhas(Request $request): AnonymousResourceCollection
    {
        $aluno = AlunoRepresentado::doPedido($request);

        return RegistoResource::collection(Cobranca::query()
            ->where('aluno_id', $aluno?->id ?? 0)
            ->where('estado', '!=', 'anulada')
            ->with('pagamentos:id,cobranca_id,recibo,valor,data,metodo')
            ->orderByDesc('vencimento')
            ->get());
    }
}
