<?php

namespace App\Modules\Finance\Services;

use App\Modules\Communication\Support\Telefone;
use App\Modules\Finance\Contracts\GatewayPagamento;
use App\Modules\Finance\Drivers\HttpGateway;
use App\Modules\Finance\Drivers\MpesaGateway;
use App\Modules\Finance\Drivers\SimuladoGateway;
use App\Modules\Finance\Models\Cobranca;
use App\Modules\Finance\Models\PagamentoOnline;
use App\Modules\Identity\Models\User;
use App\Modules\Integrations\Models\Integracao;
use App\Modules\Integrations\Services\IntegracaoService;
use App\Modules\Schools\Support\ContextoEscola;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pagamento de cobranças por M-Pesa ou e-Mola pelo aluno ou pelo encarregado. Cada pedido fica
 * registado; quando o provedor confirma (na resposta ou por notificação), é registado o
 * pagamento com o recibo, a entrada na tesouraria e o lançamento contabilístico.
 */
class PagamentoOnlineService
{
    public function __construct(
        private readonly IntegracaoService $integracoes,
        private readonly FinancasService $financas,
        private readonly ContextoEscola $contexto,
    ) {}

    /**
     * Métodos de pagamento electrónico activos na escola em contexto.
     *
     * @return list<string>
     */
    public function metodosDisponiveis(): array
    {
        $escola = $this->contexto->escola();

        return array_values(array_filter(PagamentoOnline::METODOS, fn (string $metodo) => $escola !== null && $this->integracoes->efectiva($escola, $metodo) !== null));
    }

    /**
     * @throws ValidationException
     */
    public function iniciar(Cobranca $cobranca, string $metodo, string $telefone, ?User $user, ?float $valor = null): PagamentoOnline
    {
        $integracao = $this->contexto->escola() ? $this->integracoes->efectiva($this->contexto->escola(), $metodo) : null;

        if ($integracao === null) {
            throw ValidationException::withMessages(['metodo' => __('O pagamento por :metodo não está activado nesta escola.', ['metodo' => $metodo === 'mpesa' ? 'M-Pesa' : 'e-Mola'])]);
        }

        $numero = Telefone::normalizar($telefone);
        $divida = $cobranca->emDivida();
        $valor = round($valor ?? $divida, 2);

        if ($numero === null) {
            throw ValidationException::withMessages(['telefone' => __('Indique um número de telemóvel válido.')]);
        }

        if (in_array($cobranca->estado, ['paga', 'anulada'], true) || $valor <= 0 || $valor > $divida) {
            throw ValidationException::withMessages(['valor' => __('O valor deve estar entre 0 e o valor em dívida (:divida MT).', ['divida' => number_format($divida, 2, ',', ' ')])]);
        }

        $pedido = PagamentoOnline::query()->create([
            'cobranca_id' => $cobranca->id,
            'user_id' => $user?->id,
            'metodo' => $metodo,
            'telefone' => $numero,
            'valor' => $valor,
            'referencia' => 'S'.$cobranca->id.strtoupper(Str::random(8)),
        ]);

        $resultado = $this->gateway($integracao)->cobrar($numero, $valor, $pedido->referencia, $cobranca->descricao);
        $pedido->update(['id_externo' => $resultado->idExterno, 'mensagem' => $resultado->mensagem ? Str::limit($resultado->mensagem, 250) : null]);

        return match ($resultado->estado) {
            'confirmado' => $this->confirmar($pedido, $resultado->idExterno),
            'pendente' => $pedido->refresh(),
            default => tap($pedido)->update(['estado' => 'falhado']),
        };
    }

    /**
     * Regista o pagamento confirmado (idempotente: uma confirmação repetida não duplica).
     */
    public function confirmar(PagamentoOnline $pedido, ?string $idExterno = null): PagamentoOnline
    {
        return DB::transaction(function () use ($pedido, $idExterno) {
            $pedido = PagamentoOnline::query()->lockForUpdate()->findOrFail($pedido->id);

            if ($pedido->estado === 'confirmado') {
                return $pedido;
            }

            $cobranca = $pedido->cobranca;
            $valor = min((float) $pedido->valor, $cobranca->emDivida());

            $pagamento = $valor > 0 ? $this->financas->registarPagamento($cobranca, [
                'valor' => $valor,
                'data' => today()->toDateString(),
                'metodo' => $pedido->metodo,
                'referencia' => $idExterno ?? $pedido->id_externo ?? $pedido->referencia,
            ], $pedido->user_id) : null;

            $pedido->update([
                'estado' => 'confirmado',
                'id_externo' => $idExterno ?? $pedido->id_externo,
                'pagamento_id' => $pagamento?->id,
                'confirmado_em' => now(),
            ]);

            return $pedido;
        });
    }

    public function gateway(Integracao $integracao): GatewayPagamento
    {
        return match ($integracao->driver) {
            'mpesa' => new MpesaGateway($integracao),
            'http' => new HttpGateway($integracao),
            default => new SimuladoGateway,
        };
    }
}
