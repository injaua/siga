<?php

namespace App\Modules\Teachers\Repositories;

use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Identity\Models\User;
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
     * Pesquisa por nome ou pelas disciplinas leccionadas (especialidade); com "todos", sem paginação (para selecção).
     *
     * @param  array{q?: string|null, todos?: bool|string|null, per_page?: int|string|null, disciplina_id?: int|string|null}  $filtros
     * @return LengthAwarePaginator<int, Professor>|Collection<int, Professor>
     */
    public function pesquisar(array $filtros, ?User $user = null): LengthAwarePaginator|Collection
    {
        $professores = Professor::query()
            ->join('users', 'users.id', '=', 'professores.user_id')
            ->select('professores.*')
            ->with(['disciplinas:id,nome', 'user.funcoesPedagogicas' => fn ($query) => $query->with(['disciplina:id,nome', 'turma:id,nome,classe'])])
            ->withCount('turmaDisciplinas')
            ->when(filled($filtros['q'] ?? null), fn (Builder $query) => $query->where(fn (Builder $sub) => $sub
                ->where('users.name', 'like', '%'.$filtros['q'].'%')
                ->orWhere('professores.especialidade', 'like', '%'.$filtros['q'].'%')))
            ->when(filled($filtros['disciplina_id'] ?? null), fn (Builder $query) => $query->where(fn (Builder $sub) => $sub
                ->whereHas('disciplinas', fn (Builder $d) => $d->whereKey((int) $filtros['disciplina_id']))
                ->orWhereHas('turmaDisciplinas', fn (Builder $td) => $td->where('disciplina_id', (int) $filtros['disciplina_id']))))
            // Com âmbito pedagógico, só os professores que leccionam nas turmas/disciplinas do âmbito.
            ->when($user !== null, fn (Builder $query) => app(AmbitoPedagogico::class)->filtrarProfessores($query, $user, 'professores.ver'))
            ->orderBy('users.name');

        return filter_var($filtros['todos'] ?? false, FILTER_VALIDATE_BOOLEAN)
            ? $professores->get()
            : $professores->paginate((int) ($filtros['per_page'] ?? 15));
    }
}
