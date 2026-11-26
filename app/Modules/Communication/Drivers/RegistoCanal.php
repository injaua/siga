<?php

namespace App\Modules\Communication\Drivers;

use App\Modules\Communication\Contracts\CanalMensagem;
use Illuminate\Support\Facades\Log;

/**
 * Canal de registo: escreve a mensagem no log da aplicação em vez de a enviar (testes e
 * demonstração).
 */
class RegistoCanal implements CanalMensagem
{
    public function __construct(private readonly string $canal) {}

    public function enviar(string $destino, ?string $assunto, string $mensagem): void
    {
        Log::info("[{$this->canal}] {$destino}: {$mensagem}", ['assunto' => $assunto]);
    }
}
