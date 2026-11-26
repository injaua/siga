<?php

namespace App\Modules\Communication\Services;

use App\Modules\Communication\Contracts\CanalMensagem;
use App\Modules\Communication\Drivers\EmailCanal;
use App\Modules\Communication\Drivers\HttpSmsCanal;
use App\Modules\Communication\Drivers\MetaWhatsappCanal;
use App\Modules\Communication\Drivers\RegistoCanal;
use App\Modules\Communication\Drivers\TwilioCanal;
use App\Modules\Communication\Support\FalhaEnvio;
use App\Modules\Integrations\Models\Integracao;

/**
 * Cria o canal de envio: email pelo servidor de correio da aplicação; SMS e WhatsApp pelo
 * provedor configurado e activado pela escola.
 */
class FabricaCanal
{
    /**
     * @throws FalhaEnvio
     */
    public function para(string $canal, ?Integracao $integracao, ?string $remetente = null): CanalMensagem
    {
        if ($canal === 'email') {
            return new EmailCanal($remetente);
        }

        if ($integracao === null) {
            throw new FalhaEnvio(__('O envio por :canal não está configurado nem activado nesta escola.', ['canal' => $canal]));
        }

        $credencial = fn (string $chave) => (string) $integracao->credencial($chave);

        return match ($integracao->driver) {
            'twilio' => new TwilioCanal($credencial('conta_sid'), $credencial('token'), (string) $integracao->opcao('remetente'), $canal === 'whatsapp'),
            'meta' => new MetaWhatsappCanal($credencial('token'), (string) $integracao->opcao('numero_id', $credencial('numero_id'))),
            'http' => new HttpSmsCanal((string) $integracao->opcao('url'), $integracao->credencial('token'), $integracao->opcao('remetente')),
            'registo' => new RegistoCanal($canal),
            default => throw new FalhaEnvio(__('Provedor de envio desconhecido.')),
        };
    }
}
