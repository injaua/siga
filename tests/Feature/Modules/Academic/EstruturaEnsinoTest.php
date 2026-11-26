<?php

namespace Tests\Feature\Modules\Academic;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\NivelEnsino;
use App\Modules\Academic\Models\Turma;
use App\Modules\Identity\Models\User;
use Database\Factories\EntidadeFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

/**
 * A administração da escola regista os níveis de ensino (primário, secundário), os dois ciclos
 * de cada um e as classes; todos os perfis da escola vêem o nível de ensino e o ciclo das turmas.
 */
class EstruturaEnsinoTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    /**
     * @return array{nivel: string, ciclos: list<array{ciclo: int, classe_inicial: int, classe_final: int}>}
     */
    private function nivel(string $nivel, int $inicioPrimeiro, int $fimPrimeiro, int $inicioSegundo, int $fimSegundo): array
    {
        return ['nivel' => $nivel, 'ciclos' => [
            ['ciclo' => 1, 'classe_inicial' => $inicioPrimeiro, 'classe_final' => $fimPrimeiro],
            ['ciclo' => 2, 'classe_inicial' => $inicioSegundo, 'classe_final' => $fimSegundo],
        ]];
    }

    public function test_school_admin_registers_primary_and_secondary_with_two_cycles_each(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());

        $this->putJson('/api/v1/ensino', ['niveis' => [
            $this->nivel('secundario', 7, 9, 10, 12),
            $this->nivel('primario', 1, 3, 4, 6),
        ]])
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.nivel', 'primario')
            ->assertJsonPath('data.0.ciclos.1.label', 'II Ciclo')
            ->assertJsonPath('data.0.ciclos.1.classes', [4, 5, 6])
            ->assertJsonPath('data.1.label', 'Ensino Secundário')
            ->assertJsonPath('data.1.ciclos.0.classes', [7, 8, 9]);

        $this->assertDatabaseHas('entidades', ['id' => EntidadeFactory::escolaPadrao()->id, 'nivel_ensino' => 'Ensino Primário e Ensino Secundário']);
        $this->assertDatabaseHas('registos_auditoria', ['accao' => 'ensino.actualizado']);
    }

    public function test_cycles_must_be_consecutive_and_types_cannot_share_classes(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());

        $this->putJson('/api/v1/ensino', ['niveis' => [$this->nivel('secundario', 7, 9, 11, 12)]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('niveis.0.ciclos');

        $this->putJson('/api/v1/ensino', ['niveis' => [$this->nivel('primario', 1, 3, 4, 7), $this->nivel('secundario', 7, 9, 10, 12)]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('niveis');

        $this->putJson('/api/v1/ensino', ['niveis' => [['nivel' => 'primario', 'ciclos' => [['ciclo' => 1, 'classe_inicial' => 1, 'classe_final' => 6]]]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('niveis.0.ciclos');

        $this->assertDatabaseCount('niveis_ensino', 0);
    }

    public function test_classes_with_classes_in_use_cannot_be_removed(): void
    {
        Turma::factory()->create(['classe' => 8, 'ano_lectivo_id' => AnoLectivo::factory()->activo()]);
        $this->actingAs(User::factory()->adminEscola()->create());

        $this->putJson('/api/v1/ensino', ['niveis' => [$this->nivel('primario', 1, 3, 4, 6)]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('niveis');

        $this->assertDatabaseCount('niveis_ensino', 0);
    }

    public function test_every_school_profile_sees_the_structure_but_only_the_admin_changes_it(): void
    {
        NivelEnsino::factory()->comCiclosPadrao()->create();
        $this->criarCenario(classe: 8);

        $this->actingAs($this->aluno->user);
        $this->getJson('/api/v1/opcoes')
            ->assertOk()
            ->assertJsonPath('data.ensino.0.nivel', 'secundario')
            ->assertJsonPath('data.ensino.0.ciclos.0.classes', [7, 8, 9]);

        $this->actingAs($this->professor->user);
        $this->getJson('/api/v1/ensino')->assertOk()->assertJsonCount(1, 'data');
        $this->putJson('/api/v1/ensino', ['niveis' => []])->assertForbidden();
    }

    public function test_classes_show_their_type_and_cycle_and_only_offered_classes_are_accepted(): void
    {
        NivelEnsino::factory()->comCiclosPadrao()->create();
        $ano = AnoLectivo::factory()->activo()->create();
        Turma::factory()->create(['ano_lectivo_id' => $ano->id, 'classe' => 8, 'nome' => '8ª A']);
        Turma::factory()->create(['ano_lectivo_id' => $ano->id, 'classe' => 11, 'nome' => '11ª A']);
        $this->actingAs(User::factory()->adminEscola()->create());

        $this->getJson('/api/v1/turmas?nivel_ensino=secundario&ciclo=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nome', '11ª A')
            ->assertJsonPath('data.0.ensino', ['nivel' => 'secundario', 'nivel_label' => 'Ensino Secundário', 'ciclo' => 2, 'ciclo_label' => 'II Ciclo']);

        $this->postJson('/api/v1/turmas', ['ano_lectivo_id' => $ano->id, 'nome' => '3ª A', 'classe' => 3])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('classe');

        $this->postJson('/api/v1/turmas', ['ano_lectivo_id' => $ano->id, 'nome' => '9ª A', 'classe' => 9])
            ->assertCreated()
            ->assertJsonPath('data.ensino.ciclo_label', 'I Ciclo');
    }
}
