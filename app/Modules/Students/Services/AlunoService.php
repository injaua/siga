<?php

namespace App\Modules\Students\Services;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Turma;
use App\Modules\Admissions\Services\MatriculaService;
use App\Modules\Identity\Services\ContaService;
use App\Modules\Students\Models\Aluno;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Registo de alunos: a ficha do aluno, a conta de acesso e, opcionalmente, a matrícula.
 */
class AlunoService
{
    public function __construct(
        private readonly ContaService $contas,
        private readonly MatriculaService $matriculas,
    ) {}

    /**
     * Sem palavra-passe indicada, a conta usa o número de matrícula.
     *
     * @param  array<string, mixed>  $dados
     */
    public function criar(array $dados): Aluno
    {
        return DB::transaction(function () use ($dados) {
            $user = $this->contas->criar([
                ...$dados,
                'password' => $dados['password'] ?? $dados['numero_matricula'] ?? 'siga2026',
            ], 'aluno');

            $ano = AnoLectivo::corrente()?->ano ?? (int) now()->format('Y');

            $aluno = $user->aluno()->create([
                ...Arr::except($dados, [...ContaService::CAMPOS, 'turma_id']),
                'numero_matricula' => $dados['numero_matricula'] ?? Aluno::gerarNumeroMatricula($ano),
            ]);

            if (! empty($dados['turma_id'])) {
                $this->matriculas->matricular($aluno, Turma::query()->findOrFail($dados['turma_id']));
            }

            return $aluno;
        });
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    public function actualizar(Aluno $aluno, array $dados): Aluno
    {
        return DB::transaction(function () use ($aluno, $dados) {
            $this->contas->actualizar($aluno->user, $dados);
            $aluno->update(Arr::except($dados, [...ContaService::CAMPOS, 'turma_id']));

            return $aluno;
        });
    }
}
