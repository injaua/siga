<?php

namespace App\Modules\Academic\Services;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Turma;
use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Admissions\Services\MatriculaService;
use App\Modules\Audit\Services\AuditoriaService;
use App\Modules\Grades\Services\AvaliacaoService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fecho e abertura do ano lectivo: cria o ano seguinte (com as turmas e, opcionalmente, as
 * atribuições dos professores), propõe a transição de cada aluno segundo a situação final
 * (transita, não transita, concluiu) e matricula-os em lote no novo ano.
 */
class TransicaoAnoService
{
    public function __construct(
        private readonly AvaliacaoService $avaliacoes,
        private readonly MatriculaService $matriculas,
        private readonly AuditoriaService $auditoria,
    ) {}

    /**
     * @param  array{ano: int, data_inicio: string, data_fim: string, copiar_turmas?: bool, copiar_atribuicoes?: bool}  $dados
     *
     * @throws ValidationException
     */
    public function abrirAno(AnoLectivo $origem, array $dados): AnoLectivo
    {
        if (AnoLectivo::query()->where('ano', $dados['ano'])->exists()) {
            throw ValidationException::withMessages(['ano' => __('O ano lectivo :ano já existe.', ['ano' => $dados['ano']])]);
        }

        return DB::transaction(function () use ($origem, $dados) {
            $novo = AnoLectivo::query()->create(['ano' => $dados['ano'], 'data_inicio' => $dados['data_inicio'], 'data_fim' => $dados['data_fim'], 'activo' => false]);

            if ($dados['copiar_turmas'] ?? true) {
                foreach ($origem->turmas()->with('turmaDisciplinas')->get() as $turma) {
                    $copia = $novo->turmas()->create($turma->only(['nome', 'classe', 'turno', 'sala']));
                    foreach ($turma->turmaDisciplinas as $td) {
                        $copia->turmaDisciplinas()->create([
                            'disciplina_id' => $td->disciplina_id,
                            'carga_horaria' => $td->carga_horaria,
                            'professor_id' => ($dados['copiar_atribuicoes'] ?? false) ? $td->professor_id : null,
                        ]);
                    }
                }
            }

            $this->auditoria->registar('ano_lectivo.aberto', __('Ano lectivo :ano aberto a partir de :origem', ['ano' => $novo->ano, 'origem' => $origem->ano]), $novo);

            return $novo;
        });
    }

    /**
     * Proposta para cada aluno com matrícula activa no ano de origem.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function previa(AnoLectivo $origem, AnoLectivo $destino): Collection
    {
        $turmasDestino = $destino->turmas()->get();
        $jaMatriculados = Matricula::query()->where('ano_lectivo_id', $destino->id)->pluck('aluno_id')->flip();

        return Matricula::query()
            ->where('ano_lectivo_id', $origem->id)
            ->where('estado', EstadoMatricula::Activa->value)
            ->with(['aluno.user:id,name', 'turma'])
            ->get()
            ->sortBy([['turma.classe', 'asc'], ['turma.nome', 'asc'], ['aluno.user.name', 'asc']])
            ->map(function (Matricula $matricula) use ($turmasDestino, $jaMatriculados) {
                $situacao = $this->avaliacoes->boletim($matricula->aluno, $matricula)['situacao'];
                $classe = $matricula->turma->classe;
                [$accao, $classeDestino] = match ($situacao) {
                    'Transita' => $classe >= 12 ? ['concluir', null] : ['matricular', $classe + 1],
                    'Não Transita' => ['matricular', $classe],
                    default => ['pendente', $classe],
                };

                return [
                    'matricula_id' => $matricula->id,
                    'aluno_id' => $matricula->aluno_id,
                    'aluno' => $matricula->aluno->user?->name,
                    'numero_matricula' => $matricula->aluno->numero_matricula,
                    'turma' => $matricula->turma->nome,
                    'classe' => $classe,
                    'situacao' => $situacao,
                    'accao' => $jaMatriculados->has($matricula->aluno_id) ? 'ja_matriculado' : $accao,
                    'classe_destino' => $classeDestino,
                    'turma_destino_id' => $classeDestino ? $this->turmaSugerida($turmasDestino, $matricula->turma, $classeDestino)?->id : null,
                ];
            })
            ->values();
    }

    /**
     * Executa as decisões: matricular (na turma indicada do ano de destino), concluir ou ignorar.
     *
     * @param  list<array{matricula_id: int, accao: string, turma_id?: int|null}>  $decisoes
     * @return array{matriculados: int, concluidos: int, ignorados: int}
     *
     * @throws ValidationException
     */
    public function executar(AnoLectivo $origem, AnoLectivo $destino, array $decisoes, bool $activarDestino): array
    {
        $turmas = $destino->turmas()->get()->keyBy('id');
        $contagem = ['matriculados' => 0, 'concluidos' => 0, 'ignorados' => 0];

        DB::transaction(function () use ($origem, $destino, $decisoes, $activarDestino, $turmas, &$contagem) {
            foreach ($decisoes as $indice => $decisao) {
                $matricula = Matricula::query()->where('ano_lectivo_id', $origem->id)->with('aluno.user')->find($decisao['matricula_id']);

                if ($matricula === null || $decisao['accao'] === 'ignorar') {
                    $contagem['ignorados']++;

                    continue;
                }

                if ($decisao['accao'] === 'concluir') {
                    $contagem['concluidos']++;

                    continue;
                }

                $turma = $turmas->get($decisao['turma_id'] ?? 0);
                if ($turma === null) {
                    throw ValidationException::withMessages(["decisoes.{$indice}.turma_id" => __('Escolha a turma do ano :ano para :aluno.', ['ano' => $destino->ano, 'aluno' => $matricula->aluno->user?->name])]);
                }

                $this->matriculas->matricular($matricula->aluno, $turma, $destino->data_inicio?->toDateString());
                $contagem['matriculados']++;
            }

            if ($activarDestino) {
                AnoLectivo::query()->whereKeyNot($destino->id)->update(['activo' => false]);
                $destino->update(['activo' => true]);
            }
        });

        $this->auditoria->registar('ano_lectivo.transicao', __('Transição de :origem para :destino: :n matriculados', [
            'origem' => $origem->ano, 'destino' => $destino->ano, 'n' => $contagem['matriculados'],
        ]), $destino, $contagem);

        return $contagem;
    }

    /**
     * Turma do ano de destino com a classe pretendida e, de preferência, a mesma letra e turno.
     *
     * @param  Collection<int, Turma>  $turmas
     */
    private function turmaSugerida(Collection $turmas, Turma $origem, int $classe): ?Turma
    {
        $candidatas = $turmas->where('classe', $classe);
        $letra = fn (Turma $turma) => preg_replace('/^.*?([A-Za-z]+)\s*$/', '$1', (string) $turma->nome);

        return $candidatas->first(fn (Turma $t) => $letra($t) === $letra($origem) && $t->turno === $origem->turno)
            ?? $candidatas->first(fn (Turma $t) => $t->turno === $origem->turno)
            ?? $candidatas->first();
    }
}
