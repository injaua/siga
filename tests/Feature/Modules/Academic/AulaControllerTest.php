<?php

namespace Tests\Feature\Modules\Academic;

use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

class AulaControllerTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->criarCenario();
    }

    /**
     * @var array<string, string>
     */
    private array $dados = ['titulo' => 'Célula', 'data' => '2026-03-10'];

    public function test_professor_creates_a_lesson_for_own_subject(): void
    {
        $this->actingAs($this->professor->user);

        $this->postJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/aulas", $this->dados)
            ->assertCreated()
            ->assertJsonPath('data.titulo', 'Célula');
    }

    public function test_forbids_admin_from_teaching_with_403(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());

        $this->postJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/aulas", $this->dados)->assertForbidden();
    }

    public function test_forbids_students_from_creating_lessons_with_403(): void
    {
        $this->actingAs($this->aluno->user);

        $this->postJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/aulas", $this->dados)->assertForbidden();
    }

    public function test_student_views_lesson_of_own_class(): void
    {
        $this->actingAs($this->aluno->user);

        $this->getJson("/api/v1/aulas/{$this->aula->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $this->aula->id);
    }

    public function test_professor_records_attendance(): void
    {
        $this->actingAs($this->professor->user);

        $this->putJson("/api/v1/aulas/{$this->aula->id}/presencas", [
            'presencas' => [['aluno_id' => $this->aluno->id, 'status' => 'falta']],
        ])
            ->assertOk()
            ->assertJsonPath('data.0.status', 'falta');
    }
}
