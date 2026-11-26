<?php

namespace Tests\Feature\Modules\Students;

use App\Modules\Assessments\Models\Submissao;
use App\Modules\Assessments\Models\Tarefa;
use App\Modules\Identity\Models\User;
use App\Modules\Students\Models\Encarregado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

class EncarregadoControllerTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    private Encarregado $encarregado;

    protected function setUp(): void
    {
        parent::setUp();

        $this->criarCenario();
        $this->encarregado = Encarregado::factory()->create();
        $this->encarregado->educandos()->attach($this->aluno->id, ['parentesco' => 'Mãe']);
    }

    public function test_secretaria_creates_a_guardian_account_for_a_student(): void
    {
        $this->actingAs(User::factory()->secretaria()->create());

        $this->postJson("/api/v1/alunos/{$this->aluno->id}/encarregados", [
            'name' => 'Rosa Macuácua',
            'email' => 'rosa@example.com',
            'password' => 'segredo1',
            'parentesco' => 'Tia',
        ])->assertCreated()->assertJsonPath('data.parentesco', 'Tia');

        $this->assertTrue(User::query()->where('email', 'rosa@example.com')->first()->temPerfil('encarregado'));
        $this->assertCount(2, $this->aluno->encarregados);
    }

    public function test_reuses_an_existing_guardian_account_for_a_second_student(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());
        $outro = $this->criarOutraTurma()['aluno'];

        $this->postJson("/api/v1/alunos/{$outro->id}/encarregados", [
            'name' => $this->encarregado->user->name,
            'email' => $this->encarregado->user->email,
        ])->assertCreated()->assertJsonPath('data.educandos_count', 2);

        $this->assertSame(1, Encarregado::query()->count());
    }

    public function test_rejects_an_email_from_a_non_guardian_account_with_422(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());

        $this->postJson("/api/v1/alunos/{$this->aluno->id}/encarregados", [
            'name' => 'Professor',
            'email' => $this->professor->user->email,
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_guardian_lists_own_children(): void
    {
        $this->actingAs($this->encarregado->user);

        $this->getJson('/api/v1/educandos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->aluno->id)
            ->assertJsonPath('data.0.turma.id', $this->turmaDisciplina->turma_id);
    }

    public function test_guardian_sees_the_child_subjects_and_report_card(): void
    {
        $this->actingAs($this->encarregado->user);

        $this->getJson('/api/v1/turma-disciplinas')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}")->assertOk();
        $this->getJson('/api/v1/boletim')->assertOk();
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('data.aluno', $this->aluno->user->name);
    }

    public function test_guardian_sees_the_child_submission_on_a_task(): void
    {
        $tarefa = Tarefa::factory()->create(['aula_id' => $this->aula->id]);
        $submissao = Submissao::factory()->create(['tarefa_id' => $tarefa->id, 'aluno_id' => $this->aluno->id]);
        $this->actingAs($this->encarregado->user);

        $this->getJson("/api/v1/tarefas/{$tarefa->id}")
            ->assertOk()
            ->assertJsonPath('data.minha_submissao.id', $submissao->id);
    }

    public function test_forbids_guardian_from_submitting_a_task_with_403(): void
    {
        $tarefa = Tarefa::factory()->create(['aula_id' => $this->aula->id]);
        $this->actingAs($this->encarregado->user);

        $this->postJson("/api/v1/tarefas/{$tarefa->id}/submissoes", [
            'resposta' => 'Resposta',
            'ficheiro' => UploadedFile::fake()->create('trabalho.pdf', 10),
        ])->assertForbidden();
    }

    public function test_forbids_guardian_from_viewing_another_class_with_403(): void
    {
        $outra = $this->criarOutraTurma();
        $this->actingAs($this->encarregado->user);

        $this->getJson("/api/v1/turma-disciplinas/{$outra['turma_disciplina']->id}")->assertForbidden();
    }

    public function test_ignores_a_child_that_is_not_the_guardians_with_404(): void
    {
        $outro = $this->criarOutraTurma()['aluno'];
        $this->actingAs($this->encarregado->user);

        $this->getJson('/api/v1/boletim', ['X-Educando' => (string) $outro->id])->assertNotFound();
    }

    public function test_guardian_switches_between_children_with_the_header(): void
    {
        $outra = $this->criarOutraTurma();
        $this->encarregado->educandos()->attach($outra['aluno']->id);
        $this->actingAs($this->encarregado->user);

        $this->getJson('/api/v1/turma-disciplinas', ['X-Educando' => (string) $outra['aluno']->id])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $outra['turma_disciplina']->id);
    }

    public function test_unlinking_keeps_the_guardian_account(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());

        $this->deleteJson("/api/v1/alunos/{$this->aluno->id}/encarregados/{$this->encarregado->id}")->assertNoContent();

        $this->assertCount(0, $this->aluno->encarregados);
        $this->assertModelExists($this->encarregado);
    }
}
