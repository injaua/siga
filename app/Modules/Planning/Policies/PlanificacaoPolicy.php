<?php

namespace App\Modules\Planning\Policies;

use App\Modules\Identity\Models\User;
use App\Modules\Planning\Models\Planificacao;
use App\Modules\Planning\Services\AmbitoPlanificacao;

/**
 * Consultar e alterar documentos de planificação segundo o âmbito do utilizador
 * (supervisão, funções pedagógicas e classes e disciplinas que lecciona).
 */
class PlanificacaoPolicy
{
    public function __construct(private readonly AmbitoPlanificacao $ambito) {}

    public function view(User $user, Planificacao $planificacao): bool
    {
        return $this->ambito->podeVer($user, $planificacao);
    }

    public function update(User $user, Planificacao $planificacao): bool
    {
        return $this->ambito->podeAlterar($user, $planificacao);
    }

    public function delete(User $user, Planificacao $planificacao): bool
    {
        return $this->ambito->podeAlterar($user, $planificacao);
    }
}
