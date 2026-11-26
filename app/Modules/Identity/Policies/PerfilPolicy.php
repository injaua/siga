<?php

namespace App\Modules\Identity\Policies;

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;

class PerfilPolicy
{
    /**
     * Os perfis do sistema e os perfis globais são editados pela administração da plataforma
     * (perfis.sistema); os perfis de uma rede ou escola, por quem gere perfis no seu âmbito.
     * O perfil de Administrador tem sempre todas as permissões e não é editável.
     */
    public function update(User $user, Perfil $perfil): bool
    {
        if (! $user->temPermissao('perfis.gerir') || $perfil->isAdministrador()) {
            return false;
        }

        if ($perfil->entidade_id === null) {
            return $user->temPermissao('perfis.sistema');
        }

        return $user->abrange($perfil->entidade_id);
    }

    /**
     * Os perfis do sistema podem ser ajustados e repostos, mas não eliminados.
     */
    public function delete(User $user, Perfil $perfil): bool
    {
        return ! $perfil->sistema && $this->update($user, $perfil);
    }

    /**
     * Repor as permissões iniciais de um perfil do sistema.
     */
    public function repor(User $user, Perfil $perfil): bool
    {
        return $perfil->sistema && $this->update($user, $perfil);
    }
}
