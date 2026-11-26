<?php

namespace App\Modules\Movements\Stock\Controllers;

use App\Modules\Movements\Stock\Models\Artigo;
use App\Modules\Movements\Stock\Models\MovimentoStock;
use App\Modules\Movements\Stock\Requests\SaveMovimentoStockRequest;
use App\Modules\Movements\Stock\Services\StockService;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Entradas e saídas de materiais do armazém, e os artigos com stock abaixo do mínimo.
 */
class MovimentoStockController extends Controller
{
    public function __construct(private readonly StockService $stock) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection(MovimentoStock::query()
            ->with(['artigo:id,nome,unidade', 'user:id,name'])
            ->when($request->filled('artigo_id'), fn ($query) => $query->where('artigo_id', $request->integer('artigo_id')))
            ->when($request->filled('tipo'), fn ($query) => $query->where('tipo', $request->string('tipo')))
            ->when($request->filled('inicio'), fn ($query) => $query->whereDate('data', '>=', $request->date('inicio')))
            ->when($request->filled('fim'), fn ($query) => $query->whereDate('data', '<=', $request->date('fim')))
            ->latest('data')
            ->latest('id')
            ->paginate($request->integer('per_page', 20)));
    }

    public function store(SaveMovimentoStockRequest $request): RegistoResource
    {
        return new RegistoResource($this->stock->registar($request->validated(), $request->user()->id)->load('artigo'));
    }

    public function alertas(): JsonResponse
    {
        return response()->json(['data' => Artigo::query()->whereColumn('quantidade', '<=', 'stock_minimo')->orderBy('nome')->get()]);
    }
}
