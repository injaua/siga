<?php

namespace App\Modules\Branding\Policies;

use App\Modules\Branding\Models\IdentidadeVisual;
use App\Modules\Identity\Models\User;

class IdentidadeVisualPolicy
{
    /**
     * A identidade da plataforma é configurada pela administração da plataforma; a de uma
     * rede ou escola, por quem configura a identidade visual no seu âmbito.
     */
    public function configurar(User $user, IdentidadeVisual $identidade): bool
    {
        if ($identidade->isDaPlataforma()) {
            return $user->isPlataforma() && $user->temPermissao('plataforma.configurar');
        }

        return $user->temPermissao('identidade.configurar') && $user->abrange($identidade->entidade_id);
    }
}
