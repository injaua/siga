<?php

namespace App\Modules\Academic\Policies;

use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Services\AmbitoPedagogico;
use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Identity\Models\User;

class TurmaPolicy
{
    /**
     * Consultar o horário: quem consulta os horários da escola, professores que leccionam na turma, alunos nela matriculados
     * e os respectivos encarregados de educação.
     */
    public function verHorario(User $user, Turma $turma): bool
    {
        if ($user->temPermissao('horarios.ver', 'pedagogico.supervisionar') && app(AmbitoPedagogico::class)->abrangeTurma($user, $turma, 'horarios.ver', 'pedagogico.supervisionar')) {
            return true;
        }

        if ($user->professor !== null) {
            return $turma->turmaDisciplinas()->where('professor_id', $user->professor->id)->exists();
        }

        return $turma->matriculas()
            ->whereIn('aluno_id', $user->alunosRepresentados()->pluck('id'))
            ->where('estado', EstadoMatricula::Activa->value)
            ->exists();
    }
}
