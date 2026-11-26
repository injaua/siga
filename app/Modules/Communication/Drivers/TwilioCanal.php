<?php

namespace App\Modules\Communication\Drivers;

use App\Modules\Communication\Contracts\CanalMensagem;
use App\Modules\Communication\Support\FalhaEnvio;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * SMS ou WhatsApp pela Twilio (Messages API).
 */
class TwilioCanal implements CanalMensagem
{
    public function __construct(
        private readonly string $contaSid,
        private readonly string $token,
        private readonly string $remetente,
        private readonly bool $whatsapp = false,
    ) {}

    public function enviar(string $destino, ?string $assunto, string $mensagem): void
    {
        $prefixo = $this->whatsapp ? 'whatsapp:' : '';

        try {
            $resposta = Http::asForm()->withBasicAuth($this->contaSid, $this->token)->timeout(30)
                ->post("https://api.twilio.com/2010-04-01/Accounts/{$this->contaSid}/Messages.json", [
                    'From' => $prefixo.$this->remetente,
                    'To' => $prefixo.$destino,
                    'Body' => $mensagem,
                ]);
        } catch (ConnectionException $erro) {
            throw new FalhaEnvio(__('Não foi possível contactar o provedor.'), previous: $erro);
        }

        if ($resposta->failed()) {
            throw new FalhaEnvio((string) $resposta->json('message', $resposta->reason()));
        }
    }
}
