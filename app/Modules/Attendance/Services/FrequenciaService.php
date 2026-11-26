<?php

namespace App\Modules\Attendance\Services;

use App\Modules\Academic\Models\Aula;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Attendance\Enums\EstadoPresenca;
use App\Modules\Attendance\Models\Presenca;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FrequenciaService
{
    /**
     * Folha de presenças de uma aula: todos os alunos activos da turma com o estado registado.
     *
     * @return list<array{aluno_id: int, nome: string, numero_matricula: string, status: string|null, observacao: string|null}>
     */
    public function folhaDePresencas(Aula $aula): array
    {
        $presencas = $aula->presencas()->get()->keyBy('aluno_id');

        return $aula->turmaDisciplina->turma->matriculasActivas()
            ->with('aluno.user')
            ->get()
            ->sortBy(fn (Matricula $matricula) => Str::ascii($matricula->aluno->user->name))
            ->map(fn (Matricula $matricula) => [
                'aluno_id' => $matricula->aluno_id,
                'nome' => $matricula->aluno->user->name,
                'numero_matricula' => $matricula->aluno->numero_matricula,
                'status' => $presencas->get($matricula->aluno_id)?->status->value,
                'observacao' => $presencas->get($matricula->aluno_id)?->observacao,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  list<array{aluno_id: int, status: string, observacao?: string|null}>  $registos
     */
    public function registarPresencas(Aula $aula, array $registos): void
    {
        DB::transaction(function () use ($aula, $registos) {
            foreach ($registos as $registo) {
                Presenca::query()->updateOrCreate(
                    ['aula_id' => $aula->id, 'aluno_id' => $registo['aluno_id']],
                    ['status' => $registo['status'], 'observacao' => $registo['observacao'] ?? null],
                );
            }
        });
    }

    /**
     * Mapa de frequência de uma turma/disciplina: contagem por aluno.
     *
     * @return array{total_aulas: int, alunos: list<array<string, mixed>>}
     */
    public function mapaFrequencia(TurmaDisciplina $turmaDisciplina): array
    {
        $aulaIds = $turmaDisciplina->aulas()->pluck('id');

        $contagens = Presenca::query()
            ->whereIn('aula_id', $aulaIds)
            ->select('aluno_id', 'status', DB::raw('count(*) as total'))
            ->groupBy('aluno_id', 'status')
            ->get()
            ->groupBy('aluno_id');

        $alunos = $turmaDisciplina->turma->matriculasActivas()
            ->with('aluno.user')
            ->get()
            ->sortBy(fn (Matricula $matricula) => Str::ascii($matricula->aluno->user->name))
            ->map(function (Matricula $matricula) use ($contagens) {
                return [
                    'aluno_id' => $matricula->aluno_id,
                    'nome' => $matricula->aluno->user->name,
                    'numero_matricula' => $matricula->aluno->numero_matricula,
                    ...$this->resumir($contagens->get($matricula->aluno_id, collect())),
                ];
            })
            ->values()
            ->all();

        return ['total_aulas' => $aulaIds->count(), 'alunos' => $alunos];
    }

    /**
     * Totais de presenças/faltas de um aluno por turma/disciplina.
     *
     * @param  Collection<int, int>  $turmaDisciplinaIds
     * @return Collection<int, array<string, int|float|null>>
     */
    public function faltasDoAluno(int $alunoId, Collection $turmaDisciplinaIds): Collection
    {
        return Presenca::query()
            ->join('aulas', 'aulas.id', '=', 'presencas.aula_id')
            ->where('presencas.aluno_id', $alunoId)
            ->whereIn('aulas.turma_disciplina_id', $turmaDisciplinaIds)
            ->select('aulas.turma_disciplina_id', 'presencas.status', DB::raw('count(*) as total'))
            ->groupBy('aulas.turma_disciplina_id', 'presencas.status')
            ->get()
            ->groupBy('turma_disciplina_id')
            ->map(fn (Collection $linhas) => $this->resumir($linhas));
    }

    /**
     * @param  Collection<int, mixed>  $linhas  linhas com "status" e "total"
     * @return array{presencas: int, atrasos: int, faltas: int, faltas_justificadas: int, registos: int, taxa_presenca: float|null}
     */
    private function resumir(Collection $linhas): array
    {
        $porEstado = $linhas->mapWithKeys(fn ($linha) => [
            ($linha->status instanceof EstadoPresenca ? $linha->status->value : $linha->status) => (int) $linha->total,
        ]);

        $presencas = $porEstado->get(EstadoPresenca::Presente->value, 0);
        $atrasos = $porEstado->get(EstadoPresenca::Atraso->value, 0);
        $faltas = $porEstado->get(EstadoPresenca::Falta->value, 0);
        $justificadas = $porEstado->get(EstadoPresenca::FaltaJustificada->value, 0);
        $registos = $presencas + $atrasos + $faltas + $justificadas;

        return [
            'presencas' => $presencas,
            'atrasos' => $atrasos,
            'faltas' => $faltas,
            'faltas_justificadas' => $justificadas,
            'registos' => $registos,
            'taxa_presenca' => $registos === 0 ? null : round(($presencas + $atrasos) / $registos * 100, 1),
        ];
    }
}
