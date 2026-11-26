<?php

namespace App\Modules\Communication\Drivers;

use App\Modules\Communication\Contracts\CanalMensagem;
use App\Modules\Communication\Support\FalhaEnvio;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Gateway de SMS genérico por HTTP (ex.: provedores locais): envia JSON {to, from, message}
 * para o URL configurado, com o token como Bearer.
 */
class HttpSmsCanal implements CanalMensagem
{
    public function __construct(
        private readonly string $url,
        private readonly ?string $token,
        private readonly ?string $remetente,
    ) {}

    public function enviar(string $destino, ?string $assunto, string $mensagem): void
    {
        try {
            $resposta = Http::when(filled($this->token), fn ($pedido) => $pedido->withToken($this->token))->acceptJson()->timeout(30)
                ->post($this->url, ['to' => $destino, 'from' => $this->remetente, 'message' => $mensagem]);
        } catch (ConnectionException $erro) {
            throw new FalhaEnvio(__('Não foi possível contactar o provedor.'), previous: $erro);
        }

        if ($resposta->failed()) {
            throw new FalhaEnvio((string) ($resposta->json('message') ?? $resposta->reason()));
        }
    }
}
