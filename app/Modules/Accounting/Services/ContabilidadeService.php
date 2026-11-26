<?php

namespace App\Modules\Accounting\Services;

use App\Modules\Accounting\Models\ContaContabilistica;
use App\Modules\Accounting\Models\Lancamento;
use App\Modules\Accounting\Models\LancamentoLinha;
use App\Modules\Movements\Cash\Models\MovimentoCaixa;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Contabilidade da escola em partidas dobradas, com um plano de contas simplificado inspirado no
 * PGC-NIRF. Os movimentos de caixa e banco são lançados automaticamente (base de caixa).
 */
class ContabilidadeService
{
    /**
     * Plano de contas inicial de cada escola: código => [nome, tipo].
     *
     * @var array<string, array{0: string, 1: string}>
     */
    public const PLANO = [
        '11' => ['Caixa', 'activo'],
        '12' => ['Depósitos bancários', 'activo'],
        '21' => ['Alunos e encarregados (contas a receber)', 'activo'],
        '22' => ['Fornecedores', 'passivo'],
        '24' => ['Estado e outros entes públicos', 'passivo'],
        '26' => ['Outras contas a pagar', 'passivo'],
        '51' => ['Fundo social / capital', 'capital'],
        '59' => ['Resultados transitados', 'capital'],
        '61' => ['Custo dos materiais consumidos', 'gasto'],
        '62' => ['Fornecimentos e serviços de terceiros', 'gasto'],
        '63' => ['Gastos com o pessoal', 'gasto'],
        '68' => ['Outros gastos', 'gasto'],
        '71' => ['Prestação de serviços de ensino', 'rendimento'],
        '72' => ['Taxas e emolumentos', 'rendimento'],
        '75' => ['Subsídios e doações', 'rendimento'],
        '78' => ['Outros rendimentos', 'rendimento'],
    ];

    /**
     * Conta de contrapartida de cada categoria de movimento de caixa.
     *
     * @var array<string, string>
     */
    public const CONTA_DA_CATEGORIA = [
        'propinas' => '71', 'matriculas' => '71', 'taxas' => '72', 'doacoes' => '75', 'subsidios' => '75', 'outras_receitas' => '78',
        'salarios' => '63', 'material' => '61', 'alimentacao' => '61', 'manutencao' => '62', 'servicos' => '62', 'transporte' => '62',
        'impostos' => '24', 'outras_despesas' => '68',
    ];

    /**
     * Cria o plano de contas da escola em contexto, se ainda não existir.
     */
    public function garantirPlano(): void
    {
        if (ContaContabilistica::query()->exists()) {
            return;
        }

        foreach (self::PLANO as $codigo => [$nome, $tipo]) {
            ContaContabilistica::query()->create(['codigo' => (string) $codigo, 'nome' => $nome, 'tipo' => $tipo])->forceFill(['sistema' => true])->save();
        }
    }

    public function conta(string $codigo): ContaContabilistica
    {
        $this->garantirPlano();

        return ContaContabilistica::query()->where('codigo', $codigo)->firstOrFail();
    }

    /**
     * Regista um lançamento; os débitos têm de igualar os créditos.
     *
     * @param  list<array{conta_id: int, debito?: float|int|string, credito?: float|int|string}>  $linhas
     *
     * @throws ValidationException
     */
    public function lancar(string $data, string $descricao, array $linhas, ?Model $origem = null, ?int $userId = null): Lancamento
    {
        $debito = round(array_sum(array_map(fn (array $linha) => (float) ($linha['debito'] ?? 0), $linhas)), 2);
        $credito = round(array_sum(array_map(fn (array $linha) => (float) ($linha['credito'] ?? 0), $linhas)), 2);

        if ($debito <= 0 || $debito !== $credito) {
            throw ValidationException::withMessages(['linhas' => __('O total a débito (:debito) tem de ser igual ao total a crédito (:credito) e maior que zero.', [
                'debito' => number_format($debito, 2), 'credito' => number_format($credito, 2),
            ])]);
        }

        return DB::transaction(function () use ($data, $descricao, $linhas, $origem, $userId) {
            $numero = (int) Lancamento::query()->lockForUpdate()->max('numero') + 1;

            $lancamento = Lancamento::query()->create([
                'numero' => $numero,
                'data' => $data,
                'descricao' => $descricao,
                'origem_type' => $origem?->getMorphClass(),
                'origem_id' => $origem?->getKey(),
                'user_id' => $userId,
            ]);

            foreach ($linhas as $linha) {
                $lancamento->linhas()->create([
                    'conta_id' => $linha['conta_id'],
                    'debito' => (float) ($linha['debito'] ?? 0),
                    'credito' => (float) ($linha['credito'] ?? 0),
                ]);
            }

            return $lancamento;
        });
    }

