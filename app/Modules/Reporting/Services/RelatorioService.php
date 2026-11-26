<?php

namespace App\Modules\Reporting\Services;

use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Attendance\Services\FrequenciaService;
use App\Modules\Grades\Services\AvaliacaoService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Relatórios por turma: lista nominal, desempenho (mapa de aproveitamento) e frequência.
 * Calcula os dados; o RelatorioController apenas os devolve.
 */
class RelatorioService
{
    public function __construct(
        private readonly AvaliacaoService $avaliacao,
        private readonly FrequenciaService $frequencia,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function listaNominal(Turma $turma): array
    {
        $turma->load('anoLectivo');

        $alunos = $turma->matriculasActivas()
            ->with('aluno.user')
            ->get()
            ->sortBy(fn (Matricula $matricula) => Str::ascii($matricula->aluno->user->name))
            ->values()
            ->map(fn (Matricula $matricula, int $indice) => [
                'numero' => $indice + 1,
                'numero_matricula' => $matricula->aluno->numero_matricula,
                'nome' => $matricula->aluno->user->name,
                'sexo' => $matricula->aluno->sexo,
                'data_nascimento' => $matricula->aluno->data_nascimento?->toDateString(),
                'idade' => $matricula->aluno->data_nascimento?->age,
                'encarregado_nome' => $matricula->aluno->encarregado_nome,
                'encarregado_contacto' => $matricula->aluno->encarregado_contacto,
            ]);

        return [
            'turma' => $turma->nome,
            'classe' => $turma->classe,
            'ano_lectivo' => $turma->anoLectivo->ano,
            'total' => $alunos->count(),
            'homens' => $alunos->where('sexo', 'M')->count(),
            'mulheres' => $alunos->where('sexo', 'F')->count(),
            'alunos' => $alunos,
        ];
    }

    /**
     * Matriz aluno × disciplina com a MT do trimestre (ou MFD quando trimestre = 0)
     * e o aproveitamento por disciplina (percentagem de positivas, total e por sexo).
     *
     * @return array<string, mixed>
     */
    public function desempenho(Turma $turma, int $trimestre): array
    {
        $turma->load('anoLectivo');

        $turmaDisciplinas = $this->disciplinasDaTurma($turma);

        $alunos = [];
        $disciplinas = [];

        foreach ($turmaDisciplinas as $turmaDisciplina) {
            $notasPorAluno = $this->notasFinais($turmaDisciplina, $trimestre);

            $estatistica = ['avaliados' => 0, 'positivos' => 0, 'avaliados_f' => 0, 'positivos_f' => 0];

            foreach ($notasPorAluno as $linha) {
                $alunos[$linha['aluno_id']] ??= [
                    'aluno_id' => $linha['aluno_id'],
                    'nome' => $linha['nome'],
                    'numero_matricula' => $linha['numero_matricula'],
                    'sexo' => $linha['sexo'],
                    'notas' => [],
                ];
                $alunos[$linha['aluno_id']]['notas'][$turmaDisciplina->id] = $linha['nota'];

                if ($linha['nota'] !== null) {
                    $positivo = $linha['nota'] >= AvaliacaoService::NOTA_MINIMA_POSITIVA;
                    $estatistica['avaliados']++;
                    $estatistica['positivos'] += (int) $positivo;

                    if ($linha['sexo'] === 'F') {
                        $estatistica['avaliados_f']++;
                        $estatistica['positivos_f'] += (int) $positivo;
                    }
                }
            }

            $disciplinas[] = [
                'turma_disciplina_id' => $turmaDisciplina->id,
                'disciplina' => $turmaDisciplina->disciplina->nome,
                ...$estatistica,
                'aproveitamento' => $estatistica['avaliados'] > 0
                    ? round($estatistica['positivos'] / $estatistica['avaliados'] * 100, 1)
                    : null,
            ];
        }

        $alunos = collect($alunos)
            ->map(function (array $aluno) {
                $validas = array_filter($aluno['notas'], fn (?int $nota) => $nota !== null);
                $aluno['media'] = $validas === [] ? null : round(array_sum($validas) / count($validas), 1);
                $aluno['negativas'] = count(array_filter($validas, fn (int $nota) => $nota < AvaliacaoService::NOTA_MINIMA_POSITIVA));

                return $aluno;
            })
            ->sortBy(fn (array $aluno) => Str::ascii($aluno['nome']))
            ->values();

        return [
            'turma' => $turma->nome,
            'classe' => $turma->classe,
            'ano_lectivo' => $turma->anoLectivo->ano,
            'trimestre' => $trimestre,
            'disciplinas' => $disciplinas,
            'alunos' => $alunos,
        ];
    }

    /**
     * Faltas de cada aluno por disciplina (as justificadas contam também em separado).
     *
     * @return array<string, mixed>
     */
    public function frequencia(Turma $turma): array
    {
        $turma->load('anoLectivo');

        $disciplinas = $this->disciplinasDaTurma($turma);
        $alunos = [];

        foreach ($disciplinas as $turmaDisciplina) {
            $mapa = $this->frequencia->mapaFrequencia($turmaDisciplina);

            foreach ($mapa['alunos'] as $linha) {
                $alunos[$linha['aluno_id']] ??= [
                    'aluno_id' => $linha['aluno_id'],
                    'nome' => $linha['nome'],
                    'numero_matricula' => $linha['numero_matricula'],
                    'faltas' => [],
                    'total_faltas' => 0,
                    'total_justificadas' => 0,
                ];
                $alunos[$linha['aluno_id']]['faltas'][$turmaDisciplina->id] = $linha['faltas'] + $linha['faltas_justificadas'];
                $alunos[$linha['aluno_id']]['total_faltas'] += $linha['faltas'] + $linha['faltas_justificadas'];
                $alunos[$linha['aluno_id']]['total_justificadas'] += $linha['faltas_justificadas'];
            }
        }

        return [
            'turma' => $turma->nome,
            'classe' => $turma->classe,
            'ano_lectivo' => $turma->anoLectivo->ano,
            'disciplinas' => $disciplinas->map(fn (TurmaDisciplina $td) => [
                'turma_disciplina_id' => $td->id,
                'disciplina' => $td->disciplina->nome,
            ]),
            'alunos' => collect($alunos)->sortBy(fn (array $aluno) => Str::ascii($aluno['nome']))->values(),
        ];
    }

    /**
     * Disciplinas da turma ordenadas por nome, partilhando a instância da turma já carregada.
     *
     * @return Collection<int, TurmaDisciplina>
     */
    private function disciplinasDaTurma(Turma $turma): Collection
    {
        return $turma->turmaDisciplinas()
            ->with('disciplina')
            ->get()
            ->each(fn (TurmaDisciplina $turmaDisciplina) => $turmaDisciplina->setRelation('turma', $turma))
            ->sortBy('disciplina.nome')
            ->values();
    }

    /**
     * Nota arredondada de cada aluno: MT do trimestre pedido ou MFD (trimestre = 0).
     *
     * @return list<array{aluno_id: int, nome: string, numero_matricula: string, sexo: string|null, nota: int|null}>
     */
    private function notasFinais(TurmaDisciplina $turmaDisciplina, int $trimestre): array
    {
        $trimestres = $trimestre >= 1 && $trimestre <= 3 ? [$trimestre] : AvaliacaoService::TRIMESTRES;
        $linhas = [];

        foreach ($trimestres as $t) {
            foreach ($this->avaliacao->pauta($turmaDisciplina, $t) as $linha) {
                $linhas[$linha['aluno_id']] ??= [
                    'aluno_id' => $linha['aluno_id'],
                    'nome' => $linha['nome'],
                    'numero_matricula' => $linha['numero_matricula'],
                    'sexo' => $linha['sexo'],
                    'mts' => [],
                ];
                $linhas[$linha['aluno_id']]['mts'][] = $linha['mt'];
            }
        }

        return array_values(array_map(function (array $linha) {
            $nota = $this->avaliacao->arredondar($this->avaliacao->mediaFrequencia($linha['mts']));
            unset($linha['mts']);

            return [...$linha, 'nota' => $nota];
        }, $linhas));
    }
}
