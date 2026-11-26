<?php

namespace Tests\Concerns;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Aula;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Students\Models\Aluno;
use App\Modules\Teachers\Models\Professor;

/**
 * Monta uma turma do ano lectivo activo com uma disciplina, o seu professor e um aluno matriculado.
 */
trait CriaCenarioEscolar
{
    protected TurmaDisciplina $turmaDisciplina;

    protected Professor $professor;

    protected Aluno $aluno;

    protected Aula $aula;

    protected function criarCenario(int $classe = 10): void
    {
        $ano = AnoLectivo::factory()->activo()->create(['ano' => 2026]);
        $turma = Turma::factory()->create(['ano_lectivo_id' => $ano->id, 'classe' => $classe]);

        $this->professor = Professor::factory()->create();
        $this->turmaDisciplina = TurmaDisciplina::factory()->create([
            'turma_id' => $turma->id,
            'professor_id' => $this->professor->id,
        ]);

        $this->aluno = $this->matricularNovoAluno($turma);
        $this->aula = Aula::factory()->create(['turma_disciplina_id' => $this->turmaDisciplina->id]);
    }

    protected function matricularNovoAluno(Turma $turma): Aluno
    {
        $aluno = Aluno::factory()->create();

        Matricula::factory()->create([
            'aluno_id' => $aluno->id,
            'turma_id' => $turma->id,
            'ano_lectivo_id' => $turma->ano_lectivo_id,
        ]);

        return $aluno;
    }

    /**
     * Outra turma do mesmo ano, com outro professor e outro aluno.
     *
     * @return array{turma_disciplina: TurmaDisciplina, aluno: Aluno}
     */
    protected function criarOutraTurma(): array
    {
        $turma = Turma::factory()->create(['ano_lectivo_id' => $this->turmaDisciplina->turma->ano_lectivo_id]);
        $turmaDisciplina = TurmaDisciplina::factory()->create(['turma_id' => $turma->id]);

        return ['turma_disciplina' => $turmaDisciplina, 'aluno' => $this->matricularNovoAluno($turma)];
    }
}
