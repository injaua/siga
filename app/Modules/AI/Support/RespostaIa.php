<?php

namespace App\Modules\AI\Support;

/**
 * Resposta normalizada de um provedor de IA.
 */
final readonly class RespostaIa
{
    public function __construct(
        public string $texto,
        public string $modelo,
        public int $tokensEntrada = 0,
        public int $tokensSaida = 0,
    ) {}
}
