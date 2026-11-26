<?php

namespace App\Modules\AI\Drivers;

use App\Modules\AI\Contracts\ProvedorIa;
use App\Modules\AI\Support\FalhaIa;
use App\Modules\AI\Support\RespostaIa;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Qualquer provedor com a API "chat completions" (OpenAI, Azure OpenAI, Groq, Mistral,
 * DeepSeek, OpenRouter, Together, Ollama, LM Studio…): basta indicar o URL base e o modelo.
 */
class OpenAiCompativelProvedor implements ProvedorIa
{
    public function __construct(
        private readonly ?string $chave,
        private readonly string $modelo,
        private readonly string $url = 'https://api.openai.com/v1',
    ) {}

    public function gerar(string $sistema, array $mensagens, int $maxTokens): RespostaIa
    {
        $corpo = [
            'model' => $this->modelo,
            'max_tokens' => $maxTokens,
            'messages' => [
                ['role' => 'system', 'content' => $sistema],
                ...array_map(fn (array $mensagem) => ['role' => $mensagem['papel'], 'content' => $mensagem['conteudo']], $mensagens),
            ],
        ];

        try {
            $resposta = Http::when(filled($this->chave), fn ($pedido) => $pedido->withToken($this->chave))
                ->acceptJson()
                ->timeout(180)
                ->post(rtrim($this->url, '/').'/chat/completions', $corpo);
        } catch (ConnectionException $erro) {
            throw new FalhaIa(__('Não foi possível contactar o provedor de IA.'), previous: $erro);
        }

        if ($resposta->failed()) {
            throw new FalhaIa(__('O provedor de IA devolveu um erro (:estado): :mensagem', [
                'estado' => $resposta->status(),
                'mensagem' => $resposta->json('error.message', $resposta->reason()),
            ]));
        }

        return new RespostaIa(
            texto: trim((string) $resposta->json('choices.0.message.content', '')),
            modelo: (string) $resposta->json('model', $this->modelo),
            tokensEntrada: (int) $resposta->json('usage.prompt_tokens', 0),
            tokensSaida: (int) $resposta->json('usage.completion_tokens', 0),
        );
    }
}
