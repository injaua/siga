<?php

namespace App\Modules\Grades\Services;

use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Grades\Enums\TipoNota;
use App\Modules\Grades\Models\Nota;
use App\Modules\Schools\Models\Configuracao;
use App\Modules\Students\Models\Aluno;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cálculos de classificação segundo o Regulamento Geral de Avaliação (2021).
 *
 * - MACS = média das ACS (as ACP entram como avaliações contínuas)  [Art. 33]
 * - MT   = (2 × MACS + AT) / 3                                    [Art. 34]
 * - MFD  = soma das MT / número de trimestres                      [Art. 35]
 * - Arredondamento às unidades (9,5 = 10; 9,4 = 9)                 [Art. 30.3]
 */
class AvaliacaoService
{
    public const NOTA_MINIMA_POSITIVA = 10;

    public const NOTA_MINIMA_TOLERADA = 8;

    public const TRIMESTRES = [1, 2, 3];

    /**
     * Trimestre aberto ao lançamento de notas (o trimestre actual da escola); os outros ficam
     * só para consulta.
     */
    public function trimestreActual(): int
    {
        return max(1, min(3, (int) Configuracao::valor('trimestre_actual')));
    }

    public function arredondar(?float $valor): ?int
    {
        return $valor === null ? null : (int) round($valor, 0, PHP_ROUND_HALF_UP);
    }

    /**
     * Classificação qualitativa (Art. 30): E, MB, B, S, NS.
     *
     * @return array{sigla: string, descricao: string}|null
     */
    public function classificacaoQualitativa(?float $valor): ?array
    {
        $nota = $this->arredondar($valor);

        return match (true) {
            $nota === null => null,
            $nota >= 19 => ['sigla' => 'E', 'descricao' => __('Excelente')],
            $nota >= 17 => ['sigla' => 'MB', 'descricao' => __('Muito Bom')],
            $nota >= 14 => ['sigla' => 'B', 'descricao' => __('Bom')],
            $nota >= 10 => ['sigla' => 'S', 'descricao' => __('Satisfatório')],
            default => ['sigla' => 'NS', 'descricao' => __('Não Satisfatório')],
        };
    }

    /**
     * Calcula a média trimestral de um aluno a partir das suas notas do trimestre.
     *
     * @param  Collection<int, Nota>  $notas
     * @return array{macs: float|null, at: float|null, mt: float|null, mt_arredondada: int|null}
     */
    public function mediaTrimestral(Collection $notas): array
    {
        $continuas = $notas
            ->filter(fn (Nota $nota) => in_array($nota->tipo, [TipoNota::Acs, TipoNota::Acp], true))
            ->pluck('valor');

        $avaliacaoTrimestral = $notas->first(fn (Nota $nota) => $nota->tipo === TipoNota::At)?->valor;

        $macs = $continuas->isEmpty() ? null : round($continuas->avg(), 2);

        $mt = match (true) {
            $macs !== null && $avaliacaoTrimestral !== null => round((2 * $macs + $avaliacaoTrimestral) / 3, 2),
            default => null,
        };

        return [
            'macs' => $macs,
            'at' => $avaliacaoTrimestral,
            'mt' => $mt,
            'mt_arredondada' => $this->arredondar($mt),
        ];
    }

    /**
     * Média de Frequência por Disciplina: média das MT disponíveis.
     *
     * @param  array<int, float|null>  $mediasTrimestrais
     */
    public function mediaFrequencia(array $mediasTrimestrais): ?float
    {
        $validas = array_filter($mediasTrimestrais, fn (?float $media) => $media !== null);

        if ($validas === []) {
            return null;
        }

        return round(array_sum($validas) / count($validas), 2);
    }

    /**
     * Pauta de uma turma/disciplina num trimestre: uma linha por aluno com as notas e a MT.
     *
     * @return list<array<string, mixed>>
     */
    public function pauta(TurmaDisciplina $turmaDisciplina, int $trimestre): array
    {
        $matriculas = $turmaDisciplina->turma->matriculasActivas()
            ->with('aluno.user')
            ->get()
            ->sortBy(fn (Matricula $matricula) => Str::ascii($matricula->aluno->user->name))
            ->values();

        $notasPorAluno = $turmaDisciplina->notas()
            ->where('trimestre', $trimestre)
            ->get()
            ->groupBy('aluno_id');

        return $matriculas->map(function (Matricula $matricula, int $indice) use ($notasPorAluno) {
            /** @var Collection<int, Nota> $notas */
            $notas = $notasPorAluno->get($matricula->aluno_id, collect());
            $media = $this->mediaTrimestral($notas);

            return [
                'numero' => $indice + 1,
                'aluno_id' => $matricula->aluno_id,
                'nome' => $matricula->aluno->user->name,
                'numero_matricula' => $matricula->aluno->numero_matricula,
                'sexo' => $matricula->aluno->sexo,
                'notas' => $notas->map(fn (Nota $nota) => [
                    'tipo' => $nota->tipo->value,
                    'numero' => $nota->numero,
                    'valor' => $nota->valor,
                ])->values()->all(),
                ...$media,
                'classificacao' => $this->classificacaoQualitativa($media['mt']),
            ];
        })->all();
    }

