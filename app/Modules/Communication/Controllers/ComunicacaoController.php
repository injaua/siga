<?php

namespace App\Modules\Communication\Controllers;

use App\Modules\Communication\Models\Comunicacao;
use App\Modules\Communication\Models\DestinatarioComunicacao;
use App\Modules\Communication\Requests\SaveComunicacaoRequest;
use App\Modules\Communication\Services\ComunicacaoService;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Comunicação: envio por email, SMS, WhatsApp ou na plataforma, histórico e estado da entrega,
 * e a caixa de mensagens recebidas na plataforma de cada utilizador.
 */
class ComunicacaoController extends Controller
{
    public function __construct(private readonly ComunicacaoService $comunicacoes) {}

    public function canais(): JsonResponse
    {
        return response()->json(['data' => $this->comunicacoes->canaisDisponiveis()]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection(Comunicacao::query()
            ->with('autor:id,name')
            ->when($request->filled('canal'), fn ($query) => $query->where('canal', $request->string('canal')))
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($sub) => $sub
                ->where('assunto', 'like', '%'.$request->string('q').'%')
                ->orWhere('mensagem', 'like', '%'.$request->string('q').'%')))
            ->latest('id')
            ->paginate($request->integer('per_page', 20)));
    }

    public function show(Comunicacao $comunicacao): RegistoResource
    {
        return new RegistoResource($comunicacao->load(['autor:id,name', 'destinatarios']));
    }

    /**
     * Pré-visualização do número de destinatários antes de enviar.
     */
    public function previsao(SaveComunicacaoRequest $request): JsonResponse
    {
        $destinatarios = $this->comunicacoes->destinatarios($request->validated('canal'), $request->validated('criterios'));

        return response()->json(['data' => ['total' => $destinatarios->count(), 'amostra' => $destinatarios->take(10)->pluck('nome')]]);
    }

    public function store(SaveComunicacaoRequest $request): RegistoResource
    {
        return new RegistoResource($this->comunicacoes->criar($request->validated(), $request->user())->refresh());
    }

    /**
     * Mensagens recebidas pelo utilizador (canal plataforma e outros canais com conta associada).
     */
    public function recebidas(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection(DestinatarioComunicacao::query()
            ->where('user_id', $request->user()->id)
            ->where('estado', 'enviado')
            ->whereHas('comunicacao', fn ($query) => $query->where('canal', 'plataforma'))
            ->with('comunicacao:id,assunto,mensagem,user_id,created_at', 'comunicacao.autor:id,name')
            ->latest('id')
            ->paginate($request->integer('per_page', 20))
        )->additional(['nao_lidas' => DestinatarioComunicacao::query()->where('user_id', $request->user()->id)->where('estado', 'enviado')->whereNull('lido_em')
            ->whereHas('comunicacao', fn ($query) => $query->where('canal', 'plataforma'))->count()]);
    }

    public function marcarLida(Request $request, DestinatarioComunicacao $destinatario): Response
    {
        abort_unless($destinatario->user_id === $request->user()->id, Response::HTTP_NOT_FOUND);

        $destinatario->update(['lido_em' => $destinatario->lido_em ?? now()]);

        return response()->noContent();
    }
}
