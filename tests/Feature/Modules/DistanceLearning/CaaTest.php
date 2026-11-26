<?php

namespace Tests\Feature\Modules\DistanceLearning;

use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

/**
 * Centro de Apoio à Aprendizagem: módulos, entregas, tutorias, avaliações e resultados.
 */
class CaaTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    public function test_modules_are_delivered_assessed_and_results_reach_the_student(): void
    {
        $this->criarCenario(10);
        $gestor = User::factory()->comPerfil('gestor_caa')->create();

        $modulo = $this->actingAs($gestor)->postJson('/api/v1/caa/modulos', ['disciplina_id' => $this->turmaDisciplina->disciplina_id, 'classe' => 10, 'numero' => 1, 'titulo' => 'Módulo 1: Funções'])
            ->assertCreated()->json('data.id');
        $this->actingAs($gestor)->postJson('/api/v1/caa/tutorias', ['classe' => 10, 'tipo' => 'tutoria', 'tema' => 'Funções lineares', 'data' => today()->addDays(2)->toDateString()])->assertCreated();

        $this->actingAs($gestor)->postJson("/api/v1/caa/modulos/{$modulo}/entregas", ['alunos' => [$this->aluno->id]])->assertOk()->assertJsonPath('data.entregues', 1);
        $this->actingAs($gestor)->postJson("/api/v1/caa/modulos/{$modulo}/entregas", ['alunos' => [$this->aluno->id]])->assertJsonPath('data.entregues', 0);

        $this->actingAs($gestor)->putJson("/api/v1/caa/modulos/{$modulo}/avaliacoes", ['data' => today()->toDateString(), 'avaliacoes' => [['aluno_id' => $this->aluno->id, 'nota' => 14]]])->assertOk();
        $this->actingAs($this->aluno->user)->getJson('/api/v1/caa/aluno')->assertOk()
            ->assertJsonCount(1, 'data.modulos')->assertJsonCount(1, 'data.tutorias')->assertJsonCount(0, 'data.resultados');

        $this->actingAs($gestor)->postJson("/api/v1/caa/modulos/{$modulo}/avaliacoes/entregar")->assertJsonPath('data.entregues', 1);
        $this->actingAs($this->aluno->user)->getJson('/api/v1/caa/aluno')->assertJsonPath('data.resultados.0.nota', '14.0');
        $this->actingAs($this->professor->user)->getJson('/api/v1/caa/resumo')->assertForbidden();
    }
}
