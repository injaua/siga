<?php

namespace App\Modules\Identity\Repositories;

use App\Modules\Identity\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * Consultas de utilizadores, sempre limitadas ao âmbito de quem consulta.
 */
class UserRepository
{
    /**
     * Utilizadores no âmbito do gestor. O filtro entidade_id aceita o id de uma escola ou rede,
     * ou "plataforma" para as contas da plataforma.
     *
     * @param  array{q?: string|null, entidade_id?: int|string|null, perfil_id?: int|string|null, ativo?: bool|string|null, per_page?: int|string|null}  $filtros
     * @return LengthAwarePaginator<int, User>
     */
    public function pesquisarNoAmbito(User $gestor, array $filtros): LengthAwarePaginator
    {
        $jurisdicao = $gestor->jurisdicao();
        $entidade = $filtros['entidade_id'] ?? null;

        return User::query()
            ->when($jurisdicao !== null, fn (Builder $query) => $query->whereIn('entidade_id', $jurisdicao))
            ->when($entidade === 'plataforma', fn (Builder $query) => $query->whereNull('entidade_id'))
            ->when(is_numeric($entidade), fn (Builder $query) => $query->where('entidade_id', (int) $entidade))
            ->when(filled($filtros['perfil_id'] ?? null), fn (Builder $query) => $query->whereHas('perfis', fn (Builder $perfis) => $perfis->whereKey((int) $filtros['perfil_id'])))
            ->when(filled($filtros['ativo'] ?? null), fn (Builder $query) => $query->where('ativo', filter_var($filtros['ativo'], FILTER_VALIDATE_BOOLEAN)))
            ->when(filled($filtros['q'] ?? null), fn (Builder $query) => $query->where(fn (Builder $sub) => $sub
                ->where('name', 'like', '%'.$filtros['q'].'%')
                ->orWhere('email', 'like', '%'.$filtros['q'].'%')))
            ->with(['entidade', 'perfis', 'permissoesDirectas'])
            ->orderBy('name')
            ->paginate((int) ($filtros['per_page'] ?? 15));
    }
}
