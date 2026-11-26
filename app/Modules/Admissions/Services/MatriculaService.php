<?php

namespace App\Modules\Admissions\Services;

use App\Modules\Academic\Models\Turma;
use App\Modules\Admissions\Enums\EstadoMatricula;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Students\Models\Aluno;
use Illuminate\Validation\ValidationException;

/**
 * Matrículas dos alunos nas turmas.
 */
class MatriculaService
{
    /**
     * Matricula o aluno na turma. Um aluno tem uma única matrícula por ano lectivo:
     * se já existir, a turma é actualizada (transferência interna).
     *
     * @throws ValidationException
     */
    public function matricular(Aluno $aluno, Turma $turma, ?string $data = null): Matricula
    {
        if (! $aluno->user->temPerfil('aluno')) {
            throw ValidationException::withMessages(['aluno_id' => __('O utilizador não é um aluno.')]);
        }

        return Matricula::query()->updateOrCreate(
            ['aluno_id' => $aluno->id, 'ano_lectivo_id' => $turma->ano_lectivo_id],
            [
                'turma_id' => $turma->id,
                'data_matricula' => $data ?? now()->toDateString(),
                'estado' => EstadoMatricula::Activa,
            ],
        );
    }
}
