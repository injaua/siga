<?php

namespace App\Modules\Students\Repositories;

use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Identity\Models\User;
use App\Modules\Students\Models\Aluno;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Consultas de alunos da escola em contexto.
 */
class AlunoRepository
{
    /**
     * Pesquisa por nome ou número de matrícula, por turma, ou apenas alunos sem turma no ano corrente.
     *
     * Com um utilizador de âmbito pedagógico (ciclo, classe, turma ou disciplina), só os seus alunos.
     *
     * @param  array{q?: string|null, turma_id?: int|string|null, classe?: int|string|null, sem_turma?: bool|string|null, per_page?: int|string|null}  $filtros
     * @return LengthAwarePaginator<int, Aluno>
     */
    public function pesquisar(array $filtros, ?User $user = null): LengthAwarePaginator
    {
        return Aluno::query()
            ->join('users', 'users.id', '=', 'alunos.user_id')
            ->select('alunos.*')
            ->with(['user', 'matriculaActual.turma'])
            ->when(filled($filtros['q'] ?? null), fn (Builder $query) => $query->where(fn (Builder $sub) => $sub
                ->where('users.name', 'like', '%'.$filtros['q'].'%')
                ->orWhere('alunos.numero_matricula', 'like', '%'.$filtros['q'].'%')))
            ->when(filled($filtros['turma_id'] ?? null), fn (Builder $query) => $query->whereHas('matriculas', fn (Builder $sub) => $sub
                ->where('turma_id', (int) $filtros['turma_id'])))
            ->when(filter_var($filtros['sem_turma'] ?? false, FILTER_VALIDATE_BOOLEAN), fn (Builder $query) => $query->whereDoesntHave('matriculaActual'))
            ->when(filled($filtros['classe'] ?? null), fn (Builder $query) => $query->whereHas('matriculas', fn (Builder $matricula) => $matricula->where('estado', 'activa')
                ->whereHas('turma', fn (Builder $turma) => $turma->where('classe', (int) $filtros['classe'])->whereHas('anoLectivo', fn (Builder $ano) => $ano->where('activo', true)))))
            ->when($user !== null, fn (Builder $query) => app(AmbitoPedagogico::class)->filtrarAlunos($query, $user, 'alunos.ver'))
            ->orderBy('users.name')
            ->paginate((int) ($filtros['per_page'] ?? 15));
    }
}
