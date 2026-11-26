<?php

namespace App\Modules\Organizations\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Entidade;

class EntidadePolicy
{
    public function view(User $user, Entidade $entidade): bool
    {
        return $user->abrange($entidade->id);
    }

    /**
     * Editar os dados de uma escola ou rede no âmbito de quem gere as escolas e redes.
     */
    public function update(User $user, Entidade $entidade): bool
    {
        return $user->temPermissao('estrutura.gerir') && $user->abrange($entidade->id);
    }

    /**
     * Suspender, reactivar ou eliminar: entidades no âmbito do utilizador, nunca a sua própria.
     */
    public function suspender(User $user, Entidade $entidade): bool
    {
        return $user->temPermissao('estrutura.suspender')
            && $entidade->id !== $user->entidade_id
            && $user->abrange($entidade->id);
    }
}
