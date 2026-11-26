<?php

namespace Tests\Feature\Modules\Assessments;

use App\Modules\Assessments\Models\Submissao;
use App\Modules\Assessments\Models\Tarefa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

class SubmissaoControllerTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->criarCenario();
    }

    public function test_enrolled_student_submits_a_file_before_the_deadline(): void
    {
        Storage::fake();
        $this->actingAs($this->aluno->user);
        $tarefa = Tarefa::factory()->create(['aula_id' => $this->aula->id]);

        $this->post("/api/v1/tarefas/{$tarefa->id}/submissoes", [
            'ficheiro' => UploadedFile::fake()->create('resposta.pdf', 100, 'application/pdf'),
        ], ['Accept' => 'application/json'])
            ->assertCreated()
            ->assertJsonPath('data.nome_original', 'resposta.pdf')
            ->assertJsonPath('data.avaliada', false);

        $submissao = Submissao::query()->sole();
        Storage::assertExists($submissao->ficheiro);
    }

    public function test_rejects_submission_after_the_deadline_with_422(): void
    {
        $this->actingAs($this->aluno->user);
        $tarefa = Tarefa::factory()->expirada()->create(['aula_id' => $this->aula->id]);

        $this->postJson("/api/v1/tarefas/{$tarefa->id}/submissoes", ['resposta' => 'Atrasada'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tarefa');
    }

    public function test_rejects_resubmission_after_grading_with_422(): void
    {
        $this->actingAs($this->aluno->user);
        $tarefa = Tarefa::factory()->create(['aula_id' => $this->aula->id]);
        Submissao::factory()->create([
            'tarefa_id' => $tarefa->id,
            'aluno_id' => $this->aluno->id,
            'nota' => 15,
            'avaliado_em' => now(),
        ]);

        $this->postJson("/api/v1/tarefas/{$tarefa->id}/submissoes", ['resposta' => 'Nova versão'])
            ->assertUnprocessable();
    }

    public function test_forbids_students_of_another_class_with_403(): void
    {
        $this->actingAs($this->criarOutraTurma()['aluno']->user);
        $tarefa = Tarefa::factory()->create(['aula_id' => $this->aula->id]);

        $this->postJson("/api/v1/tarefas/{$tarefa->id}/submissoes", ['resposta' => 'Olá'])->assertForbidden();
    }

    public function test_professor_grades_a_submission_and_the_student_sees_the_result(): void
    {
        $tarefa = Tarefa::factory()->create(['aula_id' => $this->aula->id]);
        $submissao = Submissao::factory()->create(['tarefa_id' => $tarefa->id, 'aluno_id' => $this->aluno->id]);

        $this->actingAs($this->professor->user);
        $this->putJson("/api/v1/submissoes/{$submissao->id}", ['nota' => 16.5, 'feedback' => 'Muito bem'])
            ->assertOk()
            ->assertJsonPath('data.avaliada', true);

        $this->actingAs($this->aluno->user);
        $this->getJson("/api/v1/tarefas/{$tarefa->id}")
            ->assertOk()
            ->assertJsonPath('data.minha_submissao.nota', 16.5)
            ->assertJsonPath('data.minha_submissao.feedback', 'Muito bem');
    }

    public function test_forbids_students_from_grading_with_403(): void
    {
        $tarefa = Tarefa::factory()->create(['aula_id' => $this->aula->id]);
        $submissao = Submissao::factory()->create(['tarefa_id' => $tarefa->id, 'aluno_id' => $this->aluno->id]);

        $this->actingAs($this->aluno->user);

        $this->putJson("/api/v1/submissoes/{$submissao->id}", ['nota' => 20])->assertForbidden();
    }

    public function test_professor_lists_every_student_with_or_without_submission(): void
    {
        $tarefa = Tarefa::factory()->create(['aula_id' => $this->aula->id]);
        $semSubmissao = $this->matricularNovoAluno($this->turmaDisciplina->turma);
        Submissao::factory()->create(['tarefa_id' => $tarefa->id, 'aluno_id' => $this->aluno->id]);

        $this->actingAs($this->professor->user);

        $resposta = $this->getJson("/api/v1/tarefas/{$tarefa->id}/submissoes")->assertOk()->json('data');

        $porAluno = collect($resposta)->keyBy('aluno_id');
        $this->assertNotNull($porAluno[$this->aluno->id]['submissao']);
        $this->assertNull($porAluno[$semSubmissao->id]['submissao']);
    }
}
