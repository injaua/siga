<?php

namespace App\Modules\Organizations\Repositories;

use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Entidade;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Consultas de escolas e redes, sempre limitadas ao âmbito de quem consulta.
 */
class EntidadeRepository
{
    /**
     * @param  array{q?: string|null, nivel?: string|list<string>|null, rede_id?: int|string|null, provincia?: string|null, per_page?: int|string|null}  $filtros
     * @return LengthAwarePaginator<int, Entidade>
     */
    public function pesquisarNoAmbito(User $gestor, array $filtros): LengthAwarePaginator
    {
        return $this->consulta($gestor, $filtros)
            ->with('rede')
            ->withCount(['escolasDaRede', 'users'])
            ->paginate((int) ($filtros['per_page'] ?? 20));
    }

    /**
     * Lista simples (sem paginação) para selecção.
     *
     * @param  array{q?: string|null, nivel?: string|list<string>|null, rede_id?: int|string|null, provincia?: string|null}  $filtros
     * @return Collection<int, Entidade>
     */
    public function todasNoAmbito(User $gestor, array $filtros = []): Collection
    {
        return $this->consulta($gestor, $filtros)->get();
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return Builder<Entidade>
     */
    private function consulta(User $gestor, array $filtros): Builder
    {
        $jurisdicao = $gestor->jurisdicao();

        return Entidade::query()
            ->when($jurisdicao !== null, fn (Builder $query) => $query->whereIn('id', $jurisdicao))
            ->when(filled($filtros['nivel'] ?? null), fn (Builder $query) => $query->whereIn('nivel', (array) $filtros['nivel']))
            ->when(filled($filtros['rede_id'] ?? null), fn (Builder $query) => $query->where('rede_id', (int) $filtros['rede_id']))
            ->when(filled($filtros['provincia'] ?? null), fn (Builder $query) => $query->where('provincia', $filtros['provincia']))
            ->when(filled($filtros['q'] ?? null), fn (Builder $query) => $query->where(fn (Builder $sub) => $sub
                ->where('nome', 'like', '%'.$filtros['q'].'%')
                ->orWhere('codigo', 'like', '%'.$filtros['q'].'%')
                ->orWhere('distrito', 'like', '%'.$filtros['q'].'%')))
            // Redes primeiro, depois as escolas.
            ->orderByDesc('nivel')
            ->orderBy('nome');
    }
}
