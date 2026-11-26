<?php

namespace Tests\Feature\Modules\Academic;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

/**
 * Abertura do ano seguinte e renovação das matrículas em lote.
 */
class TransicaoAnoTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    public function test_the_next_year_is_opened_and_students_are_enrolled_in_bulk(): void
    {
        $this->criarCenario(9);
        $origem = AnoLectivo::query()->where('activo', true)->first();
        $director = User::factory()->comPerfil('director_escola')->create();

        $this->actingAs($this->professor->user)->postJson("/api/v1/anos-lectivos/{$origem->id}/transicao/abrir", ['ano' => 2027, 'data_inicio' => '2027-02-01', 'data_fim' => '2027-12-15'])->assertForbidden();

        $destino = $this->actingAs($director)->postJson("/api/v1/anos-lectivos/{$origem->id}/transicao/abrir", [
            'ano' => 2027, 'data_inicio' => '2027-02-01', 'data_fim' => '2027-12-15', 'copiar_turmas' => true, 'copiar_atribuicoes' => true,
        ])->assertSuccessful()->assertJsonPath('data.turmas_count', 1)->json('data');
        $this->actingAs($director)->postJson("/api/v1/anos-lectivos/{$origem->id}/transicao/abrir", ['ano' => 2027, 'data_inicio' => '2027-02-01', 'data_fim' => '2027-12-15'])->assertUnprocessable();

        $previa = $this->actingAs($director)->getJson("/api/v1/anos-lectivos/{$origem->id}/transicao/previa?destino_id={$destino['id']}")->assertOk()->json('data');
        $this->assertSame('pendente', $previa['alunos'][0]['accao']);
        $turmaDestino = $previa['turmas'][0]['id'];

        $this->actingAs($director)->postJson("/api/v1/anos-lectivos/{$origem->id}/transicao/executar", [
            'destino_id' => $destino['id'], 'activar_destino' => true,
            'decisoes' => [['matricula_id' => $previa['alunos'][0]['matricula_id'], 'accao' => 'matricular', 'turma_id' => $turmaDestino]],
        ])->assertOk()->assertJsonPath('data.matriculados', 1);

        $this->assertTrue(AnoLectivo::query()->find($destino['id'])->activo);
        $this->assertFalse($origem->refresh()->activo);
        $this->assertSame(2, Matricula::query()->where('aluno_id', $this->aluno->id)->count());
        $this->actingAs($director)->getJson("/api/v1/anos-lectivos/{$origem->id}/transicao/previa?destino_id={$destino['id']}")->assertJsonPath('data.alunos.0.accao', 'ja_matriculado');
    }
}
