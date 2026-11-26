<?php

namespace App\Modules\Finance\Support;

/**
 * Resposta normalizada de um provedor de pagamentos: confirmado, pendente (a confirmar por
 * notificação) ou falhado.
 */
final readonly class ResultadoPagamento
{
    /**
     * @param  array<string, mixed>  $resposta
     */
    public function __construct(
        public string $estado,
        public ?string $idExterno = null,
        public ?string $mensagem = null,
        public array $resposta = [],
    ) {}

    public static function falhado(string $mensagem): self
    {
        return new self('falhado', mensagem: $mensagem);
    }
}
