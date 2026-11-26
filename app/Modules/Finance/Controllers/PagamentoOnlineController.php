<?php

namespace App\Modules\Finance\Controllers;

use App\Modules\Finance\Models\Cobranca;
use App\Modules\Finance\Models\PagamentoOnline;
use App\Modules\Finance\Services\PagamentoOnlineService;
use App\Modules\Integrations\Services\IntegracaoService;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Students\Support\AlunoRepresentado;
use App\Shared\Controllers\Controller;
use App\Shared\Resources\RegistoResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Pagamentos electrónicos: métodos disponíveis, pagamento de uma cobrança pelo portal, lista dos
 * pedidos para a tesouraria e a notificação (webhook) do provedor.
 */
class PagamentoOnlineController extends Controller
{
    public function __construct(private readonly PagamentoOnlineService $pagamentos) {}

    public function metodos(): JsonResponse
    {
        return response()->json(['data' => $this->pagamentos->metodosDisponiveis()]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        return RegistoResource::collection($this->paginar(PagamentoOnline::query()
            ->with(['cobranca:id,aluno_id,descricao', 'cobranca.aluno.user:id,name', 'pagamento:id,recibo'])
            ->when($request->filled('estado'), fn ($query) => $query->where('estado', $request->string('estado')))
            ->latest('id'), $request));
    }

    /**
     * O aluno ou o encarregado paga uma cobrança do aluno.
     */
    public function pagar(Request $request, Cobranca $cobranca): RegistoResource
    {
        abort_unless($cobranca->aluno_id === AlunoRepresentado::doPedido($request)?->id, 403);

        $dados = $request->validate([
            'metodo' => ['required', Rule::in(PagamentoOnline::METODOS)],
            'telefone' => ['required', 'string', 'max:20'],
            'valor' => ['nullable', 'numeric', 'min:1'],
        ]);

        $pedido = $this->pagamentos->iniciar($cobranca, $dados['metodo'], $dados['telefone'], $request->user(), isset($dados['valor']) ? (float) $dados['valor'] : null);

        return new RegistoResource($pedido->load('pagamento:id,recibo'));
    }

    /**
     * Notificação do provedor (sem sessão), autenticada com o segredo configurado na integração:
     * {referencia, estado: confirmado|falhado, id}.
     */
    public function notificacao(Request $request, string $metodo, Entidade $escola, ContextoEscola $contexto, IntegracaoService $integracoes): JsonResponse
    {
        abort_unless(in_array($metodo, PagamentoOnline::METODOS, true) && $escola->isEscola(), 404);

        return $contexto->executarEm($escola, function () use ($request, $metodo, $escola, $integracoes) {
            $segredo = (string) $integracoes->efectiva($escola, $metodo)?->credencial('segredo_webhook');

            abort_if($segredo === '' || ! hash_equals($segredo, (string) $request->header('X-Siga-Token')), 401);

            $dados = $request->validate([
                'referencia' => ['required', 'string', 'max:30'],
                'estado' => ['required', Rule::in(['confirmado', 'falhado'])],
                'id' => ['nullable', 'string', 'max:80'],
            ]);

            $pedido = PagamentoOnline::query()->where('referencia', $dados['referencia'])->where('metodo', $metodo)->firstOrFail();

            if ($dados['estado'] === 'confirmado') {
                $this->pagamentos->confirmar($pedido, $dados['id'] ?? null);
            } elseif ($pedido->estado === 'pendente') {
                $pedido->update(['estado' => 'falhado']);
            }

            return response()->json(['data' => ['estado' => $pedido->refresh()->estado]]);
        });
    }
}
