<?php

namespace App\Modules\Communication\Contracts;

use App\Modules\Communication\Support\FalhaEnvio;

/**
 * Canal de envio de mensagens (email, SMS, WhatsApp) por um provedor.
 */
interface CanalMensagem
{
    /**
     * @throws FalhaEnvio
     */
    public function enviar(string $destino, ?string $assunto, string $mensagem): void;
}
