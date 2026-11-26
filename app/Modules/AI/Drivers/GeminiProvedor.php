<?php

namespace App\Modules\AI\Drivers;

use App\Modules\AI\Contracts\ProvedorIa;
use App\Modules\AI\Support\FalhaIa;
use App\Modules\AI\Support\RespostaIa;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Google Gemini (generateContent).
 */
class GeminiProvedor implements ProvedorIa
{
    public function __construct(
        private readonly string $chave,
        private readonly string $modelo,
        private readonly string $url = 'https://generativelanguage.googleapis.com/v1beta',
    ) {}

    public function gerar(string $sistema, array $mensagens, int $maxTokens): RespostaIa
    {
        $corpo = [
            'systemInstruction' => ['parts' => [['text' => $sistema]]],
            'contents' => array_map(fn (array $mensagem) => [
                'role' => $mensagem['papel'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $mensagem['conteudo']]],
            ], $mensagens),
            'generationConfig' => ['maxOutputTokens' => $maxTokens],
        ];

        try {
            $resposta = Http::withHeaders(['x-goog-api-key' => $this->chave])
                ->acceptJson()
                ->timeout(180)
                ->post(rtrim($this->url, '/')."/models/{$this->modelo}:generateContent", $corpo);
        } catch (ConnectionException $erro) {
            throw new FalhaIa(__('Não foi possível contactar o provedor de IA.'), previous: $erro);
        }

        if ($resposta->failed()) {
            throw new FalhaIa(__('O provedor de IA devolveu um erro (:estado): :mensagem', [
                'estado' => $resposta->status(),
                'mensagem' => $resposta->json('error.message', $resposta->reason()),
            ]));
        }

        $texto = collect($resposta->json('candidates.0.content.parts', []))->pluck('text')->implode('');

        return new RespostaIa(
            texto: trim($texto),
            modelo: $this->modelo,
            tokensEntrada: (int) $resposta->json('usageMetadata.promptTokenCount', 0),
            tokensSaida: (int) $resposta->json('usageMetadata.candidatesTokenCount', 0),
        );
    }
}
