<?php

namespace Tests\Feature\Modules\Calendar;

use App\Modules\Calendar\Models\Evento;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgendaTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_user_sees_the_events_for_their_audience(): void
    {
        Evento::factory()->create(['titulo' => 'Feriado', 'publico' => 'todos']);
        Evento::factory()->create(['titulo' => 'Conselho de notas', 'publico' => 'professores']);
        Evento::factory()->create(['titulo' => 'Reunião de pais', 'publico' => 'encarregados']);

        $titulos = fn (User $user) => collect($this->actingAs($user)->getJson('/api/v1/agenda')->assertOk()->json('data'))->pluck('titulo')->sort()->values()->all();

        $this->assertSame(['Feriado', 'Reunião de pais'], $titulos(User::factory()->comPerfil('encarregado')->create()));
        $this->assertCount(3, $titulos(User::factory()->comPerfil('director_escola')->create()));

        $this->actingAs(User::factory()->comPerfil('aluno')->create())
            ->postJson('/api/v1/agenda', ['titulo' => 'X', 'tipo' => 'outro', 'inicio' => now()->toDateTimeString(), 'publico' => 'todos'])
            ->assertForbidden();
    }
}
