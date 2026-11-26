<?php

namespace App\Modules\Audit\Repositories;

use App\Modules\Audit\Models\RegistoAuditoria;
use App\Modules\Identity\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Consultas do histórico de auditoria, limitadas ao âmbito de quem consulta.
 */
class RegistoAuditoriaRepository
{
    /**
     * @param  array{accao?: string|null, q?: string|null, per_page?: int|string|null}  $filtros
     * @return LengthAwarePaginator<int, RegistoAuditoria>
     */
    public function pesquisarNoAmbito(User $gestor, array $filtros): LengthAwarePaginator
    {
        $jurisdicao = $gestor->jurisdicao();

        return RegistoAuditoria::query()
            ->when($jurisdicao !== null, fn (Builder $query) => $query->whereIn('entidade_id', $jurisdicao))
            ->when(filled($filtros['accao'] ?? null), fn (Builder $query) => $query->where('accao', 'like', $filtros['accao'].'%'))
            ->when(filled($filtros['q'] ?? null), fn (Builder $query) => $query->where('descricao', 'like', '%'.$filtros['q'].'%'))
            ->with(['user:id,name', 'entidade:id,nome'])
            ->latest('id')
            ->paginate((int) ($filtros['per_page'] ?? 25));
    }
}
