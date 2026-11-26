<?php

namespace App\Modules\Finance\Contracts;

use App\Modules\Finance\Support\ResultadoPagamento;

/**
 * Provedor de pagamentos electrónicos (carteira móvel ou agregador).
 */
interface GatewayPagamento
{
    /**
     * Pede o pagamento ao telefone indicado (o cliente confirma no telemóvel).
     */
    public function cobrar(string $telefone, float $valor, string $referencia, string $descricao): ResultadoPagamento;
}
