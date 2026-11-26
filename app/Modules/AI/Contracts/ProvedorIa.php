<?php

namespace App\Modules\AI\Contracts;

use App\Modules\AI\Support\RespostaIa;

/**
 * Provedor de IA generativa (Anthropic, compatível com OpenAI, Gemini…). Cada driver traduz
 * o pedido para a API do provedor e devolve uma resposta normalizada.
 */
interface ProvedorIa
{
    /**
     * @param  list<array{papel: 'user'|'assistant', conteudo: string}>  $mensagens
     */
    public function gerar(string $sistema, array $mensagens, int $maxTokens): RespostaIa;
}
