<?php

namespace App\Modules\Teachers\Repositories;

use App\Modules\Teachers\Models\Professor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Consultas de professores da escola em contexto.
 */
class ProfessorRepository
{
    /**
     * Pesquisa por nome ou especialidade; com "todos", sem paginação (para selecção).
     *
     * @param  array{q?: string|null, todos?: bool|string|null, per_page?: int|string|null}  $filtros
     * @return LengthAwarePaginator<int, Professor>|Collection<int, Professor>
     */
    public function pesquisar(array $filtros): LengthAwarePaginator|Collection
    {
        $professores = Professor::query()
            ->join('users', 'users.id', '=', 'professores.user_id')
            ->select('professores.*')
            ->with(['user.funcoesPedagogicas' => fn ($query) => $query->with(['disciplina:id,nome', 'turma:id,nome,classe'])])
            ->withCount('turmaDisciplinas')
            ->when(filled($filtros['q'] ?? null), fn (Builder $query) => $query->where(fn (Builder $sub) => $sub
                ->where('users.name', 'like', '%'.$filtros['q'].'%')
                ->orWhere('professores.especialidade', 'like', '%'.$filtros['q'].'%')))
            ->orderBy('users.name');

        return filter_var($filtros['todos'] ?? false, FILTER_VALIDATE_BOOLEAN)
            ? $professores->get()
            : $professores->paginate((int) ($filtros['per_page'] ?? 15));
    }
}
