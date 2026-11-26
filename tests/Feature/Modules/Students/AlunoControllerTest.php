<?php

namespace Tests\Feature\Modules\Students;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Turma;
use App\Modules\Identity\Models\User;
use App\Modules\Teachers\Models\Professor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlunoControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_secretaria_registers_a_student_with_account_and_enrolment(): void
    {
        $turma = Turma::factory()->create(['ano_lectivo_id' => AnoLectivo::factory()->activo()->create(['ano' => 2026])->id]);
        $this->actingAs(User::factory()->secretaria()->create());

        $this->postJson('/api/v1/alunos', [
            'name' => 'Graça Macuácua',
            'email' => 'graca@siga.test',
            'sexo' => 'F',
            'turma_id' => $turma->id,
        ])
            ->assertCreated()
            ->assertJsonPath('data.numero_matricula', '20260001')
            ->assertJsonPath('data.matricula_actual.turma_id', $turma->id);

        $this->assertTrue(User::query()->where('email', 'graca@siga.test')->firstOrFail()->temPerfil('aluno'));
        $this->assertDatabaseHas('matriculas', ['turma_id' => $turma->id, 'ano_lectivo_id' => $turma->ano_lectivo_id]);
    }

    public function test_rejects_duplicate_email_with_422(): void
    {
        User::factory()->create(['email' => 'repetido@siga.test']);
        $this->actingAs(User::factory()->adminEscola()->create());

        $this->postJson('/api/v1/alunos', ['name' => 'Novo', 'email' => 'repetido@siga.test'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_forbids_professors_with_403(): void
    {
        $this->actingAs(Professor::factory()->create()->user);

        $this->getJson('/api/v1/alunos')->assertForbidden();
    }

    public function test_forbids_secretaria_from_managing_users_with_403(): void
    {
        $this->actingAs(User::factory()->secretaria()->create());

        $this->getJson('/api/v1/users')->assertForbidden();
    }
}
