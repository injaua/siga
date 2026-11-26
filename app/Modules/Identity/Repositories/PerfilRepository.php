<?php

namespace App\Modules\Identity\Repositories;

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Enums\NivelOrganizacional;
use App\Modules\Organizations\Models\Entidade;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Consultas de tipos de utilizador (perfis).
 */
class PerfilRepository
{
    /**
     * Perfis visíveis para quem gere: na plataforma, todos; numa rede ou escola, os globais dos
     * níveis que gere e os criados no seu âmbito ou na sua rede.
     *
     * @param  array{nivel?: string|null, q?: string|null}  $filtros
     * @return Collection<int, Perfil>
     */
    public function geridosPor(User $gestor, array $filtros = []): Collection
    {
        return $this->consulta($filtros)
            ->when(! $gestor->isPlataforma(), fn (Builder $query) => $query
                ->whereIn('nivel', array_map(fn (NivelOrganizacional $nivel) => $nivel->value, $gestor->nivel()->abrangidos()))
                ->where(fn (Builder $sub) => $sub
                    ->whereNull('entidade_id')
                    ->orWhereIn('entidade_id', $gestor->jurisdicao())
                    ->orWhereIn('entidade_id', $gestor->entidade->idsAscendentes())))
            ->get();
    }

    /**
     * Perfis que podem ser atribuídos a utilizadores da entidade (nula = contas da plataforma).
     *
     * @param  array{nivel?: string|null, q?: string|null}  $filtros
     * @return Collection<int, Perfil>
     */
    public function atribuiveisEm(?Entidade $entidade, array $filtros = []): Collection
    {
        return $this->consulta($filtros)->atribuiveisEm($entidade)->get();
    }

    /**
     * @param  array{nivel?: string|null, q?: string|null}  $filtros
     * @return Builder<Perfil>
     */
    private function consulta(array $filtros): Builder
    {
        return Perfil::query()
            ->with(['permissoes:id,chave', 'entidade:id,nome'])
            ->withCount('users')
            ->when(filled($filtros['nivel'] ?? null), fn (Builder $query) => $query->where('nivel', $filtros['nivel']))
            ->when(filled($filtros['q'] ?? null), fn (Builder $query) => $query->where('nome', 'like', '%'.$filtros['q'].'%'))
            ->orderBy('nivel')
            ->orderByDesc('sistema')
            ->orderBy('nome');
    }
}
