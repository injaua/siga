<?php

namespace App\Modules\AI\Services;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Turma;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Attendance\Enums\EstadoPresenca;
use App\Modules\Attendance\Models\Presenca;
use App\Modules\Grades\Models\Nota;
use App\Modules\Grades\Services\AvaliacaoService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Indicadores de risco de cada aluno, calculados a partir das notas e das faltas (sem IA):
 * servem de alerta imediato e de base para a análise feita pela IA.
 */
class AlertasAprendizagemService
{
    /**
     * A partir de quantas negativas (MT < 10) o risco é alto.
     */
    public const NEGATIVAS_RISCO_ALTO = 3;

    public const FALTAS_RISCO_MEDIO = 10;

    public const FALTAS_RISCO_ALTO = 20;

    public function __construct(
        private readonly AvaliacaoService $avaliacao,
    ) {}

    /**
     * Situação de cada aluno da turma no trimestre (0 = média de frequência, MFD).
     *
     * @return array{turma: string, classe: int, disciplinas: list<array{disciplina: string, media: float|null, positivas: int, avaliados: int}>, alunos: list<array{numero: int, aluno_id: int, nome: string, media: float|null, negativas: list<string>, faltas: int, risco: string|null}>}
     */
    public function turma(Turma $turma, int $trimestre): array
    {
        $turmaDisciplinas = $turma->turmaDisciplinas()->with('disciplina')->get()->sortBy('disciplina.nome');
        $ids = $turmaDisciplinas->modelKeys();

        // Tudo de uma vez por turma (alunos, notas e faltas), em vez de disciplina a disciplina.
        $matriculas = $turma->matriculasActivas()->with('aluno.user:id,name')->get();
        $alunoIds = $matriculas->pluck('aluno_id')->all();
        $trimestres = $trimestre >= 1 && $trimestre <= 3 ? [$trimestre] : AvaliacaoService::TRIMESTRES;
        $notas = Nota::query()->whereIn('turma_disciplina_id', $ids ?: [0])->whereIn('trimestre', $trimestres)->whereIn('aluno_id', $alunoIds ?: [0])
            ->get()->groupBy(['turma_disciplina_id', 'aluno_id', 'trimestre']);
        $faltas = Presenca::query()->join('aulas', 'aulas.id', '=', 'presencas.aula_id')
            ->whereIn('aulas.turma_disciplina_id', $ids ?: [0])->where('presencas.status', EstadoPresenca::Falta->value)
            ->selectRaw('presencas.aluno_id, count(*) as total')->groupBy('presencas.aluno_id')->pluck('total', 'presencas.aluno_id');

        $alunos = $matriculas->mapWithKeys(fn (Matricula $matricula) => [$matricula->aluno_id => [
            'aluno_id' => $matricula->aluno_id, 'nome' => $matricula->aluno->user->name, 'notas' => [], 'negativas' => [],
            'faltas' => (int) ($faltas[$matricula->aluno_id] ?? 0),
        ]])->all();
        $disciplinas = [];

        foreach ($turmaDisciplinas as $turmaDisciplina) {
            $nome = $turmaDisciplina->disciplina->nome;
            $avaliadas = [];

            foreach ($alunoIds as $alunoId) {
                // Nota do aluno: MT do trimestre ou, com trimestre 0, a média das MT disponíveis.
                $mts = array_map(fn (int $t) => $this->avaliacao->mediaTrimestral(collect($notas->get($turmaDisciplina->id)?->get($alunoId)?->get($t) ?? []))['mt'], $trimestres);
                $nota = $this->avaliacao->mediaFrequencia($mts);

                if ($nota === null) {
                    continue;
                }

                $avaliadas[] = $nota;
                $alunos[$alunoId]['notas'][] = $nota;

                if ($nota < AvaliacaoService::NOTA_MINIMA_POSITIVA) {
                    $alunos[$alunoId]['negativas'][] = $nome;
                }
            }

            $disciplinas[] = [
                'disciplina' => $nome,
                'media' => $avaliadas === [] ? null : round(array_sum($avaliadas) / count($avaliadas), 1),
                'positivas' => count(array_filter($avaliadas, fn (float $nota) => $nota >= AvaliacaoService::NOTA_MINIMA_POSITIVA)),
                'avaliados' => count($avaliadas),
            ];
        }

        $lista = collect($alunos)->sortBy(fn (array $aluno) => Str::ascii($aluno['nome']))->values()
            ->map(fn (array $aluno, int $indice) => [
                'numero' => $indice + 1,
                'aluno_id' => $aluno['aluno_id'],
                'nome' => $aluno['nome'],
                'media' => $aluno['notas'] === [] ? null : round(array_sum($aluno['notas']) / count($aluno['notas']), 1),
                'negativas' => $aluno['negativas'],
                'faltas' => $aluno['faltas'],
                'risco' => $this->risco(count($aluno['negativas']), $aluno['faltas']),
            ])->all();

        return ['turma' => $turma->nome, 'classe' => $turma->classe, 'disciplinas' => $disciplinas, 'alunos' => $lista];
    }

    /**
     * Alunos em risco nas turmas indicadas (por omissão, todas as do ano lectivo corrente).
     *
     * @param  Collection<int, Turma>|null  $turmas
     * @return list<array<string, mixed>>
     */
    public function emRisco(int $trimestre, ?Collection $turmas = null): array
    {
        $turmas ??= Turma::query()->where('ano_lectivo_id', AnoLectivo::corrente()?->id ?? 0)->orderBy('classe')->orderBy('nome')->get();

        return $turmas->flatMap(fn (Turma $turma) => collect($this->turma($turma, $trimestre)['alunos'])
            ->whereNotNull('risco')
            ->map(fn (array $aluno) => [...$aluno, 'turma_id' => $turma->id, 'turma' => $turma->nome]))
            ->sortBy(fn (array $aluno) => [$aluno['risco'] === 'alto' ? 0 : 1, -count($aluno['negativas'])])
            ->values()
            ->all();
    }

    public function risco(int $negativas, int $faltas): ?string
    {
        if ($negativas >= self::NEGATIVAS_RISCO_ALTO || $faltas >= self::FALTAS_RISCO_ALTO) {
            return 'alto';
        }

        if ($negativas > 0 || $faltas >= self::FALTAS_RISCO_MEDIO) {
            return 'medio';
        }

        return null;
    }
}
