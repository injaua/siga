<?php

namespace App\Modules\AI\Services;

use App\Modules\AI\Contracts\ProvedorIa;
use App\Modules\AI\Drivers\AnthropicProvedor;
use App\Modules\AI\Drivers\GeminiProvedor;
use App\Modules\AI\Drivers\OpenAiCompativelProvedor;
use App\Modules\AI\Drivers\SimuladoProvedor;
use App\Modules\AI\Support\FalhaIa;
use App\Modules\Integrations\Models\Integracao;

/**
 * Cria o driver do provedor configurado na integração de IA da escola (ou da rede).
 */
class FabricaProvedorIa
{
    /**
     * Modelo sugerido por omissão para cada provedor.
     *
     * @var array<string, string>
     */
    public const MODELOS_PADRAO = [
        'anthropic' => AnthropicProvedor::MODELO_PADRAO,
        'openai' => 'gpt-4o-mini',
        'gemini' => 'gemini-2.0-flash',
        'simulado' => 'simulado',
    ];

    public function para(Integracao $integracao): ProvedorIa
    {
        $modelo = (string) ($integracao->opcao('modelo') ?: (self::MODELOS_PADRAO[$integracao->driver] ?? ''));
        $url = $integracao->opcao('url');
        $chave = $integracao->credencial('api_key');

        if ($integracao->driver !== 'simulado' && $integracao->driver !== 'openai' && blank($chave)) {
            throw new FalhaIa(__('Falta a chave de API do provedor de IA.'));
        }

        return match ($integracao->driver) {
            'anthropic' => new AnthropicProvedor($chave, $modelo, $url ?: 'https://api.anthropic.com'),
            'openai' => new OpenAiCompativelProvedor($chave, $modelo, $url ?: 'https://api.openai.com/v1'),
            'gemini' => new GeminiProvedor($chave, $modelo, $url ?: 'https://generativelanguage.googleapis.com/v1beta'),
            'simulado' => new SimuladoProvedor,
            default => throw new FalhaIa(__('Provedor de IA desconhecido.')),
        };
    }
}
