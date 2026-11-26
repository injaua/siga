<?php

namespace Tests\Feature\Modules\Discipline;

use App\Modules\Audit\Models\RegistoAuditoria;
use App\Modules\Discipline\Models\Ocorrencia;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

/**
 * Ocorrências disciplinares (registo pelo professor, medidas pela direcção) e saúde escolar
 * (confidencial, cifrada e auditada).
 */
class DisciplinaSaudeTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarCenario();
    }

    public function test_teachers_record_incidents_and_the_direction_applies_measures(): void
    {
        $dados = ['aluno_id' => $this->aluno->id, 'data' => today()->toDateString(), 'tipo' => 'infraccao', 'gravidade' => 'leve', 'descricao' => 'Saiu da aula sem autorização.', 'medida' => 'suspensao'];

        $id = $this->actingAs($this->professor->user)->postJson('/api/v1/ocorrencias', $dados)->assertCreated()->assertJsonPath('data.estado', 'aberta')->json('data.id');
        $this->assertNull(Ocorrencia::query()->find($id)->medida);

        $director = User::factory()->comPerfil('director_escola')->create();
        $this->actingAs($director)->putJson("/api/v1/ocorrencias/{$id}", [...$dados, 'medida' => 'repreensao_escrita', 'estado' => 'em_processo'])->assertOk()->assertJsonPath('data.medida', 'repreensao_escrita');

        $this->actingAs($this->professor->user)->putJson("/api/v1/ocorrencias/{$id}", $dados)->assertUnprocessable();
        $this->actingAs($this->professor->user)->getJson('/api/v1/ocorrencias')->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($this->aluno->user)->getJson('/api/v1/ocorrencias/aluno')->assertOk()->assertJsonPath('data.0.medida', 'repreensao_escrita');
        $this->actingAs($this->aluno->user)->postJson('/api/v1/ocorrencias', $dados)->assertForbidden();

        $this->actingAs($director)->postJson("/api/v1/ocorrencias/{$id}/notificar", ['canal' => 'plataforma'])->assertUnprocessable();
    }

    public function test_health_records_are_confidential_encrypted_and_audited(): void
    {
        $saude = User::factory()->comPerfil('responsavel_saude')->create();

        $this->actingAs(User::factory()->comPerfil('director_escola')->create())->getJson("/api/v1/saude/fichas/{$this->aluno->id}")->assertForbidden();

        $this->actingAs($saude)->putJson("/api/v1/saude/fichas/{$this->aluno->id}", ['grupo_sanguineo' => 'O+', 'alergias' => 'Penicilina'])->assertSuccessful();
        $this->actingAs($saude)->postJson('/api/v1/saude/vacinas', ['aluno_id' => $this->aluno->id, 'vacina' => 'HPV', 'dose' => '1.ª', 'data' => today()->toDateString()])->assertCreated();
        $this->actingAs($saude)->postJson('/api/v1/saude/atendimentos', ['aluno_id' => $this->aluno->id, 'data_hora' => now()->toDateTimeString(), 'motivo' => 'Dor de cabeça'])->assertCreated();

        $this->actingAs($saude)->getJson("/api/v1/saude/fichas/{$this->aluno->id}")->assertOk()
            ->assertJsonPath('data.ficha.alergias', 'Penicilina')
            ->assertJsonCount(1, 'data.vacinas')
            ->assertJsonPath('data.atendimentos.0.motivo', 'Dor de cabeça');

        $this->assertNotSame('Penicilina', DB::table('fichas_saude')->value('alergias'));
        $this->assertTrue(RegistoAuditoria::query()->where('accao', 'saude.consultada')->exists());
        $this->actingAs($this->aluno->user)->getJson('/api/v1/saude/aluno')->assertOk()->assertJsonPath('data.ficha.grupo_sanguineo', 'O+');
    }
}
