<?php

namespace App\Modules\Reporting\Services;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Grades\Services\AvaliacaoService;
use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\Teachers\Models\Professor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Mapas estatísticos da escola no formato habitual dos levantamentos escolares: efectivos por
 * classe e sexo (HM/M), por idade, repetentes e turmas (levantamento de 3 de Março) e o mapa de
 * aproveitamento do fim do ano (avaliados, aprovados, reprovados, desistentes, transferidos).
 *
 * Os mapas seguem os campos usuais; o modelo oficial de cada direcção pode pedir ajustes.
 */
class EstatisticaOficialService
{
    public function __construct(private readonly AvaliacaoService $avaliacoes) {}

    /**
     * @return array<string, mixed>
     */
    public function efectivos(AnoLectivo $ano): array
    {
        $dataReferencia = Carbon::create($ano->ano, 3, 3);
        $matriculas = $this->matriculas($ano)->filter(fn (Matricula $m) => $m->estado === EstadoMatricula::Activa);
        $anteriores = Matricula::query()->whereHas('anoLectivo', fn ($query) => $query->where('ano', '<', $ano->ano))->with('turma:id,classe')->get()
            ->groupBy('aluno_id')->map(fn (Collection $grupo) => $grupo->pluck('turma.classe')->all());

        $porClasse = $matriculas->groupBy(fn (Matricula $m) => $m->turma->classe)->sortKeys()->map(function (Collection $grupo, int $classe) use ($anteriores) {
            $repetentes = $grupo->filter(fn (Matricula $m) => in_array($classe, $anteriores->get($m->aluno_id, []), true));

            return [
                'classe' => $classe,
                'turmas' => $grupo->pluck('turma_id')->unique()->count(),
                'hm' => $grupo->count(),
                'm' => $grupo->where('aluno.sexo', 'F')->count(),
                'repetentes_hm' => $repetentes->count(),
                'repetentes_m' => $repetentes->where('aluno.sexo', 'F')->count(),
            ];
        })->values();

        $idades = $matriculas->map(fn (Matricula $m) => $m->aluno->data_nascimento ? (int) $m->aluno->data_nascimento->diffInYears($dataReferencia) : null);
        $faixas = collect(range(min(array_filter($idades->all()) ?: [6]), max(array_filter($idades->all()) ?: [6])));

        $porIdade = $matriculas->groupBy(fn (Matricula $m) => $m->turma->classe)->sortKeys()->map(function (Collection $grupo, int $classe) use ($dataReferencia, $faixas) {
            $contagem = $grupo->countBy(fn (Matricula $m) => $m->aluno->data_nascimento ? (int) $m->aluno->data_nascimento->diffInYears($dataReferencia) : 'sem_data');

            return ['classe' => $classe] + $faixas->mapWithKeys(fn (int $idade) => [$idade => $contagem[$idade] ?? 0])->all() + ['sem_data' => $contagem['sem_data'] ?? 0];
        })->values();

        $professores = Professor::query()->count();
        $professorasM = Funcionario::query()->whereNotNull('professor_id')->where('sexo', 'F')->count();

        return [
            'ano' => $ano->ano,
            'data_referencia' => $dataReferencia->toDateString(),
            'por_classe' => $porClasse,
            'totais' => [
                'turmas' => $porClasse->sum('turmas'), 'hm' => $porClasse->sum('hm'), 'm' => $porClasse->sum('m'),
                'repetentes_hm' => $porClasse->sum('repetentes_hm'), 'repetentes_m' => $porClasse->sum('repetentes_m'),
            ],
            'idades' => $faixas->map(fn (int $idade) => (string) $idade)->all(),
            'por_idade' => $porIdade,
            'professores' => ['hm' => $professores, 'm' => $professorasM],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function aproveitamento(AnoLectivo $ano): array
    {
        $linhas = $this->matriculas($ano)->groupBy(fn (Matricula $m) => $m->turma->classe)->sortKeys()->map(function (Collection $grupo, int $classe) {
            $activas = $grupo->filter(fn (Matricula $m) => $m->estado === EstadoMatricula::Activa);
            // Situações calculadas turma a turma (as notas de cada turma lidas de uma vez).
            $porTurma = $activas->pluck('turma')->unique('id')->mapWithKeys(fn ($turma) => [$turma->id => $this->avaliacoes->situacoesDaTurma($turma)]);
            $situacoes = $activas->map(fn (Matricula $m) => ['sexo' => $m->aluno->sexo, 'situacao' => $porTurma[$m->turma_id][$m->aluno_id]['situacao'] ?? null]);
            $aprovados = $situacoes->where('situacao', 'Transita');
            $reprovados = $situacoes->where('situacao', 'Não Transita');
            $avaliados = $aprovados->count() + $reprovados->count();

            return [
                'classe' => $classe,
                'matriculados_hm' => $grupo->count(),
                'matriculados_m' => $grupo->where('aluno.sexo', 'F')->count(),
                'desistentes' => $grupo->filter(fn (Matricula $m) => $m->estado === EstadoMatricula::Desistente)->count(),
                'transferidos' => $grupo->filter(fn (Matricula $m) => $m->estado === EstadoMatricula::Transferida)->count(),
                'avaliados_hm' => $avaliados,
                'aprovados_hm' => $aprovados->count(),
                'aprovados_m' => $aprovados->where('sexo', 'F')->count(),
                'reprovados_hm' => $reprovados->count(),
                'sem_situacao' => $situacoes->whereNull('situacao')->count(),
                'taxa_aprovacao' => $avaliados ? round($aprovados->count() / $avaliados * 100, 1) : null,
            ];
        })->values();

        $avaliados = $linhas->sum('avaliados_hm');

        return [
            'ano' => $ano->ano,
            'por_classe' => $linhas,
            'totais' => [
                ...collect(['matriculados_hm', 'matriculados_m', 'desistentes', 'transferidos', 'avaliados_hm', 'aprovados_hm', 'aprovados_m', 'reprovados_hm', 'sem_situacao'])
                    ->mapWithKeys(fn (string $chave) => [$chave => $linhas->sum($chave)])->all(),
                'taxa_aprovacao' => $avaliados ? round($linhas->sum('aprovados_hm') / $avaliados * 100, 1) : null,
            ],
        ];
    }

    /**
     * @return Collection<int, Matricula>
     */
    private function matriculas(AnoLectivo $ano): Collection
    {
        return Matricula::query()->where('ano_lectivo_id', $ano->id)->whereNot('estado', 'anulada')
            ->with(['aluno:id,sexo,data_nascimento,user_id', 'turma:id,classe,nome'])->get();
    }
}
