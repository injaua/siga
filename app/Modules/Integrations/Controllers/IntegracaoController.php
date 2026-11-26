<?php

namespace App\Modules\Integrations\Controllers;

use App\Modules\AI\Services\FabricaProvedorIa;
use App\Modules\AI\Support\FalhaIa;
use App\Modules\Integrations\Models\Integracao;
use App\Modules\Integrations\Requests\SaveIntegracaoRequest;
use App\Modules\Integrations\Services\IntegracaoService;
use App\Modules\Organizations\Models\Entidade;
use App\Shared\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Integrações (IA, SMS, WhatsApp) da escola ou rede: as credenciais nunca são devolvidas,
 * apenas se estão definidas.
 */
class IntegracaoController extends Controller
{
    public function __construct(private readonly IntegracaoService $integracoes) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $entidade = $request->filled('entidade_id') ? Entidade::query()->findOrFail($request->integer('entidade_id')) : $user->entidade;
        abort_unless($entidade !== null && $user->abrange($entidade->id), Response::HTTP_NOT_FOUND);

        $tipos = collect(Integracao::TIPOS)
            ->filter(fn (array $tipo) => $user->temPermissao($tipo['permissao']))
            ->map(fn (array $tipo, string $chave) => $this->dados($entidade, $chave, $tipo['drivers']))
            ->values();

        return response()->json(['data' => [
            'entidade' => ['id' => $entidade->id, 'nome' => $entidade->nome, 'nivel' => $entidade->nivel->value, 'rede_id' => $entidade->rede_id],
            'integracoes' => $tipos,
        ]]);
    }

    public function update(SaveIntegracaoRequest $request, string $tipo): JsonResponse
    {
        $entidade = $request->entidade();
        $this->integracoes->guardar($entidade, $tipo, $request->validated());

        return response()->json(['data' => $this->dados($entidade, $tipo, Integracao::TIPOS[$tipo]['drivers'])]);
    }

    /**
     * Envia um pedido curto ao provedor de IA configurado para verificar a ligação.
     */
    public function testar(SaveIntegracaoRequest $request, string $tipo, FabricaProvedorIa $fabrica): JsonResponse
    {
        abort_unless($tipo === Integracao::IA, Response::HTTP_NOT_FOUND);

        $integracao = $this->integracoes->propria($request->entidade(), $tipo);

        try {
            $resposta = $fabrica->para($integracao)->gerar('Responde apenas com a palavra OK.', [['papel' => 'user', 'conteudo' => 'Teste de ligação.']], 256);
        } catch (FalhaIa $erro) {
            return response()->json(['data' => ['ok' => false, 'mensagem' => $erro->getMessage()]]);
        }

        return response()->json(['data' => ['ok' => true, 'mensagem' => $resposta->texto, 'modelo' => $resposta->modelo]]);
    }

    /**
     * @param  list<string>  $drivers
     * @return array<string, mixed>
     */
    private function dados(Entidade $entidade, string $tipo, array $drivers): array
    {
        $propria = $this->integracoes->propria($entidade, $tipo);
        $daRede = $entidade->rede_id ? Integracao::query()->where('entidade_id', $entidade->rede_id)->where('tipo', $tipo)->first() : null;

        return [
            'tipo' => $tipo,
            'drivers' => $drivers,
            'activo' => $propria->activo,
            'driver' => $propria->driver,
            'opcoes' => $propria->opcoes ?? [],
            'credenciais_definidas' => array_keys(array_filter($propria->credenciais ?? [])),
            'rede_disponibiliza' => (bool) ($daRede?->activo && filled($daRede->driver)),
            'em_uso' => $entidade->isEscola() ? $this->integracoes->efectiva($entidade, $tipo) !== null : $propria->activo,
        ];
    }
}
