<?php

namespace App\Modules\Movements\Cash\Controllers;

use App\Modules\Movements\Cash\Models\MovimentoCaixa;
use App\Modules\Movements\Cash\Requests\SaveMovimentoCaixaRequest;
use App\Modules\Movements\Cash\Services\TesourariaService;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Entradas e saídas de dinheiro (tesouraria): movimentos, saldos da caixa e do banco.
 */
class CaixaController extends Controller
{
    public function __construct(private readonly TesourariaService $tesouraria) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection(MovimentoCaixa::query()
            ->with('user:id,name')
            ->when($request->filled('tipo'), fn ($query) => $query->where('tipo', $request->string('tipo')))
            ->when($request->filled('conta'), fn ($query) => $query->where('conta', $request->string('conta')))
            ->when($request->filled('categoria'), fn ($query) => $query->where('categoria', $request->string('categoria')))
            ->when($request->filled('inicio'), fn ($query) => $query->whereDate('data', '>=', $request->date('inicio')))
            ->when($request->filled('fim'), fn ($query) => $query->whereDate('data', '<=', $request->date('fim')))
            ->when($request->filled('q'), fn ($query) => $query->where('descricao', 'like', '%'.$request->string('q').'%'))
            ->latest('data')
            ->latest('id')
            ->paginate($request->integer('per_page', 20)));
    }

    public function saldos(): JsonResponse
    {
        return response()->json(['data' => [
            'caixa' => $this->tesouraria->saldo('caixa'),
            'banco' => $this->tesouraria->saldo('banco'),
            'categorias' => MovimentoCaixa::CATEGORIAS,
            'metodos' => MovimentoCaixa::METODOS,
        ]]);
    }

    public function store(SaveMovimentoCaixaRequest $request): RegistoResource
    {
        return new RegistoResource($this->tesouraria->registar($request->validated(), userId: $request->user()->id));
    }
}
