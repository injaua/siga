<?php

namespace App\Modules\Finance\Services;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Communication\Services\NotificacaoService;
use App\Modules\Finance\Models\Cobranca;
use App\Modules\Finance\Models\Pagamento;
use App\Modules\Finance\Models\Rubrica;
use App\Modules\Movements\Cash\Services\TesourariaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Propinas e outras cobranças aos alunos, e os respectivos pagamentos. Cada pagamento emite um
 * recibo numerado e gera a entrada de dinheiro na tesouraria (e o lançamento contabilístico).
 */
class FinancasService
{
    public function __construct(
        private readonly TesourariaService $tesouraria,
        private readonly NotificacaoService $notificacoes,
    ) {}

    /**
     * Emite a cobrança da rubrica a todos os alunos matriculados no ano corrente (da classe da
     * rubrica, da classe indicada ou da turma indicada). Não duplica cobranças já emitidas.
     *
     * @return int número de cobranças emitidas
     */
    public function gerarCobrancas(Rubrica $rubrica, string $referencia, string $vencimento, ?int $classe = null, ?int $turmaId = null): int
    {
        $classe ??= $rubrica->classe;

        $alunoIds = Matricula::query()
            ->where('estado', EstadoMatricula::Activa->value)
            ->where('ano_lectivo_id', AnoLectivo::corrente()?->id ?? 0)
            ->when($turmaId, fn ($query) => $query->where('turma_id', $turmaId))
            ->when($classe && ! $turmaId, fn ($query) => $query->whereHas('turma', fn ($turma) => $turma->where('classe', $classe)))
            ->pluck('aluno_id');

        $existentes = Cobranca::query()->where('rubrica_id', $rubrica->id)->where('referencia', $referencia)->pluck('aluno_id')->flip();
        $novas = $alunoIds->reject(fn (int $alunoId) => $existentes->has($alunoId));

        DB::transaction(function () use ($novas, $rubrica, $referencia, $vencimento) {
            foreach ($novas as $alunoId) {
                Cobranca::query()->create([
                    'aluno_id' => $alunoId,
                    'rubrica_id' => $rubrica->id,
                    'descricao' => "{$rubrica->nome} ({$referencia})",
                    'referencia' => $referencia,
                    'valor' => $rubrica->valor,
                    'vencimento' => $vencimento,
                ]);
            }
        });

        return $novas->count();
    }

    /**
     * @throws ValidationException
     */
    public function anular(Cobranca $cobranca): Cobranca
    {
        if ($cobranca->pagamentos()->exists()) {
            throw ValidationException::withMessages(['cobranca' => __('A cobrança já tem pagamentos e não pode ser anulada.')]);
        }

        $cobranca->update(['estado' => 'anulada']);

        return $cobranca;
    }

    /**
     * @param  array{valor: float|int|string, data: string, metodo: string, referencia?: string|null}  $dados
     *
     * @throws ValidationException
     */
    public function registarPagamento(Cobranca $cobranca, array $dados, ?int $userId = null): Pagamento
    {
        return DB::transaction(function () use ($cobranca, $dados, $userId) {
            $cobranca = Cobranca::query()->lockForUpdate()->findOrFail($cobranca->id);
            $valor = round((float) $dados['valor'], 2);

            if ($cobranca->estado === 'anulada') {
                throw ValidationException::withMessages(['cobranca' => __('A cobrança está anulada.')]);
            }

            if ($valor <= 0 || $valor > $cobranca->emDivida()) {
                throw ValidationException::withMessages(['valor' => __('O valor deve estar entre 0 e o valor em dívida (:divida MT).', ['divida' => number_format($cobranca->emDivida(), 2, ',', ' ')])]);
            }

            $pagamento = $cobranca->pagamentos()->create([
                ...$dados,
                'valor' => $valor,
                'recibo' => $this->proximoRecibo((int) substr($dados['data'], 0, 4)),
                'user_id' => $userId,
            ]);

            $pago = round((float) $cobranca->valor_pago + $valor, 2);
            $cobranca->update(['valor_pago' => $pago, 'estado' => $pago >= (float) $cobranca->valor ? 'paga' : 'parcial']);

            $this->tesouraria->registar([
                'tipo' => 'entrada',
                'categoria' => match ($cobranca->rubrica?->tipo) {
                    'propina' => 'propinas',
                    'matricula' => 'matriculas',
                    default => 'taxas',
                },
                'descricao' => "Recibo {$pagamento->recibo}: {$cobranca->descricao}",
                'valor' => $valor,
                'data' => $dados['data'],
                'metodo' => $dados['metodo'],
                'conta' => $dados['metodo'] === 'numerario' ? 'caixa' : 'banco',
                'documento' => $pagamento->recibo,
            ], $pagamento, $userId);

            $this->notificacoes->aoAluno($cobranca->aluno, __('Pagamento recebido'), __('Recebemos :valor MT de :descricao (recibo :recibo). Obrigado.', [
                'valor' => number_format($valor, 2, ',', ' '), 'descricao' => $cobranca->descricao, 'recibo' => $pagamento->recibo,
            ]));

            return $pagamento;
        });
    }

    /**
     * Totais de cobranças: emitido, recebido, em dívida e vencido (excluindo as anuladas).
     *
     * @return array{emitido: float, recebido: float, em_divida: float, vencido: float, cobrancas_vencidas: int}
     */
    public function resumo(?string $referencia = null): array
    {
        $cobrancas = Cobranca::query()->where('estado', '!=', 'anulada')->when($referencia, fn ($query) => $query->where('referencia', $referencia));
        $vencidas = (clone $cobrancas)->whereIn('estado', ['pendente', 'parcial'])->whereDate('vencimento', '<', today());

        return [
            'emitido' => round((float) (clone $cobrancas)->sum('valor'), 2),
            'recebido' => round((float) (clone $cobrancas)->sum('valor_pago'), 2),
            'em_divida' => round((float) (clone $cobrancas)->sum('valor') - (float) (clone $cobrancas)->sum('valor_pago'), 2),
            'vencido' => round((float) (clone $vencidas)->sum('valor') - (float) (clone $vencidas)->sum('valor_pago'), 2),
            'cobrancas_vencidas' => (clone $vencidas)->count(),
        ];
    }

    private function proximoRecibo(int $ano): string
    {
        $prefixo = "R{$ano}/";
        $ultimo = Pagamento::query()->where('recibo', 'like', "{$prefixo}%")->lockForUpdate()->orderByDesc('id')->value('recibo');

        return $prefixo.str_pad((string) ((int) substr((string) $ultimo, strlen($prefixo)) + 1), 5, '0', STR_PAD_LEFT);
    }
}
