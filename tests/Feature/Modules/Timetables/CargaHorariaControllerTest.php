<?php

namespace Tests\Feature\Modules\Timetables;

use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Configuracao;
use App\Modules\Timetables\Enums\Turno;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

class CargaHorariaControllerTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    public function test_sums_teacher_workload_and_overtime_against_the_mandatory_load(): void
    {
        $this->criarCenario();
        Configuracao::factory()->create(['chave' => 'carga_lectiva_obrigatoria', 'valor' => '6']);
        $this->turmaDisciplina->turma->update(['turno' => Turno::Manha->value]);
        $this->turmaDisciplina->update(['carga_horaria' => 4]);

        $turmaNocturna = Turma::factory()->create([
            'ano_lectivo_id' => $this->turmaDisciplina->turma->ano_lectivo_id,
            'turno' => Turno::Noite->value,
        ]);
        TurmaDisciplina::factory()->create([
            'turma_id' => $turmaNocturna->id,
            'disciplina_id' => $this->turmaDisciplina->disciplina_id,
            'professor_id' => $this->professor->id,
            'carga_horaria' => 3,
        ]);

        $this->actingAs(User::factory()->secretaria()->create());

        $this->getJson('/api/v1/relatorios/carga-horaria')
            ->assertOk()
            ->assertJsonPath('data.carga_lectiva_obrigatoria', 6)
            ->assertJsonPath('data.docentes.0.total_tempos', 7)
            ->assertJsonPath('data.docentes.0.tempos_diurno', 4)
            ->assertJsonPath('data.docentes.0.tempos_nocturno', 3)
            ->assertJsonPath('data.docentes.0.horas_extra', 1)
            ->assertJsonPath('data.disciplinas.0.diurno.turmas', 1)
            ->assertJsonPath('data.disciplinas.0.nocturno.carga_semanal', 3)
            ->assertJsonPath('data.alertas.tempos_por_alocar', 7);
    }

    public function test_forbids_teachers_with_403(): void
    {
        $this->criarCenario();
        $this->actingAs($this->professor->user);

        $this->getJson('/api/v1/relatorios/carga-horaria')->assertForbidden();
    }
}
