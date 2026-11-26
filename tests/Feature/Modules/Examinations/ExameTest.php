<?php

namespace Tests\Feature\Modules\Examinations;

use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

class ExameTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    public function test_exams_avoid_overlaps_enrol_the_class_and_record_results(): void
    {
        $this->criarCenario(12);
        $turma = $this->turmaDisciplina->turma;
        $this->actingAs(User::factory()->comPerfil('coordenador_exames')->create());
        $exame = fn (array $extra = []) => $this->postJson('/api/v1/exames', [
            'ano_lectivo_id' => $turma->ano_lectivo_id, 'disciplina_id' => $this->turmaDisciplina->disciplina_id, 'classe' => 12,
            'epoca' => 'normal', 'data' => today()->subDay()->toDateString(), 'hora_inicio' => '08:00', 'duracao' => 120,
            'vigilantes' => [$this->professor->id], ...$extra,
        ]);

        $id = $exame()->assertCreated()->json('data.id');
        $exame(['hora_inicio' => '09:00'])->assertUnprocessable()->assertJsonValidationErrors('hora_inicio');
        $exame(['classe' => 11, 'hora_inicio' => '09:00'])->assertUnprocessable()->assertJsonValidationErrors('vigilantes');

        $this->postJson("/api/v1/exames/{$id}/inscricoes")->assertOk()->assertJsonPath('data.inscritos', 1);

        // O vigilante regista a presença, mas não lança notas.
        $this->actingAs($this->professor->user)->putJson("/api/v1/exames/{$id}/resultados", ['linhas' => [['aluno_id' => $this->aluno->id, 'presente' => true, 'nota' => 18]]])->assertOk();
        $this->getJson("/api/v1/exames/{$id}/inscricoes")->assertJsonPath('data.0.presente', true)->assertJsonPath('data.0.nota', null);

        $this->actingAs(User::factory()->comPerfil('coordenador_exames')->create())
            ->putJson("/api/v1/exames/{$id}/resultados", ['linhas' => [['aluno_id' => $this->aluno->id, 'presente' => true, 'nota' => 14.5]]])
            ->assertOk()->assertJsonPath('data.estado', 'realizado');

        $this->actingAs($this->aluno->user)->getJson('/api/v1/exames/meus')->assertOk()->assertJsonPath('data.0.nota', '14.5');
    }
}
