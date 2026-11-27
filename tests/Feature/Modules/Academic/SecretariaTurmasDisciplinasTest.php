<?php

namespace Tests\Feature\Modules\Academic;

use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * A Secretaria consulta as turmas, as disciplinas e as atribuições, mas não as cria, altera nem elimina.
 */
class SecretariaTurmasDisciplinasTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_secretary_only_views_classes_and_subjects(): void
    {
        $turma = Turma::factory()->create();
        $disciplina = Disciplina::factory()->create();
        $atribuicao = TurmaDisciplina::factory()->create(['turma_id' => $turma->id]);

        foreach (['chefe_secretaria', 'funcionario_secretaria'] as $perfil) {
            $this->actingAs(User::factory()->comPerfil($perfil)->create());

            $this->getJson('/api/v1/turmas')->assertOk();
            $this->getJson('/api/v1/disciplinas')->assertOk();

            $this->postJson('/api/v1/turmas', ['nome' => '8.ª Z', 'classe' => 8])->assertForbidden();
            $this->deleteJson("/api/v1/turmas/{$turma->id}")->assertForbidden();
            $this->postJson('/api/v1/disciplinas', ['nome' => 'Nova'])->assertForbidden();
            $this->putJson("/api/v1/disciplinas/{$disciplina->id}", ['nome' => 'Outra'])->assertForbidden();
            $this->postJson('/api/v1/turma-disciplinas', ['turma_id' => $turma->id, 'disciplina_id' => $disciplina->id])->assertForbidden();
            $this->putJson("/api/v1/turma-disciplinas/{$atribuicao->id}", ['professor_id' => null])->assertForbidden();
            $this->deleteJson("/api/v1/turma-disciplinas/{$atribuicao->id}")->assertForbidden();
        }
    }
}