    /**
     * DEC da turma/disciplina: o ano inteiro numa só folha. Por aluno (por ordem alfabética), as
     * notas, a MACS, a AT e a MT de cada trimestre, e a média final (MFD).
     *
     * @return list<array<string, mixed>>
     */
    public function dec(TurmaDisciplina $turmaDisciplina): array
    {
        $matriculas = $turmaDisciplina->turma->matriculasActivas()
            ->with('aluno.user')
            ->get()
            ->sortBy(fn (Matricula $matricula) => Str::ascii($matricula->aluno->user->name))
            ->values();

        $notas = $turmaDisciplina->notas()->get()->groupBy(['aluno_id', 'trimestre']);

        return $matriculas->map(function (Matricula $matricula, int $indice) use ($notas) {
            $trimestres = [];

            foreach (self::TRIMESTRES as $trimestre) {
                /** @var Collection<int, Nota> $doTrimestre */
                $doTrimestre = collect($notas->get($matricula->aluno_id)?->get($trimestre) ?? []);
                $trimestres[$trimestre] = [
                    'notas' => $doTrimestre->map(fn (Nota $nota) => ['tipo' => $nota->tipo->value, 'numero' => $nota->numero, 'valor' => $nota->valor])->values()->all(),
                    ...$this->mediaTrimestral($doTrimestre),
                ];
            }

            $mfd = $this->mediaFrequencia(array_column($trimestres, 'mt'));

            return [
                'numero' => $indice + 1,
                'aluno_id' => $matricula->aluno_id,
                'nome' => $matricula->aluno->user->name,
                'numero_matricula' => $matricula->aluno->numero_matricula,
                'sexo' => $matricula->aluno->sexo,
                'trimestres' => $trimestres,
                'mfd' => $mfd,
                'mfd_arredondada' => $this->arredondar($mfd),
                'classificacao' => $this->classificacaoQualitativa($mfd),
            ];
        })->all();
    }

    /**
     * Grava em bloco as notas de vários trimestres (o DEC).
     *
     * @param  list<array{aluno_id: int, trimestre: int, tipo: string, numero: int, valor: float|int|string|null}>  $lancamentos
     */
    public function lancarNotasDec(TurmaDisciplina $turmaDisciplina, array $lancamentos): void
    {
        DB::transaction(function () use ($turmaDisciplina, $lancamentos) {
            foreach (collect($lancamentos)->groupBy('trimestre') as $trimestre => $doTrimestre) {
                $this->lancarNotas($turmaDisciplina, (int) $trimestre, $doTrimestre->all());
            }
        });
    }

    /**
     * Grava em bloco as notas de um trimestre. Valores nulos apagam a nota.
     *
     * @param  list<array{aluno_id: int, tipo: string, numero: int, valor: float|int|string|null}>  $lancamentos
     */
    public function lancarNotas(TurmaDisciplina $turmaDisciplina, int $trimestre, array $lancamentos): void
    {
        DB::transaction(function () use ($turmaDisciplina, $trimestre, $lancamentos) {
            foreach ($lancamentos as $lancamento) {
                $chave = [
                    'aluno_id' => $lancamento['aluno_id'],
                    'turma_disciplina_id' => $turmaDisciplina->id,
                    'trimestre' => $trimestre,
                    'tipo' => $lancamento['tipo'],
                    'numero' => $lancamento['numero'],
                ];

                if ($lancamento['valor'] === null || $lancamento['valor'] === '') {
                    Nota::query()->where($chave)->delete();

                    continue;
                }

                Nota::query()->updateOrCreate($chave, ['valor' => $lancamento['valor']]);
            }
        });
    }