    /**
     * Lançamento automático de um movimento de caixa ou banco.
     */
    public function lancarMovimentoDeCaixa(MovimentoCaixa $movimento): Lancamento
    {
        $tesouraria = $this->conta($movimento->conta === 'banco' ? '12' : '11');
        $contrapartida = $this->conta(self::CONTA_DA_CATEGORIA[$movimento->categoria] ?? ($movimento->tipo === 'entrada' ? '78' : '68'));
        $valor = (float) $movimento->valor;
        $entrada = $movimento->tipo === 'entrada';

        return $this->lancar($movimento->data->toDateString(), $movimento->descricao, [
            ['conta_id' => ($entrada ? $tesouraria : $contrapartida)->id, 'debito' => $valor],
            ['conta_id' => ($entrada ? $contrapartida : $tesouraria)->id, 'credito' => $valor],
        ], $movimento, $movimento->user_id);
    }

    /**
     * Balancete do período: movimento a débito e a crédito e saldo de cada conta.
     *
     * @return list<array{conta_id: int, codigo: string, nome: string, tipo: string, debito: float, credito: float, saldo: float}>
     */
    public function balancete(?string $inicio = null, ?string $fim = null): array
    {
        $this->garantirPlano();

        $totais = LancamentoLinha::query()
            ->join('lancamentos', 'lancamentos.id', '=', 'lancamento_linhas.lancamento_id')
            ->whereIn('lancamento_linhas.conta_id', ContaContabilistica::query()->select('id'))
            ->when($inicio, fn ($query) => $query->whereDate('lancamentos.data', '>=', $inicio))
            ->when($fim, fn ($query) => $query->whereDate('lancamentos.data', '<=', $fim))
            ->groupBy('lancamento_linhas.conta_id')
            ->selectRaw('lancamento_linhas.conta_id, sum(debito) as debito, sum(credito) as credito')
            ->get()
            ->keyBy('conta_id');

        /** @var Collection<int, ContaContabilistica> $contas */
        $contas = ContaContabilistica::query()->orderBy('codigo')->get();

        return $contas->map(function (ContaContabilistica $conta) use ($totais) {
            $debito = round((float) ($totais[$conta->id]->debito ?? 0), 2);
            $credito = round((float) ($totais[$conta->id]->credito ?? 0), 2);

            return [
                'conta_id' => $conta->id,
                'codigo' => $conta->codigo,
                'nome' => $conta->nome,
                'tipo' => $conta->tipo,
                'debito' => $debito,
                'credito' => $credito,
                'saldo' => round($conta->isDevedora() ? $debito - $credito : $credito - $debito, 2),
            ];
        })->values()->all();
    }

    /**
     * Demonstração de resultados simplificada do período.
     *
     * @return array{rendimentos: list<array<string, mixed>>, gastos: list<array<string, mixed>>, total_rendimentos: float, total_gastos: float, resultado: float}
     */
    public function resultados(?string $inicio = null, ?string $fim = null): array
    {
        $balancete = collect($this->balancete($inicio, $fim));
        $rendimentos = $balancete->where('tipo', 'rendimento')->values();
        $gastos = $balancete->where('tipo', 'gasto')->values();

        return [
            'rendimentos' => $rendimentos->all(),
            'gastos' => $gastos->all(),
            'total_rendimentos' => round($rendimentos->sum('saldo'), 2),
            'total_gastos' => round($gastos->sum('saldo'), 2),
            'resultado' => round($rendimentos->sum('saldo') - $gastos->sum('saldo'), 2),
        ];
    }
}
