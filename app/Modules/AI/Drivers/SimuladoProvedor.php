<?php

namespace App\Modules\AI\Drivers;

use App\Modules\AI\Contracts\ProvedorIa;
use App\Modules\AI\Support\RespostaIa;
use Illuminate\Support\Str;

/**
 * Provedor simulado: não contacta nenhum serviço externo. Serve para demonstração e testes,
 * devolvendo um texto que mostra o pedido recebido.
 */
class SimuladoProvedor implements ProvedorIa
{
    public function gerar(string $sistema, array $mensagens, int $maxTokens): RespostaIa
    {
        $pedido = (string) (end($mensagens)['conteudo'] ?? '');

        return new RespostaIa(
            texto: __('[Resposta simulada — configure um provedor de IA para obter respostas reais.]')."\n\n".Str::limit($pedido, 600),
            modelo: 'simulado',
            tokensEntrada: (int) ceil(mb_strlen($sistema.$pedido) / 4),
            tokensSaida: 30,
        );
    }
}
