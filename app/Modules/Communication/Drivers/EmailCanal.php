<?php

namespace App\Modules\Communication\Drivers;

use App\Modules\Communication\Contracts\CanalMensagem;
use App\Modules\Communication\Support\FalhaEnvio;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Email pelo servidor de correio configurado na aplicação (MAIL_*).
 */
class EmailCanal implements CanalMensagem
{
    public function __construct(private readonly ?string $remetente = null) {}

    public function enviar(string $destino, ?string $assunto, string $mensagem): void
    {
        try {
            Mail::raw($mensagem, function (Message $email) use ($destino, $assunto) {
                $email->to($destino)->subject($assunto ?: __('Comunicado'));

                if ($this->remetente) {
                    $email->from(config('mail.from.address'), $this->remetente);
                }
            });
        } catch (Throwable $erro) {
            throw new FalhaEnvio($erro->getMessage(), previous: $erro);
        }
    }
}
