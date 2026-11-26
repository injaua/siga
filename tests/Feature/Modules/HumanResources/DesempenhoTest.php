<?php

namespace Tests\Feature\Modules\HumanResources;

use App\Modules\Grades\Models\Nota;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

/**
 * Avaliação de desempenho: critérios, menção, homologação com prémio, consulta pelo avaliado e
 * quadro de honra dos alunos.
 */
class DesempenhoTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    public function test_teachers_are_assessed_homologated_and_see_their_assessment(): void
    {
        $this->criarCenario();
        $adjunto = User::factory()->comPerfil('director_adjunto_pedagogico')->create();
        $criterios = ['planificacao' => 5, 'leccionacao' => 4, 'avaliacao' => 5, 'assiduidade' => 5, 'relacao' => 4, 'participacao' => 4];

        $this->actingAs($adjunto)->postJson('/api/v1/desempenho', ['professor_id' => $this->professor->id, 'ano' => 2026, 'criterios' => ['planificacao' => 5]])
            ->assertUnprocessable()->assertJsonValidationErrors('criterios');
        $avaliacao = $this->actingAs($adjunto)->postJson('/api/v1/desempenho', ['professor_id' => $this->professor->id, 'ano' => 2026, 'criterios' => $criterios])
            ->assertCreated()->assertJsonPath('data.classificacao', '18.0')->assertJsonPath('data.mencao', 'Excelente')->json('data.id');
        $this->actingAs($adjunto)->postJson('/api/v1/desempenho', ['professor_id' => $this->professor->id, 'ano' => 2026, 'criterios' => $criterios])->assertUnprocessable();

        $this->actingAs($adjunto)->postJson("/api/v1/desempenho/{$avaliacao}/homologar")->assertForbidden();
        $this->actingAs(User::factory()->comPerfil('director_escola')->create())
            ->postJson("/api/v1/desempenho/{$avaliacao}/homologar", ['premiado' => true, 'premio' => 'Professor do ano'])->assertOk()->assertJsonPath('data.estado', 'homologada');
        $this->actingAs($adjunto)->putJson("/api/v1/desempenho/{$avaliacao}", ['professor_id' => $this->professor->id, 'ano' => 2026, 'criterios' => $criterios])->assertUnprocessable();

        $this->actingAs($this->professor->user)->getJson('/api/v1/desempenho/minhas')->assertOk()->assertJsonPath('data.0.premio', 'Professor do ano');
        $this->actingAs($this->professor->user)->postJson("/api/v1/desempenho/{$avaliacao}/comentar", ['comentario_avaliado' => 'Concordo.'])->assertOk();
        $this->actingAs($adjunto)->postJson("/api/v1/desempenho/{$avaliacao}/comentar", ['comentario_avaliado' => 'x'])->assertForbidden();
    }

    public function test_the_honour_roll_lists_the_best_students_of_each_class(): void
    {
        $this->criarCenario();
        foreach ([1, 2, 3] as $trimestre) {
            foreach (['ACS' => 1, 'AT' => 1] as $tipo => $numero) {
                Nota::factory()->create(['aluno_id' => $this->aluno->id, 'turma_disciplina_id' => $this->turmaDisciplina->id, 'trimestre' => $trimestre, 'tipo' => $tipo, 'numero' => $numero, 'valor' => 17]);
            }
        }

        $this->actingAs(User::factory()->comPerfil('director_escola')->create())->getJson('/api/v1/desempenho/quadro-honra')->assertOk()
            ->assertJsonPath('data.0.alunos.0.aluno', $this->aluno->user->name);
    }
}
