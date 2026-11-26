<?php

namespace App\Modules\Finance\Services;

use App\Modules\Communication\Services\ComunicacaoService;
use App\Modules\Finance\Models\Cobranca;
use App\Modules\Schools\Models\Configuracao;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Lembretes automáticos de dívida aos encarregados (e ao aluno, na plataforma): uma mensagem por
 * aluno com as cobranças vencidas, no máximo uma vez por semana por cobrança.
 */
class LembreteDividaService
{
    public function __construct(private readonly ComunicacaoService $comunicacoes) {}

    /**
     * Envia os lembretes da escola em contexto (se a escola os tiver activado).
     *
     * @return int número de alunos lembrados
     */
    public function enviar(bool $forcar = false): int
    {
        if (! $forcar && Configuracao::valor('financas_lembretes') !== '1') {
            return 0;
        }

        $dias = (int) (Configuracao::valor('financas_lembretes_dias') ?? 3);
        $disponiveis = $this->comunicacoes->canaisDisponiveis();
        $canal = Configuracao::valor('financas_lembretes_canal') ?? 'sms';
        $canal = ($disponiveis[$canal] ?? false) ? $canal : 'plataforma';

        $porAluno = Cobranca::query()
            ->whereIn('estado', ['pendente', 'parcial'])
            ->whereDate('vencimento', '<=', today()->subDays($dias))
            ->where(fn ($query) => $query->whereNull('lembrete_em')->orWhere('lembrete_em', '<=', now()->subDays(7)))
            ->with(['aluno.user:id,name', 'aluno.encarregados.user'])
            ->get()
            ->groupBy('aluno_id');

        $lembrados = 0;

        foreach ($porAluno as $cobrancas) {
            if ($this->lembrar($cobrancas, $canal)) {
                Cobranca::query()->whereIn('id', $cobrancas->pluck('id'))->update(['lembrete_em' => now()]);
                $lembrados++;
            }
        }

        return $lembrados;
    }

    /**
     * @param  Collection<int, Cobranca>  $cobrancas
     */
    private function lembrar(Collection $cobrancas, string $canal): bool
    {
        $aluno = $cobrancas->first()->aluno;
        $total = $cobrancas->sum(fn (Cobranca $cobranca) => $cobranca->emDivida());
        $mensagem = __(':escola: o(a) aluno(a) :aluno tem :n cobrança(s) em atraso, no valor de :valor MT (:descricoes). Por favor, regularize na secretaria ou pelo portal.', [
            'escola' => Configuracao::valor('escola_nome'),
            'aluno' => $aluno->user?->name,
            'n' => $cobrancas->count(),
            'valor' => number_format($total, 2, ',', ' '),
            'descricoes' => $cobrancas->pluck('descricao')->implode('; '),
        ]);

        $criterios = $canal === 'plataforma'
            ? ['tipo' => 'utilizadores', 'utilizadores' => $aluno->encarregados->pluck('user_id')->push($aluno->user_id)->filter()->values()->all()]
            : ['tipo' => 'contactos', 'contactos' => $aluno->encarregados->map(fn ($e) => $e->contacto ?? $e->user?->telefone)
                ->push($aluno->encarregados->isEmpty() ? $aluno->encarregado_contacto : null)->filter()->implode(',')];

        try {
            $this->comunicacoes->criar(['canal' => $canal, 'assunto' => __('Lembrete de pagamento'), 'mensagem' => $mensagem, 'criterios' => $criterios], null);
        } catch (ValidationException) {
            return false;
        }

        return true;
    }
}
