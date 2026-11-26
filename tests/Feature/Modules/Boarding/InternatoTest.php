<?php

namespace Tests\Feature\Modules\Boarding;

use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

/**
 * Internato: quartos com capacidade e sexo, alojamento dos alunos, saídas e regressos.
 */
class InternatoTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    public function test_students_are_housed_within_capacity_and_their_exits_are_controlled(): void
    {
        $this->criarCenario();
        $this->aluno->update(['sexo' => 'F']);
        $adjunto = User::factory()->comPerfil('director_adjunto_internato')->create();
        $this->actingAs($this->professor->user)->getJson('/api/v1/internato/resumo')->assertForbidden();

        $quartoM = $this->actingAs($adjunto)->postJson('/api/v1/internato/quartos', ['nome' => 'Q1', 'capacidade' => 1, 'sexo' => 'M'])->assertCreated()->json('data.id');
        $quartoF = $this->actingAs($adjunto)->postJson('/api/v1/internato/quartos', ['nome' => 'Q2', 'capacidade' => 1, 'sexo' => 'F'])->assertCreated()->json('data.id');

        $alojar = fn (int $quarto, int $aluno) => $this->actingAs($adjunto)->postJson('/api/v1/internato/alojamentos', ['aluno_id' => $aluno, 'quarto_id' => $quarto, 'data_entrada' => today()->toDateString()]);
        $alojar($quartoM, $this->aluno->id)->assertUnprocessable()->assertJsonValidationErrors('quarto_id');
        $alojar($quartoF, $this->aluno->id)->assertCreated();
        $alojar($quartoF, $this->aluno->id)->assertUnprocessable()->assertJsonValidationErrors('aluno_id');
        $outra = $this->matricularNovoAluno($this->turmaDisciplina->turma);
        $outra->update(['sexo' => 'F']);
        $alojar($quartoF, $outra->id)->assertUnprocessable()->assertJsonValidationErrors('quarto_id');

        $saida = $this->actingAs($adjunto)->postJson('/api/v1/internato/saidas', [
            'aluno_id' => $this->aluno->id, 'saida_em' => now()->subDay()->toDateTimeString(), 'regresso_previsto' => now()->subHour()->toDateTimeString(),
            'motivo' => 'Fim-de-semana', 'autorizado_por' => 'Mãe',
        ])->assertCreated()->json('data.id');
        $this->actingAs($adjunto)->getJson('/api/v1/internato/resumo')->assertOk()
            ->assertJsonPath('data.internos', 1)->assertJsonPath('data.fora', 1)->assertJsonPath('data.regressos_atrasados', 1)->assertJsonPath('data.lugares_livres', 1);

        $this->actingAs($adjunto)->postJson("/api/v1/internato/saidas/{$saida}/regresso")->assertOk();
        $this->actingAs($adjunto)->postJson('/api/v1/internato/supervisoes', ['data' => today()->toDateString(), 'area' => 'Balneários', 'estado' => 'problema'])->assertCreated();
        $this->actingAs($adjunto)->getJson('/api/v1/internato/resumo')->assertJsonPath('data.fora', 0)->assertJsonPath('data.supervisoes_com_problema', 1);
    }
}
