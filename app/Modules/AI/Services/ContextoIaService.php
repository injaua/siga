<?php

namespace App\Modules\AI\Services;

use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Assessments\Models\Tarefa;
use App\Modules\Attendance\Services\FrequenciaService;
use App\Modules\Grades\Services\AvaliacaoService;
use App\Modules\Identity\Models\User;
use App\Modules\Reporting\Services\PainelService;
use App\Modules\Students\Models\Aluno;

/**
 * Dados da escola enviados à IA como contexto, em texto, apenas os que o utilizador já pode
 * consultar. Para proteger a privacidade, os alunos são identificados pelo número na lista
 * da turma (a correspondência com o nome fica apenas no SIGA).
 */
class ContextoIaService
{
    public function __construct(
        private readonly AlertasAprendizagemService $alertas,
        private readonly AvaliacaoService $avaliacao,
        private readonly FrequenciaService $frequencia,
        private readonly PainelService $painel,
    ) {}

    public function turma(Turma $turma, int $trimestre): string
    {
        $dados = $this->alertas->turma($turma, $trimestre);
        $periodo = $trimestre >= 1 ? "{$trimestre}.º trimestre" : 'média anual (MFD)';

        $linhas = ["Turma {$dados['turma']} ({$dados['classe']}.ª classe), {$periodo}, ".count($dados['alunos']).' alunos.', '', 'Aproveitamento por disciplina:'];

        foreach ($dados['disciplinas'] as $disciplina) {
            $percentagem = $disciplina['avaliados'] > 0 ? round($disciplina['positivas'] / $disciplina['avaliados'] * 100) : null;
            $linhas[] = "- {$disciplina['disciplina']}: média ".($disciplina['media'] ?? 'sem notas').", {$disciplina['positivas']}/{$disciplina['avaliados']} positivas".($percentagem !== null ? " ({$percentagem}%)" : '');
        }

        $linhas[] = '';
        $linhas[] = 'Alunos (identificados pelo número na lista):';

        foreach ($dados['alunos'] as $aluno) {
            $linhas[] = "- Nº {$aluno['numero']}: média ".($aluno['media'] ?? 'sem notas').', faltas '.$aluno['faltas']
                .($aluno['negativas'] ? ', negativas a '.implode(', ', $aluno['negativas']) : '')
                .($aluno['risco'] ? ", risco {$aluno['risco']}" : '');
        }

        return implode("\n", $linhas);
    }

    /**
     * Situação de um aluno (sem o nome): notas por disciplina e trimestre, faltas e tarefas por entregar.
     */
    public function aluno(Aluno $aluno): string
    {
        $matricula = $aluno->matriculaActual()->with(['turma', 'anoLectivo'])->first();

        if ($matricula === null) {
            return 'O aluno não tem matrícula activa no ano lectivo corrente.';
        }

        $boletim = $this->avaliacao->boletim($aluno, $matricula);
        $tdIds = collect($boletim['disciplinas'])->pluck('turma_disciplina_id');
        $faltas = $this->frequencia->faltasDoAluno($aluno->id, $tdIds);

        $linhas = ["Aluno da {$matricula->turma->classe}.ª classe (turma {$matricula->turma->nome}), ano lectivo {$matricula->anoLectivo->ano}.", '', 'Notas (MT por trimestre e MFD):'];

        foreach ($boletim['disciplinas'] as $disciplina) {
            $mts = collect($disciplina['trimestres'])->map(fn (array $t, int $n) => "T{$n}: ".($t['mt'] ?? '—'))->implode(', ');
            $falta = $faltas->get($disciplina['turma_disciplina_id']);
            $linhas[] = "- {$disciplina['disciplina']}: {$mts}; MFD ".($disciplina['mfd'] ?? '—').'; faltas '.(($falta['faltas'] ?? 0) + ($falta['faltas_justificadas'] ?? 0));
        }

        $linhas[] = 'Média global: '.($boletim['media_global'] ?? '—').'. Situação: '.($boletim['situacao'] ?? 'por apurar').'.';

        $pendentes = Tarefa::query()
            ->whereHas('aula', fn ($query) => $query->whereIn('turma_disciplina_id', $tdIds))
            ->whereDoesntHave('submissoes', fn ($query) => $query->where('aluno_id', $aluno->id))
            ->where('data_limite', '>=', now())
            ->with('aula.turmaDisciplina.disciplina')
            ->orderBy('data_limite')
            ->limit(10)
            ->get();

        if ($pendentes->isNotEmpty()) {
            $linhas[] = '';
            $linhas[] = 'Tarefas por entregar:';

            foreach ($pendentes as $tarefa) {
                $linhas[] = "- {$tarefa->aula->turmaDisciplina->disciplina->nome}: {$tarefa->titulo} (prazo {$tarefa->data_limite->format('d/m/Y')})";
            }
        }

        return implode("\n", $linhas);
    }

    /**
     * Visão da escola para a direcção: indicadores gerais e aproveitamento por turma.
     */
    public function escola(int $trimestre): string
    {
        $gestao = $this->painel->gestao();
        $linhas = [
            "Ano lectivo {$gestao['ano_lectivo']}: {$gestao['alunos_matriculados']} alunos matriculados, {$gestao['total_professores']} professores, {$gestao['total_turmas']} turmas, {$gestao['disciplinas_sem_professor']} disciplinas sem professor atribuído.",
            '',
            'Aproveitamento por turma ('.($trimestre >= 1 ? "{$trimestre}.º trimestre" : 'média anual').'):',
        ];

        $turmas = Turma::query()->whereHas('anoLectivo', fn ($query) => $query->where('activo', true))->orderBy('classe')->orderBy('nome')->get();

        foreach ($turmas as $turma) {
            $dados = $this->alertas->turma($turma, $trimestre);
            $disciplinas = collect($dados['disciplinas'])->filter(fn (array $d) => $d['avaliados'] > 0);
            $positivas = $disciplinas->sum('positivas');
            $avaliados = $disciplinas->sum('avaliados');
            $piores = $disciplinas->sortBy(fn (array $d) => $d['positivas'] / max(1, $d['avaliados']))->take(2)->pluck('disciplina')->implode(', ');
            $risco = collect($dados['alunos'])->where('risco', 'alto')->count();

            $linhas[] = "- {$turma->nome} ({$turma->classe}.ª): ".count($dados['alunos']).' alunos, '
                .($avaliados > 0 ? round($positivas / $avaliados * 100).'% de positivas' : 'sem notas')
                .", {$risco} em risco alto".($piores ? "; disciplinas mais fracas: {$piores}" : '');
        }

        return implode("\n", $linhas);
    }

    /**
     * Contexto geral do assistente, conforme o que o utilizador pode consultar.
     */
    public function paraUtilizador(User $user, ?Aluno $representado): string
    {
        if ($representado !== null) {
            return $this->aluno($representado);
        }

        if ($user->temPermissao('pedagogico.supervisionar', 'estatisticas.ver')) {
            return $this->escola(0);
        }

        if ($user->professor !== null) {
            return TurmaDisciplina::query()
                ->where('professor_id', $user->professor->id)
                ->whereHas('turma.anoLectivo', fn ($query) => $query->where('activo', true))
                ->with(['turma', 'disciplina'])
                ->get()
                ->map(fn (TurmaDisciplina $td) => "Lecciona {$td->disciplina->nome} na turma {$td->turma->nome} ({$td->turma->classe}.ª classe).")
                ->implode("\n");
        }

        return '';
    }
}
