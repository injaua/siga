<?php

namespace Tests\Feature\Modules\Timetables;

use App\Modules\Identity\Models\User;
use App\Modules\Timetables\Enums\Turno;
use App\Modules\Timetables\Models\Horario;
use App\Modules\Timetables\Models\TempoLectivo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TempoLectivoControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_a_period(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());

        $this->postJson('/api/v1/tempos-lectivos', ['turno' => 'Manhã', 'numero' => 1, 'hora_inicio' => '07:00', 'hora_fim' => '07:45'])
            ->assertCreated()
            ->assertJsonPath('data.hora_inicio', '07:00')
            ->assertJsonPath('data.hora_fim', '07:45');
    }

    public function test_rejects_a_period_ending_before_it_starts_with_422(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());

        $this->postJson('/api/v1/tempos-lectivos', ['turno' => 'Manhã', 'numero' => 1, 'hora_inicio' => '08:00', 'hora_fim' => '07:45'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('hora_fim');
    }

    public function test_rejects_overlapping_periods_in_the_same_shift_with_422(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());
        TempoLectivo::factory()->em(Turno::Manha, 1, '07:00', '07:45')->create();

        $this->postJson('/api/v1/tempos-lectivos', ['turno' => 'Manhã', 'numero' => 2, 'hora_inicio' => '07:30', 'hora_fim' => '08:15'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('hora_inicio');
    }

    public function test_allows_the_same_times_in_another_shift(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());
        TempoLectivo::factory()->em(Turno::Manha, 1, '07:00', '07:45')->create();

        $this->postJson('/api/v1/tempos-lectivos', ['turno' => 'Tarde', 'numero' => 1, 'hora_inicio' => '07:00', 'hora_fim' => '07:45'])
            ->assertCreated();
    }

    public function test_refuses_to_delete_a_period_in_use_with_422(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());
        $horario = Horario::factory()->create();

        $this->deleteJson("/api/v1/tempos-lectivos/{$horario->tempo_lectivo_id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tempo_lectivo');
    }

    public function test_forbids_secretaria_from_managing_periods_with_403(): void
    {
        $this->actingAs(User::factory()->secretaria()->create());

        $this->postJson('/api/v1/tempos-lectivos', ['turno' => 'Manhã', 'numero' => 1, 'hora_inicio' => '07:00', 'hora_fim' => '07:45'])
            ->assertForbidden();
    }
}