    /**
     * Boletim do aluno na matrícula indicada: MT por trimestre, MFD e situação por disciplina.
     *
     * @return array{disciplinas: list<array<string, mixed>>, media_global: float|null, media_global_arredondada: int|null, situacao: string|null}
     */
    public function boletim(Aluno $aluno, Matricula $matricula): array
    {
        $turmaDisciplinas = TurmaDisciplina::query()
            ->where('turma_id', $matricula->turma_id)
            ->with(['disciplina', 'professor.user'])
            ->get()
            ->sortBy('disciplina.nome');

        $notas = Nota::query()
            ->where('aluno_id', $aluno->id)
            ->whereIn('turma_disciplina_id', $turmaDisciplinas->pluck('id'))
            ->get()
            ->groupBy(['turma_disciplina_id', 'trimestre']);

        $disciplinas = $turmaDisciplinas->map(function (TurmaDisciplina $turmaDisciplina) use ($notas) {
            $trimestres = [];

            foreach (self::TRIMESTRES as $trimestre) {
                $notasTrimestre = collect($notas->get($turmaDisciplina->id)?->get($trimestre) ?? []);
                $trimestres[$trimestre] = [
                    ...$this->mediaTrimestral($notasTrimestre),
                    'notas' => $notasTrimestre->map(fn (Nota $nota) => [
                        'tipo' => $nota->tipo->value,
                        'numero' => $nota->numero,
                        'valor' => $nota->valor,
                    ])->values()->all(),
                ];
            }

            $mfd = $this->mediaFrequencia(array_column($trimestres, 'mt'));

            return [
                'turma_disciplina_id' => $turmaDisciplina->id,
                'disciplina' => $turmaDisciplina->disciplina->nome,
                'professor' => $turmaDisciplina->professor?->user->name,
                'trimestres' => $trimestres,
                'mfd' => $mfd,
                'mfd_arredondada' => $this->arredondar($mfd),
                'classificacao' => $this->classificacaoQualitativa($mfd),
            ];
        })->values()->all();

        $finais = array_values(array_filter(array_column($disciplinas, 'mfd_arredondada'), fn (?int $nota) => $nota !== null));
        $mediaGlobal = $finais === [] ? null : round(array_sum($finais) / count($finais), 2);

        return [
            'disciplinas' => $disciplinas,
            'media_global' => $mediaGlobal,
            'media_global_arredondada' => $this->arredondar($mediaGlobal),
            'situacao' => $this->situacaoTransicao($matricula->turma->classe, $disciplinas, $mediaGlobal),
        ];
    }

    /**
     * Média global e situação de todos os alunos activos de uma turma, com as mesmas regras do
     * boletim mas com as notas da turma lidas de uma vez (para mapas e quadros da escola inteira).
     *
     * @return array<int, array{media_global: float|null, media_global_arredondada: int|null, situacao: string|null}>
     */
    public function situacoesDaTurma(Turma $turma): array
    {
        $turmaDisciplinas = $turma->turmaDisciplinas()->with('disciplina')->get()->sortBy('disciplina.nome');
        $alunoIds = $turma->matriculasActivas()->pluck('aluno_id')->all();
        $notas = Nota::query()->whereIn('turma_disciplina_id', $turmaDisciplinas->modelKeys() ?: [0])->whereIn('aluno_id', $alunoIds ?: [0])
            ->get()->groupBy(['aluno_id', 'turma_disciplina_id', 'trimestre']);
        $resultado = [];

        foreach ($alunoIds as $alunoId) {
            $disciplinas = $turmaDisciplinas->map(function (TurmaDisciplina $td) use ($notas, $alunoId) {
                $mts = array_map(fn (int $t) => $this->mediaTrimestral(collect($notas->get($alunoId)?->get($td->id)?->get($t) ?? []))['mt'], self::TRIMESTRES);
                $mfd = $this->mediaFrequencia($mts);

                return ['disciplina' => $td->disciplina->nome, 'mfd' => $mfd, 'mfd_arredondada' => $this->arredondar($mfd)];
            })->values()->all();

            $finais = array_values(array_filter(array_column($disciplinas, 'mfd_arredondada'), fn (?int $nota) => $nota !== null));
            $mediaGlobal = $finais === [] ? null : round(array_sum($finais) / count($finais), 2);

            $resultado[$alunoId] = [
                'media_global' => $mediaGlobal,
                'media_global_arredondada' => $this->arredondar($mediaGlobal),
                'situacao' => $this->situacaoTransicao($turma->classe, $disciplinas, $mediaGlobal),
            ];
        }

        return $resultado;
    }

    /**
     * Situação de transição (Art. 77 e 78). Só é determinada quando todas as disciplinas têm MFD.
     *
     * @param  list<array<string, mixed>>  $disciplinas
     */
    public function situacaoTransicao(int $classe, array $disciplinas, ?float $mediaGlobal): ?string
    {
        if ($disciplinas === [] || $mediaGlobal === null) {
            return null;
        }

        foreach ($disciplinas as $disciplina) {
            if ($disciplina['mfd_arredondada'] === null) {
                return null;
            }
        }

        $negativas = array_filter($disciplinas, fn (array $d) => $d['mfd_arredondada'] < self::NOTA_MINIMA_POSITIVA);
        $abaixoDoTolerado = array_filter($disciplinas, fn (array $d) => $d['mfd_arredondada'] < self::NOTA_MINIMA_TOLERADA);

        if ($classe <= 9) {
            if ($this->arredondar($mediaGlobal) < self::NOTA_MINIMA_POSITIVA) {
                return 'Não Transita';
            }

            if ($negativas === []) {
                return 'Transita';
            }

            $nucleares = array_filter($negativas, fn (array $d) => Str::contains(Str::lower(Str::ascii($d['disciplina'])), ['portugues', 'matematica']));

            return count($negativas) <= 2 && $abaixoDoTolerado === [] && $nucleares === []
                ? 'Transita'
                : 'Não Transita';
        }

        if ($negativas === []) {
            return 'Transita';
        }

        return $classe === 11 && count($negativas) <= 2 && $abaixoDoTolerado === []
            ? 'Transita'
            : 'Não Transita';
    }
}
