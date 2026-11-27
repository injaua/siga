<?php

namespace App\Modules\Timetables\Services;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Schools\Models\Configuracao;
use App\Modules\Timetables\Enums\Turno;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Levantamento da carga horária lectiva (inspirado nos Mapas 1.3 e 2.3 do SDEJT):
 * por docente (tempos lectivos, horas extraordinárias ou em falta) e por disciplina
 * (turmas, carga semanal e docentes, separando Curso Diurno e Curso Nocturno).
 */
class CargaHorariaService
{
    /**
     * @return array<string, mixed>
     */
    public function levantamento(AnoLectivo $ano, ?callable $filtro = null): array
    {
        $obrigatoria = (int) Configuracao::valor('carga_lectiva_obrigatoria');

        $turmaDisciplinas = TurmaDisciplina::query()
            ->whereHas('turma', fn ($query) => $query->where('ano_lectivo_id', $ano->id))
            ->with(['turma', 'disciplina', 'professor.user'])
            ->withCount('horarios')
            ->when($filtro !== null, fn ($query) => $filtro($query))
            ->get();

        return [
            'ano_lectivo' => $ano->ano,
            'carga_lectiva_obrigatoria' => $obrigatoria,
            'docentes' => $this->porDocente($turmaDisciplinas, $obrigatoria),
            'disciplinas' => $this->porDisciplina($turmaDisciplinas),
            'alertas' => [
                'sem_professor' => $turmaDisciplinas->whereNull('professor_id')->count(),
                'sem_carga' => $turmaDisciplinas->whereNull('carga_horaria')->count(),
                'tempos_por_alocar' => $turmaDisciplinas->sum(fn (TurmaDisciplina $td) => max(0, ($td->carga_horaria ?? 0) - $td->horarios_count)),
            ],
        ];
    }

    /**
     * @param  Collection<int, TurmaDisciplina>  $turmaDisciplinas
     * @return Collection<int, array<string, mixed>>
     */
    private function porDocente(Collection $turmaDisciplinas, int $obrigatoria): Collection
    {
        return $turmaDisciplinas
            ->whereNotNull('professor_id')
            ->groupBy('professor_id')
            ->map(function (Collection $linhas) use ($obrigatoria) {
                $professor = $linhas->first()->professor;
                $total = $linhas->sum('carga_horaria');
                $diurno = $linhas->filter(fn (TurmaDisciplina $td) => ! $this->isNocturno($td))->sum('carga_horaria');

                return [
                    'professor_id' => $professor->id,
                    'nome' => $professor->user->name,
                    'especialidade' => $professor->especialidade,
                    'disciplinas' => $linhas->pluck('disciplina.nome')->unique()->sort()->values(),
                    'turmas' => $linhas
                        ->sortBy([['turma.classe', 'asc'], ['turma.nome', 'asc']])
                        ->map(fn (TurmaDisciplina $td) => [
                            'turma' => $td->turma->nome,
                            'classe' => $td->turma->classe,
                            'turno' => $td->turma->turno,
                            'disciplina' => $td->disciplina->nome,
                            'carga_horaria' => $td->carga_horaria,
                            'tempos_alocados' => $td->horarios_count,
                        ])
                        ->values(),
                    'tempos_diurno' => $diurno,
                    'tempos_nocturno' => $total - $diurno,
                    'total_tempos' => $total,
                    'tempos_alocados' => $linhas->sum('horarios_count'),
                    'horas_extra' => max(0, $total - $obrigatoria),
                    'tempos_em_falta' => max(0, $obrigatoria - $total),
                ];
            })
            ->sortBy(fn (array $docente) => Str::ascii($docente['nome']))
            ->values();
    }

    /**
     * @param  Collection<int, TurmaDisciplina>  $turmaDisciplinas
     * @return Collection<int, array<string, mixed>>
     */
    private function porDisciplina(Collection $turmaDisciplinas): Collection
    {
        return $turmaDisciplinas
            ->groupBy('disciplina_id')
            ->map(function (Collection $linhas) {
                $resumo = fn (Collection $grupo) => [
                    'turmas' => $grupo->count(),
                    'carga_semanal' => $grupo->sum('carga_horaria'),
                    'docentes' => $grupo->pluck('professor_id')->filter()->unique()->count(),
                    'sem_professor' => $grupo->whereNull('professor_id')->count(),
                ];

                [$nocturno, $diurno] = $linhas->partition(fn (TurmaDisciplina $td) => $this->isNocturno($td));

                return [
                    'disciplina_id' => $linhas->first()->disciplina_id,
                    'disciplina' => $linhas->first()->disciplina->nome,
                    'diurno' => $resumo($diurno),
                    'nocturno' => $resumo($nocturno),
                    'total' => $resumo($linhas),
                ];
            })
            ->sortBy(fn (array $linha) => Str::ascii($linha['disciplina']))
            ->values();
    }

    private function isNocturno(TurmaDisciplina $turmaDisciplina): bool
    {
        return Turno::tryFrom((string) $turmaDisciplina->turma->turno)?->isNocturno() ?? false;
    }
}
