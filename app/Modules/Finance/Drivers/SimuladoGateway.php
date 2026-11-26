<?php

namespace App\Modules\Finance\Drivers;

use App\Modules\Finance\Contracts\GatewayPagamento;
use App\Modules\Finance\Support\ResultadoPagamento;
use Illuminate\Support\Str;

/**
 * Pagamentos simulados (demonstração e testes): confirma de imediato, excepto para números
 * terminados em 0, que simulam a recusa do cliente.
 */
class SimuladoGateway implements GatewayPagamento
{
    public function cobrar(string $telefone, float $valor, string $referencia, string $descricao): ResultadoPagamento
    {
        if (str_ends_with($telefone, '0')) {
            return ResultadoPagamento::falhado(__('Pagamento recusado pelo cliente (simulação).'));
        }

        return new ResultadoPagamento('confirmado', 'SIM'.strtoupper(Str::random(10)), __('Pagamento simulado.'));
    }
}
