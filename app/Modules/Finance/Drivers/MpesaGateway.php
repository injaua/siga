<?php

namespace App\Modules\Finance\Drivers;

use App\Modules\Finance\Contracts\GatewayPagamento;
use App\Modules\Finance\Support\ResultadoPagamento;
use App\Modules\Integrations\Models\Integracao;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * M-Pesa (Vodacom Moçambique), API C2B de etapa única. O token é a chave da API cifrada com a
 * chave pública RSA do portal de programadores; o cliente confirma o pagamento no telemóvel e a
 * resposta chega quando o confirma (ou recusa).
 */
class MpesaGateway implements GatewayPagamento
{
    public const URL_TESTES = 'https://api.sandbox.vm.co.mz:18352/ipg/v1x/c2bPayment/singleStage/';

    public function __construct(private readonly Integracao $integracao) {}

    public function cobrar(string $telefone, float $valor, string $referencia, string $descricao): ResultadoPagamento
    {
        $token = $this->token();

        if ($token === null) {
            return ResultadoPagamento::falhado(__('As credenciais do M-Pesa (chave da API e chave pública) não estão configuradas correctamente.'));
        }

        try {
            $resposta = Http::timeout(95)
                ->withToken($token)
                ->withHeaders(['Origin' => $this->integracao->opcao('origem', 'developer.mpesa.vm.co.mz')])
                ->acceptJson()
                ->post($this->integracao->opcao('url') ?: self::URL_TESTES, [
                    'input_TransactionReference' => substr($referencia, 0, 20),
                    'input_CustomerMSISDN' => ltrim($telefone, '+'),
                    'input_Amount' => number_format($valor, 2, '.', ''),
                    'input_ThirdPartyReference' => substr($referencia, -20),
                    'input_ServiceProviderCode' => (string) $this->integracao->credencial('codigo_servico'),
                ]);
        } catch (ConnectionException) {
            return ResultadoPagamento::falhado(__('Não foi possível contactar o M-Pesa. Tente novamente.'));
        }

        $dados = $resposta->json() ?? [];

        if (($dados['output_ResponseCode'] ?? null) === 'INS-0') {
            return new ResultadoPagamento('confirmado', $dados['output_TransactionID'] ?? null, $dados['output_ResponseDesc'] ?? null, $dados);
        }

        return new ResultadoPagamento('falhado', null, $dados['output_ResponseDesc'] ?? __('Pagamento não concluído (:codigo).', ['codigo' => $resposta->status()]), $dados);
    }

    private function token(): ?string
    {
        $chave = (string) $this->integracao->credencial('chave_api');
        $publica = trim((string) $this->integracao->credencial('chave_publica'));

        if ($chave === '' || $publica === '') {
            return null;
        }

        // Aceita a chave em PEM ou só o conteúdo em base64, com ou sem quebras de linha.
        $base64 = preg_replace('/-----(BEGIN|END) PUBLIC KEY-----|\s+/', '', $publica);
        $publica = "-----BEGIN PUBLIC KEY-----\n".chunk_split($base64, 64, "\n")."-----END PUBLIC KEY-----\n";

        $recurso = openssl_pkey_get_public($publica);

        if ($recurso === false || ! openssl_public_encrypt($chave, $cifrado, $recurso, OPENSSL_PKCS1_PADDING)) {
            return null;
        }

        return base64_encode($cifrado);
    }
}
