<?php

namespace App\Modules\Reporting\Services;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Aula;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Assessments\Models\Submissao;
use App\Modules\Assessments\Models\Tarefa;
use App\Modules\Attendance\Services\FrequenciaService;
use App\Modules\Grades\Services\AvaliacaoService;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Students\Models\Aluno;
use App\Modules\Teachers\Models\Professor;

/**
 * Indicadores do painel inicial: gestão da escola, professor, aluno/encarregado e a visão
 * da plataforma ou de uma rede (escolas no seu âmbito).
 */
class PainelService
{
    public function __construct(
        private readonly AvaliacaoService $avaliacao,
        private readonly FrequenciaService $frequencia,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function gestao(): array
    {
        $ano = AnoLectivo::corrente();

        $matriculasActivas = Matricula::query()
            ->where('matriculas.estado', EstadoMatricula::Activa->value)
            ->where('matriculas.ano_lectivo_id', $ano?->id ?? 0);

        $porClasse = (clone $matriculasActivas)
            ->join('turmas', 'turmas.id', '=', 'matriculas.turma_id')
            ->selectRaw('turmas.classe as classe, count(*) as total')
            ->groupBy('turmas.classe')
            ->orderBy('turmas.classe')
            ->pluck('total', 'classe');

        return [
            'ano_lectivo' => $ano?->ano,
            'total_alunos' => Aluno::query()->count(),
            'alunos_matriculados' => (clone $matriculasActivas)->count(),
            'alunos_activos' => Aluno::query()->whereHas('user', fn ($query) => $query->where('ativo', true))->count(),
            'total_professores' => Professor::query()->count(),
            'total_turmas' => Turma::query()->where('ano_lectivo_id', $ano?->id ?? 0)->count(),
            'total_disciplinas' => Disciplina::query()->count(),
            'disciplinas_sem_professor' => TurmaDisciplina::query()
                ->whereNull('professor_id')
                ->whereHas('turma', fn ($query) => $query->where('ano_lectivo_id', $ano?->id ?? 0))
                ->count(),
            'matriculas_por_classe' => $porClasse,
            'total_aulas' => Aula::query()->count(),
        ];
    }

    /**
     * Visão da plataforma ou de uma rede de escolas: escolas e redes no seu âmbito.
     *
     * @return array<string, mixed>
     */
    public function jurisdicao(User $user): array
    {
        $ids = $user->jurisdicao();
        $entidades = Entidade::query()->when($ids !== null, fn ($query) => $query->whereIn('id', $ids));
        $escolas = (clone $entidades)->escolas();

        $porProvincia = (clone $escolas)
            ->selectRaw("coalesce(provincia, '') as provincia, count(*) as total")
            ->groupBy('provincia')
            ->orderBy('provincia')
            ->pluck('total', 'provincia')
            ->mapWithKeys(fn ($total, $provincia) => [(string) $provincia !== '' ? $provincia : __('Sem província indicada') => (int) $total]);

        $escolaIds = (clone $escolas)->pluck('id');

        return [
            'entidade' => $user->entidade?->nome,
            'nivel' => $user->nivel()->label(),
            'total_redes' => (clone $entidades)->redes()->count(),
            'total_escolas' => $escolaIds->count(),
            'escolas_activas' => (clone $escolas)->where('activo', true)->count(),
            'escolas_por_provincia' => $porProvincia,
            'total_alunos' => Aluno::query()->whereIn('escola_id', $escolaIds)->count(),
            'total_professores' => Professor::query()->whereIn('escola_id', $escolaIds)->count(),
            'total_utilizadores' => User::query()->when($ids !== null, fn ($query) => $query->whereIn('entidade_id', $ids))->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function professor(User $user): array
    {
        $turmaDisciplinas = TurmaDisciplina::query()
            ->visivelPara($user)
            ->whereHas('turma.anoLectivo', fn ($query) => $query->where('activo', true))
            ->with(['turma' => fn ($query) => $query->withCount('matriculasActivas'), 'disciplina'])
            ->get();

        $ids = $turmaDisciplinas->pluck('id');

        $proximasAulas = Aula::query()
            ->whereIn('turma_disciplina_id', $ids)
            ->whereDate('data', '>=', today())
            ->with('turmaDisciplina.turma', 'turmaDisciplina.disciplina')
            ->orderBy('data')
            ->limit(5)
            ->get()
            ->map(fn (Aula $aula) => [
                'id' => $aula->id,
                'titulo' => $aula->titulo,
                'data' => $aula->data->toDateString(),
                'turma' => $aula->turmaDisciplina->turma->nome,
                'disciplina' => $aula->turmaDisciplina->disciplina->nome,
            ]);

        $porCorrigir = Tarefa::query()
            ->whereHas('aula', fn ($query) => $query->whereIn('turma_disciplina_id', $ids))
            ->whereHas('submissoes', fn ($query) => $query->whereNull('avaliado_em'))
            ->withCount(['submissoes as por_avaliar_count' => fn ($query) => $query->whereNull('avaliado_em')])
            ->with('aula.turmaDisciplina.turma', 'aula.turmaDisciplina.disciplina')
            ->orderBy('data_limite')
            ->get()
            ->map(fn (Tarefa $tarefa) => [
                'id' => $tarefa->id,
                'titulo' => $tarefa->titulo,
                'por_avaliar' => $tarefa->por_avaliar_count,
                'turma' => $tarefa->aula->turmaDisciplina->turma->nome,
                'disciplina' => $tarefa->aula->turmaDisciplina->disciplina->nome,
            ]);

        return [
            'turmas_atribuidas' => $turmaDisciplinas->map(fn (TurmaDisciplina $td) => [
                'id' => $td->id,
                'turma' => $td->turma->nome,
                'classe' => $td->turma->classe,
                'disciplina' => $td->disciplina->nome,
                'alunos' => $td->turma->matriculas_activas_count,
            ])->values(),
            'total_alunos' => $turmaDisciplinas->unique('turma_id')->sum('turma.matriculas_activas_count'),
            'total_aulas' => Aula::query()->whereIn('turma_disciplina_id', $ids)->count(),
            'proximas_aulas' => $proximasAulas,
            'tarefas_por_corrigir' => $porCorrigir,
            'submissoes_por_corrigir' => $porCorrigir->sum('por_avaliar'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function aluno(?Aluno $aluno): array
    {
        $matricula = $aluno?->loadMissing('matriculaActual')->matriculaActual;

        if ($aluno === null || $matricula === null) {
            return ['matriculado' => false];
        }

        $matricula->load(['turma', 'anoLectivo']);

        $boletim = $this->avaliacao->boletim($aluno, $matricula);

        $turmaDisciplinas = TurmaDisciplina::query()
            ->where('turma_id', $matricula->turma_id)
            ->with(['disciplina', 'professor.user'])
            ->withCount('aulas')
            ->get();

        $tarefas = Tarefa::query()
            ->whereHas('aula', fn ($query) => $query->whereIn('turma_disciplina_id', $turmaDisciplinas->pluck('id')))
            ->with('aula:id,turma_disciplina_id')
            ->get(['id', 'aula_id', 'titulo', 'data_limite']);

        $submetidas = Submissao::query()
            ->where('aluno_id', $aluno->id)
            ->whereIn('tarefa_id', $tarefas->pluck('id'))
            ->pluck('tarefa_id')
            ->flip();

        $faltas = $this->frequencia->faltasDoAluno($aluno->id, $turmaDisciplinas->pluck('id'));
        $medias = collect($boletim['disciplinas'])->keyBy('turma_disciplina_id');

        $pendentes = $tarefas
            ->filter(fn (Tarefa $tarefa) => ! $submetidas->has($tarefa->id) && ! $tarefa->prazoExpirado())
            ->sortBy('data_limite')
            ->values();

        return [
            'matriculado' => true,
            'aluno' => $aluno->user->name,
            'turma' => $matricula->turma->nome,
            'classe' => $matricula->turma->classe,
            'ano_lectivo' => $matricula->anoLectivo->ano,
            'media_geral' => $boletim['media_global'],
            'total_faltas' => $faltas->sum('faltas') + $faltas->sum('faltas_justificadas'),
            'tarefas_pendentes' => $pendentes->count(),
            'proximos_prazos' => $pendentes->take(5)->map(fn (Tarefa $tarefa) => [
                'id' => $tarefa->id,
                'titulo' => $tarefa->titulo,
                'data_limite' => $tarefa->data_limite->format('Y-m-d H:i'),
            ]),
            'disciplinas' => $turmaDisciplinas->sortBy('disciplina.nome')->map(function (TurmaDisciplina $td) use ($tarefas, $submetidas, $faltas, $medias) {
                $tarefasDisciplina = $tarefas->filter(fn (Tarefa $tarefa) => $tarefa->aula->turma_disciplina_id === $td->id);
                $feitas = $tarefasDisciplina->filter(fn (Tarefa $tarefa) => $submetidas->has($tarefa->id))->count();

                return [
                    'id' => $td->id,
                    'disciplina' => $td->disciplina->nome,
                    'professor' => $td->professor?->user->name,
                    'aulas' => $td->aulas_count,
                    'tarefas' => $tarefasDisciplina->count(),
                    'tarefas_submetidas' => $feitas,
                    'progresso' => $tarefasDisciplina->isEmpty() ? null : (int) round($feitas / $tarefasDisciplina->count() * 100),
                    'media' => $medias->get($td->id)['mfd'] ?? null,
                    'faltas' => ($faltas->get($td->id)['faltas'] ?? 0) + ($faltas->get($td->id)['faltas_justificadas'] ?? 0),
                ];
            })->values(),
        ];
    }
}
