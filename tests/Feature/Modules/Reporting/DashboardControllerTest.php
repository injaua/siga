<?php

namespace Tests\Feature\Modules\Reporting;

use App\Modules\Assessments\Models\Tarefa;
use App\Modules\Attendance\Models\Presenca;
use App\Modules\Grades\Enums\TipoNota;
use App\Modules\Grades\Models\Nota;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->criarCenario();
    }

    public function test_gestao_receives_school_totals(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.alunos_matriculados', 1)
            ->assertJsonPath('data.total_professores', 1)
            ->assertJsonPath('data.total_turmas', 1);
    }

    public function test_professor_receives_assigned_classes_and_pending_corrections(): void
    {
        $tarefa = Tarefa::factory()->create(['aula_id' => $this->aula->id]);
        $tarefa->submissoes()->create(['aluno_id' => $this->aluno->id, 'resposta' => 'x']);
        $this->actingAs($this->professor->user);

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonCount(1, 'data.turmas_atribuidas')
            ->assertJsonPath('data.submissoes_por_corrigir', 1);
    }

    public function test_student_receives_average_absences_and_pending_tasks(): void
    {
        foreach ([[TipoNota::Acs, 1, 14], [TipoNota::Acs, 2, 14], [TipoNota::At, 1, 11]] as [$tipo, $numero, $valor]) {
            Nota::factory()->create([
                'aluno_id' => $this->aluno->id,
                'turma_disciplina_id' => $this->turmaDisciplina->id,
                'tipo' => $tipo,
                'numero' => $numero,
                'valor' => $valor,
            ]);
        }
        Presenca::factory()->create(['aluno_id' => $this->aluno->id, 'aula_id' => $this->aula->id, 'status' => 'falta']);
        Tarefa::factory()->create(['aula_id' => $this->aula->id]);

        $this->actingAs($this->aluno->user);

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.matriculado', true)
            ->assertJsonPath('data.media_geral', 13)
            ->assertJsonPath('data.total_faltas', 1)
            ->assertJsonPath('data.tarefas_pendentes', 1);
    }
}
