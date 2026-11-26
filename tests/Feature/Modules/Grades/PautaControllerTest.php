<?php

namespace Tests\Feature\Modules\Grades;

use App\Modules\Grades\Models\Nota;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

class PautaControllerTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->criarCenario();
    }

    /**
     * @return array<string, mixed>
     */
    private function lancamento(float|int|null $at = 10): array
    {
        return [
            'trimestre' => 1,
            'notas' => [
                ['aluno_id' => $this->aluno->id, 'tipo' => 'ACS', 'numero' => 1, 'valor' => 12],
                ['aluno_id' => $this->aluno->id, 'tipo' => 'ACS', 'numero' => 2, 'valor' => 14],
                ['aluno_id' => $this->aluno->id, 'tipo' => 'AT', 'numero' => 1, 'valor' => $at],
            ],
        ];
    }

    public function test_professor_launches_grades_and_receives_the_trimester_average(): void
    {
        $this->actingAs($this->professor->user);

        $this->putJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/pauta", $this->lancamento())
            ->assertOk()
            ->assertJsonPath('data.alunos.0.aluno_id', $this->aluno->id)
            ->assertJsonPath('data.alunos.0.mt_arredondada', 12)
            ->assertJsonPath('data.alunos.0.classificacao.sigla', 'S');

        $this->assertSame(3, Nota::query()->where('aluno_id', $this->aluno->id)->count());
    }

    public function test_empty_value_deletes_an_existing_grade(): void
    {
        $this->actingAs($this->professor->user);
        $url = "/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/pauta";

        $this->putJson($url, $this->lancamento())->assertOk();
        $this->putJson($url, $this->lancamento(at: null))->assertOk();

        $this->assertDatabaseMissing('notas', ['aluno_id' => $this->aluno->id, 'tipo' => 'AT']);
    }

    public function test_rejects_grades_above_20_with_422(): void
    {
        $this->actingAs($this->professor->user);

        $this->putJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/pauta", $this->lancamento(at: 21))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('notas.2.valor');
    }

    public function test_rejects_grades_for_students_of_another_class_with_422(): void
    {
        $this->actingAs($this->professor->user);
        $outro = $this->criarOutraTurma()['aluno'];

        $this->putJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/pauta", [
            'trimestre' => 1,
            'notas' => [['aluno_id' => $outro->id, 'tipo' => 'ACS', 'numero' => 1, 'valor' => 12]],
        ])->assertUnprocessable()->assertJsonValidationErrors('notas.0.aluno_id');
    }

    public function test_forbids_another_teacher_with_403(): void
    {
        $this->actingAs($this->criarOutraTurma()['turma_disciplina']->professor->user);

        $this->putJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/pauta", $this->lancamento())
            ->assertForbidden();
    }

    public function test_forbids_students_from_reading_the_class_grade_sheet_with_403(): void
    {
        $this->actingAs($this->aluno->user);

        $this->getJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/pauta")->assertForbidden();
    }

    public function test_secretaria_reads_the_grade_sheet_without_edit_permission(): void
    {
        $this->actingAs(User::factory()->secretaria()->create());

        $this->getJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/pauta?trimestre=1")
            ->assertOk()
            ->assertJsonPath('data.pode_editar', false);
    }
}
