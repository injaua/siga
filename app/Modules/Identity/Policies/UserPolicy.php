<?php

namespace App\Modules\Identity\Policies;

use App\Modules\Identity\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Cada um gere apenas as contas no seu âmbito (plataforma: todas; rede: a rede e as suas
 * escolas; escola: a própria). Contas fora do âmbito são tratadas como inexistentes.
 */
class UserPolicy
{
    public function update(User $autor, User $user): Response
    {
        return $autor->abrange($user->entidade_id) ? Response::allow() : Response::denyAsNotFound();
    }

    public function delete(User $autor, User $user): Response
    {
        return $this->update($autor, $user);
    }
}
