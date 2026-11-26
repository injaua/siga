<?php

namespace App\Modules\AI\Drivers;

use App\Modules\AI\Contracts\ProvedorIa;
use App\Modules\AI\Support\FalhaIa;
use App\Modules\AI\Support\RespostaIa;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Claude (Anthropic) pela API Messages nativa (POST /v1/messages).
 *
 * Nos modelos que o suportam, pede o encaminhamento automático para um modelo alternativo
 * quando o pedido é recusado pelos filtros de segurança (fallbacks "default").
 */
class AnthropicProvedor implements ProvedorIa
{
    public const MODELO_PADRAO = 'claude-opus-5-5';

    /**
     * Modelos com encaminhamento automático em caso de recusa (server-side fallback).
     *
     * @var list<string>
     */
    private const COM_FALLBACK = ['claude-fable-5-2', 'claude-fable-5-1', 'claude-opus-5-5', 'claude-opus-5', 'claude-sonnet-5-5'];

    public function __construct(
        private readonly string $chave,
        private readonly string $modelo = self::MODELO_PADRAO,
        private readonly string $url = 'https://api.anthropic.com',
    ) {}

    public function gerar(string $sistema, array $mensagens, int $maxTokens): RespostaIa
    {
        $corpo = [
            'model' => $this->modelo,
            'max_tokens' => $maxTokens,
            'system' => $sistema,
            'messages' => array_map(fn (array $mensagem) => ['role' => $mensagem['papel'], 'content' => $mensagem['conteudo']], $mensagens),
        ];
        $cabecalhos = ['x-api-key' => $this->chave, 'anthropic-version' => '2023-06-01'];

        if (in_array($this->modelo, self::COM_FALLBACK, true)) {
            $corpo['fallbacks'] = 'default';
            $cabecalhos['anthropic-beta'] = 'server-side-fallback-2026-07-01';
        }

        try {
            $resposta = Http::withHeaders($cabecalhos)->acceptJson()->timeout(180)->post(rtrim($this->url, '/').'/v1/messages', $corpo);
        } catch (ConnectionException $erro) {
            throw new FalhaIa(__('Não foi possível contactar o provedor de IA.'), previous: $erro);
        }

        if ($resposta->failed()) {
            throw new FalhaIa(__('O provedor de IA devolveu um erro (:estado): :mensagem', [
                'estado' => $resposta->status(),
                'mensagem' => $resposta->json('error.message', $resposta->reason()),
            ]));
        }

        if ($resposta->json('stop_reason') === 'refusal') {
            throw new FalhaIa(__('O pedido foi recusado pelo provedor de IA. Reformule-o.'));
        }

        $texto = collect($resposta->json('content', []))->where('type', 'text')->pluck('text')->implode("\n");

        return new RespostaIa(
            texto: trim($texto),
            modelo: (string) $resposta->json('model', $this->modelo),
            tokensEntrada: (int) $resposta->json('usage.input_tokens', 0),
            tokensSaida: (int) $resposta->json('usage.output_tokens', 0),
        );
    }
}
