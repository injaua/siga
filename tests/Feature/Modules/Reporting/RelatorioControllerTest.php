<?php

namespace Tests\Feature\Modules\Reporting;

use App\Modules\Academic\Models\Aula;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Attendance\Models\Presenca;
use App\Modules\Grades\Enums\TipoNota;
use App\Modules\Grades\Models\Nota;
use App\Modules\Identity\Models\User;
use App\Modules\Students\Models\Aluno;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

class RelatorioControllerTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    private function lancarMedia(Aluno $aluno, int $valor): void
    {
        foreach ([[TipoNota::Acs, 1], [TipoNota::At, 1]] as [$tipo, $numero]) {
            Nota::factory()->create([
                'aluno_id' => $aluno->id,
                'turma_disciplina_id' => $this->turmaDisciplina->id,
                'tipo' => $tipo,
                'numero' => $numero,
                'valor' => $valor,
            ]);
        }
    }

    public function test_desempenho_reports_the_pass_rate_per_subject(): void
    {
        $this->criarCenario();
        $this->turmaDisciplina->disciplina->update(['nome' => 'Biologia']);
        $this->lancarMedia($this->aluno, 14);
        $this->lancarMedia($this->matricularNovoAluno($this->turmaDisciplina->turma), 7);
        TurmaDisciplina::factory()->create([
            'turma_id' => $this->turmaDisciplina->turma_id,
            'disciplina_id' => Disciplina::factory()->create(['nome' => 'Zoologia'])->id,
        ]);

        $this->actingAs(User::factory()->secretaria()->create());

        $this->getJson("/api/v1/relatorios/turmas/{$this->turmaDisciplina->turma_id}/desempenho?trimestre=1")
            ->assertOk()
            ->assertJsonCount(2, 'data.disciplinas')
            ->assertJsonPath('data.disciplinas.0.avaliados', 2)
            ->assertJsonPath('data.disciplinas.0.positivos', 1)
            ->assertJsonPath('data.disciplinas.0.aproveitamento', 50);
    }

    public function test_frequencia_sums_absences_across_subjects(): void
    {
        $this->criarCenario();
        $outraDisciplina = TurmaDisciplina::factory()->create(['turma_id' => $this->turmaDisciplina->turma_id]);
        Presenca::factory()->create(['aluno_id' => $this->aluno->id, 'aula_id' => $this->aula->id, 'status' => 'falta']);
        Presenca::factory()->create([
            'aluno_id' => $this->aluno->id,
            'aula_id' => Aula::factory()->create(['turma_disciplina_id' => $outraDisciplina->id])->id,
            'status' => 'falta_justificada',
        ]);

        $this->actingAs(User::factory()->secretaria()->create());

        $this->getJson("/api/v1/relatorios/turmas/{$this->turmaDisciplina->turma_id}/frequencia")
            ->assertOk()
            ->assertJsonCount(2, 'data.disciplinas')
            ->assertJsonPath('data.alunos.0.total_faltas', 2)
            ->assertJsonPath('data.alunos.0.total_justificadas', 1);
    }

    public function test_lista_nominal_counts_students_by_sex(): void
    {
        $this->criarCenario();
        $this->aluno->update(['sexo' => 'F']);

        $this->actingAs(User::factory()->adminEscola()->create());

        $this->getJson("/api/v1/relatorios/turmas/{$this->turmaDisciplina->turma_id}/lista-nominal")
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.mulheres', 1);
    }
}
