<?php

namespace App\Modules\HumanResources\Services;

use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\HumanResources\Models\FaltaFuncionario;
use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\HumanResources\Models\ProcessamentoSalarial;
use App\Modules\Movements\Cash\Services\TesourariaService;
use App\Modules\Schools\Models\Configuracao;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Processamento mensal dos salários: para cada funcionário activo, salário base e subsídios,
 * desconto das faltas injustificadas (salário ÷ dias do mês × dias de falta), INSS do
 * trabalhador e IRPS (taxas definidas nas configurações da escola). Ao fechar, o total
 * líquido sai do banco (tesouraria e contabilidade) e o processamento fica bloqueado.
 */
class SalarioService
{
    public function __construct(
        private readonly TesourariaService $tesouraria,
        private readonly AuditoriaService $auditoria,
    ) {}

    /**
     * Cria ou recalcula o processamento do mês (YYYY-MM), enquanto estiver em rascunho.
     *
     * @throws ValidationException
     */
    public function processar(string $referencia, ?int $userId = null): ProcessamentoSalarial
    {
        $inicio = Carbon::createFromFormat('Y-m-d', "{$referencia}-01")->startOfDay();
        $fim = $inicio->copy()->endOfMonth();

        return DB::transaction(function () use ($referencia, $inicio, $fim, $userId) {
            $processamento = ProcessamentoSalarial::query()->firstOrCreate(['referencia' => $referencia], ['user_id' => $userId]);

            if ($processamento->estado === 'fechado') {
                throw ValidationException::withMessages(['referencia' => __('O processamento de :referencia já está fechado.', ['referencia' => $referencia])]);
            }

            $processamento->recibos()->delete();

            $taxaInss = (float) (Configuracao::valor('rh_taxa_inss') ?? 3) / 100;
            $taxaIrps = (float) (Configuracao::valor('rh_taxa_irps') ?? 0) / 100;
            $diasMes = max(1, (int) (Configuracao::valor('rh_dias_mes') ?? 30));

            $funcionarios = Funcionario::query()
                ->where('estado', 'activo')
                ->whereDate('data_admissao', '<=', $fim)
                ->where(fn ($query) => $query->whereNull('data_saida')->orWhereDate('data_saida', '>=', $inicio))
                ->get();

            $faltas = FaltaFuncionario::query()
                ->where('tipo', 'injustificada')
                ->whereBetween('data', [$inicio->toDateString(), $fim->toDateString()])
                ->selectRaw('funcionario_id, sum(dias) as dias')
                ->groupBy('funcionario_id')
                ->pluck('dias', 'funcionario_id');

            foreach ($funcionarios as $funcionario) {
                $base = (float) $funcionario->salario_base;
                $subsidios = (float) $funcionario->subsidios;
                $diasFalta = (float) ($faltas[$funcionario->id] ?? 0);
                $descontoFaltas = round(min($base, $base / $diasMes * $diasFalta), 2);
                $inss = round(($base + $subsidios - $descontoFaltas) * $taxaInss, 2);
                $irps = round(($base + $subsidios - $descontoFaltas - $inss) * $taxaIrps, 2);

                $processamento->recibos()->create([
                    'funcionario_id' => $funcionario->id,
                    'salario_base' => $base,
                    'subsidios' => $subsidios,
                    'dias_falta' => $diasFalta,
                    'desconto_faltas' => $descontoFaltas,
                    'inss' => $inss,
                    'irps' => $irps,
                    'outros_descontos' => 0,
                    'liquido' => round($base + $subsidios - $descontoFaltas - $inss - $irps, 2),
                ]);
            }

            return $this->totalizar($processamento);
        });
    }

    /**
     * @throws ValidationException
     */
    public function fechar(ProcessamentoSalarial $processamento, ?int $userId = null): ProcessamentoSalarial
    {
        if ($processamento->estado === 'fechado') {
            throw ValidationException::withMessages(['estado' => __('O processamento já está fechado.')]);
        }

        if (! $processamento->recibos()->exists()) {
            throw ValidationException::withMessages(['estado' => __('O processamento não tem recibos.')]);
        }

        return DB::transaction(function () use ($processamento, $userId) {
            $processamento->update(['estado' => 'fechado', 'fechado_em' => now()]);

            $this->tesouraria->registar([
                'tipo' => 'saida',
                'categoria' => 'salarios',
                'descricao' => __('Salários de :referencia', ['referencia' => $processamento->referencia]),
                'valor' => (float) $processamento->total_liquido,
                'data' => now()->toDateString(),
                'metodo' => 'transferencia',
                'conta' => 'banco',
                'documento' => "SAL-{$processamento->referencia}",
            ], $processamento, $userId);

            $this->auditoria->registar('salarios.fechados', __('Salários de :referencia fechados', ['referencia' => $processamento->referencia]), $processamento);

            return $processamento;
        });
    }

    private function totalizar(ProcessamentoSalarial $processamento): ProcessamentoSalarial
    {
        $recibos = $processamento->recibos()->get();
        $bruto = $recibos->sum(fn ($recibo) => (float) $recibo->salario_base + (float) $recibo->subsidios);

        $processamento->update([
            'total_bruto' => round($bruto, 2),
            'total_liquido' => round($recibos->sum(fn ($recibo) => (float) $recibo->liquido), 2),
            'total_descontos' => round($bruto - $recibos->sum(fn ($recibo) => (float) $recibo->liquido), 2),
        ]);

        return $processamento;
    }
}
