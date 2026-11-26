<?php

namespace App\Modules\Movements\Cash\Services;

use App\Modules\Accounting\Services\ContabilidadeService;
use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Movements\Cash\Models\MovimentoCaixa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Entradas e saídas de dinheiro (caixa e banco). Cada movimento é lançado na contabilidade;
 * a caixa (numerário) nunca fica com saldo negativo.
 */
class TesourariaService
{
    public function __construct(
        private readonly ContabilidadeService $contabilidade,
        private readonly AuditoriaService $auditoria,
    ) {}

    public function saldo(string $conta): float
    {
        $totais = MovimentoCaixa::query()->where('conta', $conta)
            ->selectRaw("coalesce(sum(case when tipo = 'entrada' then valor else 0 end), 0) as entradas, coalesce(sum(case when tipo = 'saida' then valor else 0 end), 0) as saidas")
            ->first();

        return round((float) $totais->entradas - (float) $totais->saidas, 2);
    }

    /**
     * @param  array{tipo: string, categoria: string, descricao: string, valor: float|int|string, data: string, metodo?: string, conta?: string, documento?: string|null}  $dados
     *
     * @throws ValidationException
     */
    public function registar(array $dados, ?Model $origem = null, ?int $userId = null): MovimentoCaixa
    {
        return DB::transaction(function () use ($dados, $origem, $userId) {
            $conta = $dados['conta'] ?? 'caixa';

            if ($dados['tipo'] === 'saida' && $conta === 'caixa' && (float) $dados['valor'] > $this->saldo('caixa')) {
                throw ValidationException::withMessages(['valor' => __('Saldo de caixa insuficiente (:saldo MT).', ['saldo' => number_format($this->saldo('caixa'), 2, ',', ' ')])]);
            }

            $movimento = MovimentoCaixa::query()->create([
                ...$dados,
                'conta' => $conta,
                'metodo' => $dados['metodo'] ?? 'numerario',
                'origem_type' => $origem?->getMorphClass(),
                'origem_id' => $origem?->getKey(),
                'user_id' => $userId,
            ]);

            $this->contabilidade->lancarMovimentoDeCaixa($movimento);

            $this->auditoria->registar("tesouraria.{$movimento->tipo}", __(':tipo de :valor MT: :descricao', [
                'tipo' => $movimento->tipo === 'entrada' ? __('Entrada') : __('Saída'),
                'valor' => number_format((float) $movimento->valor, 2, ',', ' '),
                'descricao' => $movimento->descricao,
            ]), $movimento, ['categoria' => $movimento->categoria, 'conta' => $conta]);

            return $movimento;
        });
    }
}
