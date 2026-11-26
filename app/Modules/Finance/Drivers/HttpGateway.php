<?php

namespace App\Modules\Finance\Drivers;

use App\Modules\Finance\Contracts\GatewayPagamento;
use App\Modules\Finance\Support\ResultadoPagamento;
use App\Modules\Integrations\Models\Integracao;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Agregador de pagamentos genérico (ex.: e-Mola através de um agregador contratado pela escola).
 * Envia {telefone, valor, referencia, descricao} para o endereço configurado e aceita a resposta
 * {estado: confirmado|pendente|falhado, id, mensagem}. A confirmação de um pagamento pendente
 * chega depois pela notificação (webhook).
 */
class HttpGateway implements GatewayPagamento
{
    public function __construct(private readonly Integracao $integracao) {}

    public function cobrar(string $telefone, float $valor, string $referencia, string $descricao): ResultadoPagamento
    {
        $url = $this->integracao->opcao('url');

        if (blank($url)) {
            return ResultadoPagamento::falhado(__('O endereço do agregador de pagamentos não está configurado.'));
        }

        try {
            $resposta = Http::timeout(60)->acceptJson()
                ->withToken((string) $this->integracao->credencial('token'))
                ->post($url, ['telefone' => $telefone, 'valor' => round($valor, 2), 'referencia' => $referencia, 'descricao' => $descricao]);
        } catch (ConnectionException) {
            return ResultadoPagamento::falhado(__('Não foi possível contactar o agregador de pagamentos.'));
        }

        $dados = $resposta->json() ?? [];
        $estado = in_array($dados['estado'] ?? null, ['confirmado', 'pendente'], true) && $resposta->successful() ? $dados['estado'] : 'falhado';

        return new ResultadoPagamento($estado, isset($dados['id']) ? (string) $dados['id'] : null, $dados['mensagem'] ?? null, $dados);
    }
}
