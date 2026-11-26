<?php

namespace App\Modules\Communication\Drivers;

use App\Modules\Communication\Contracts\CanalMensagem;
use App\Modules\Communication\Support\FalhaEnvio;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * WhatsApp pela WhatsApp Cloud API da Meta (mensagens de texto). Fora da janela de 24 horas de
 * conversa, a Meta exige modelos aprovados.
 */
class MetaWhatsappCanal implements CanalMensagem
{
    public function __construct(
        private readonly string $token,
        private readonly string $numeroId,
        private readonly string $versao = 'v21.0',
    ) {}

    public function enviar(string $destino, ?string $assunto, string $mensagem): void
    {
        try {
            $resposta = Http::withToken($this->token)->acceptJson()->timeout(30)
                ->post("https://graph.facebook.com/{$this->versao}/{$this->numeroId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => ltrim($destino, '+'),
                    'type' => 'text',
                    'text' => ['body' => $mensagem],
                ]);
        } catch (ConnectionException $erro) {
            throw new FalhaEnvio(__('Não foi possível contactar o provedor.'), previous: $erro);
        }

        if ($resposta->failed()) {
            throw new FalhaEnvio((string) $resposta->json('error.message', $resposta->reason()));
        }
    }
}
