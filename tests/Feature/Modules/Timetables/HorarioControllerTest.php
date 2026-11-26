<?php

namespace Tests\Feature\Modules\Timetables;

use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Identity\Models\User;
use App\Modules\Timetables\Enums\DiaSemana;
use App\Modules\Timetables\Enums\Turno;
use App\Modules\Timetables\Models\Horario;
use App\Modules\Timetables\Models\TempoLectivo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

class HorarioControllerTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    private TempoLectivo $primeiroTempo;

    private TempoLectivo $segundoTempo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->criarCenario();
        $this->turmaDisciplina->turma->update(['turno' => Turno::Manha->value, 'sala' => 'Sala 1']);
        $this->turmaDisciplina->update(['carga_horaria' => 2]);

        $this->primeiroTempo = TempoLectivo::factory()->em(Turno::Manha, 1, '07:00', '07:45')->create();
        $this->segundoTempo = TempoLectivo::factory()->em(Turno::Manha, 2, '07:50', '08:35')->create();
    }

    public function test_gestao_places_a_subject_in_the_timetable(): void
    {
        $this->actingAs(User::factory()->secretaria()->create());

        $this->postJson('/api/v1/horarios', $this->celula())
            ->assertCreated()
            ->assertJsonPath('data.turma_id', $this->turmaDisciplina->turma_id)
            ->assertJsonPath('data.dia_semana', DiaSemana::Segunda->value);

        $this->assertDatabaseCount('horarios', 1);
    }

    public function test_rejects_a_second_subject_in_an_occupied_slot_with_422(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());
        $this->alocar($this->turmaDisciplina);
        $outra = TurmaDisciplina::factory()->create(['turma_id' => $this->turmaDisciplina->turma_id]);

        $this->postJson('/api/v1/horarios', $this->celula(['turma_disciplina_id' => $outra->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tempo_lectivo_id');
    }

    public function test_rejects_a_teacher_in_two_classes_at_overlapping_times_with_422(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());
        $this->alocar($this->turmaDisciplina);

        $outraTurma = Turma::factory()->create([
            'ano_lectivo_id' => $this->turmaDisciplina->turma->ano_lectivo_id,
            'turno' => Turno::Tarde->value,
        ]);
        $mesmoProfessor = TurmaDisciplina::factory()->create(['turma_id' => $outraTurma->id, 'professor_id' => $this->professor->id]);
        $tempoSobreposto = TempoLectivo::factory()->em(Turno::Tarde, 1, '07:30', '08:15')->create();

        $this->postJson('/api/v1/horarios', $this->celula([
            'turma_disciplina_id' => $mesmoProfessor->id,
            'tempo_lectivo_id' => $tempoSobreposto->id,
        ]))->assertUnprocessable()->assertJsonValidationErrors('professor');
    }

    public function test_rejects_a_room_used_by_another_class_at_the_same_time_with_422(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());
        $this->alocar($this->turmaDisciplina);

        $outraTurma = Turma::factory()->create([
            'ano_lectivo_id' => $this->turmaDisciplina->turma->ano_lectivo_id,
            'turno' => Turno::Manha->value,
            'sala' => 'Laboratório',
        ]);
        $outra = TurmaDisciplina::factory()->create(['turma_id' => $outraTurma->id]);

        $this->postJson('/api/v1/horarios', $this->celula(['turma_disciplina_id' => $outra->id, 'sala' => 'sala 1']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sala');
    }

    public function test_rejects_exceeding_the_weekly_workload_with_422(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());
        $this->turmaDisciplina->update(['carga_horaria' => 1]);
        $this->alocar($this->turmaDisciplina);

        $this->postJson('/api/v1/horarios', $this->celula(['tempo_lectivo_id' => $this->segundoTempo->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('turma_disciplina_id');
    }

    public function test_rejects_a_period_from_another_shift_with_422(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());
        $tempoDaTarde = TempoLectivo::factory()->em(Turno::Tarde, 1, '12:30', '13:15')->create();

        $this->postJson('/api/v1/horarios', $this->celula(['tempo_lectivo_id' => $tempoDaTarde->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tempo_lectivo_id');
    }

    public function test_moves_a_lesson_to_another_period(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());
        $horario = $this->alocar($this->turmaDisciplina);

        $this->putJson("/api/v1/horarios/{$horario->id}", ['dia_semana' => DiaSemana::Terca->value, 'tempo_lectivo_id' => $this->segundoTempo->id])
            ->assertOk()
            ->assertJsonPath('data.dia_semana', DiaSemana::Terca->value)
            ->assertJsonPath('data.tempo_lectivo_id', $this->segundoTempo->id);
    }

    public function test_moving_a_lesson_does_not_count_against_its_own_workload(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());
        $this->turmaDisciplina->update(['carga_horaria' => 1]);
        $horario = $this->alocar($this->turmaDisciplina);

        $this->putJson("/api/v1/horarios/{$horario->id}", ['tempo_lectivo_id' => $this->segundoTempo->id])->assertOk();
    }

    public function test_forbids_a_teacher_from_editing_the_timetable_with_403(): void
    {
        $this->actingAs($this->professor->user);

        $this->postJson('/api/v1/horarios', $this->celula())->assertForbidden();
    }

    public function test_student_sees_own_class_timetable(): void
    {
        $this->alocar($this->turmaDisciplina);
        $this->actingAs($this->aluno->user);

        $this->getJson('/api/v1/horario')
            ->assertOk()
            ->assertJsonPath('data.tipo', 'turma')
            ->assertJsonPath('data.turma.id', $this->turmaDisciplina->turma_id)
            ->assertJsonCount(1, 'data.aulas')
            ->assertJsonCount(2, 'data.tempos');
    }

    public function test_forbids_a_student_from_viewing_another_class_timetable_with_403(): void
    {
        $outra = $this->criarOutraTurma();
        $this->actingAs($this->aluno->user);

        $this->getJson("/api/v1/turmas/{$outra['turma_disciplina']->turma_id}/horario")->assertForbidden();
    }

    public function test_teacher_sees_lessons_from_all_own_classes(): void
    {
        $this->alocar($this->turmaDisciplina);
        $outraTurma = Turma::factory()->create(['ano_lectivo_id' => $this->turmaDisciplina->turma->ano_lectivo_id, 'turno' => Turno::Manha->value]);
        $this->alocar(TurmaDisciplina::factory()->create(['turma_id' => $outraTurma->id, 'professor_id' => $this->professor->id]), $this->segundoTempo);
        $this->actingAs($this->professor->user);

        $this->getJson('/api/v1/horario')
            ->assertOk()
            ->assertJsonPath('data.tipo', 'professor')
            ->assertJsonPath('data.total_tempos', 2)
            ->assertJsonCount(2, 'data.aulas');
    }

    /**
     * @param  array<string, mixed>  $alteracoes
     * @return array<string, mixed>
     */
    private function celula(array $alteracoes = []): array
    {
        return [
            'turma_disciplina_id' => $this->turmaDisciplina->id,
            'dia_semana' => DiaSemana::Segunda->value,
            'tempo_lectivo_id' => $this->primeiroTempo->id,
            ...$alteracoes,
        ];
    }

    private function alocar(TurmaDisciplina $turmaDisciplina, ?TempoLectivo $tempo = null): Horario
    {
        return Horario::factory()->create([
            'turma_disciplina_id' => $turmaDisciplina->id,
            'dia_semana' => DiaSemana::Segunda,
            'tempo_lectivo_id' => ($tempo ?? $this->primeiroTempo)->id,
        ]);
    }
}
