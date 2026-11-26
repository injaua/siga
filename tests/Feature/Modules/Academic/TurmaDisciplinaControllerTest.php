<?php

namespace Tests\Feature\Modules\Academic;

use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

class TurmaDisciplinaControllerTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->criarCenario();
        $this->criarOutraTurma();
    }

    public function test_professor_only_lists_own_subjects(): void
    {
        $this->actingAs($this->professor->user);

        $this->getJson('/api/v1/turma-disciplinas')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->turmaDisciplina->id);
    }

    public function test_student_only_lists_subjects_of_own_class(): void
    {
        $this->actingAs($this->aluno->user);

        $this->getJson('/api/v1/turma-disciplinas')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->turmaDisciplina->id);
    }

    public function test_gestao_lists_every_subject(): void
    {
        $this->actingAs(User::factory()->secretaria()->create());

        $this->getJson('/api/v1/turma-disciplinas')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_forbids_student_from_viewing_another_class_with_403(): void
    {
        $outra = $this->criarOutraTurma();
        $this->actingAs($this->aluno->user);

        $this->getJson("/api/v1/turma-disciplinas/{$outra['turma_disciplina']->id}")->assertForbidden();
    }

    public function test_admin_assigns_a_teacher(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());
        $novo = $this->criarOutraTurma()['turma_disciplina']->professor;

        $this->putJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}", ['professor_id' => $novo->id])
            ->assertOk()
            ->assertJsonPath('data.professor.id', $novo->id);
    }

    public function test_rejects_duplicate_subject_in_the_same_class_with_422(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());

        $this->postJson('/api/v1/turma-disciplinas', [
            'turma_id' => $this->turmaDisciplina->turma_id,
            'disciplina_id' => $this->turmaDisciplina->disciplina_id,
        ])->assertUnprocessable()->assertJsonValidationErrors('disciplina_id');
    }
}
