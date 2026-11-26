<?php

namespace Tests\Feature\Modules\Schools;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\Turma;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Students\Models\Aluno;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cada escola tem os seus próprios dados operacionais, isolados das restantes.
 */
class MultiEscolaTest extends TestCase
{
    use RefreshDatabase;

    private Entidade $escolaA;

    private Entidade $escolaB;

    private Entidade $rede;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rede = Entidade::factory()->rede()->create();
        $this->escolaA = Entidade::factory()->naRede($this->rede)->create();
        $this->escolaB = Entidade::factory()->create();
    }

    public function test_school_staff_only_see_their_own_schools_data(): void
    {
        $alunoA = Aluno::factory()->create(['escola_id' => $this->escolaA->id]);
        $alunoB = Aluno::factory()->create(['escola_id' => $this->escolaB->id]);
        $this->actingAs(User::factory()->secretaria()->create(['entidade_id' => $this->escolaA->id]));

        $ids = collect($this->getJson('/api/v1/alunos')->assertOk()->json('data'))->pluck('id');

        $this->assertSame([$alunoA->id], $ids->all());
        $this->getJson("/api/v1/alunos/{$alunoB->id}")->assertNotFound();
        $this->deleteJson("/api/v1/alunos/{$alunoB->id}")->assertNotFound();
    }

    public function test_validation_rejects_records_from_another_school(): void
    {
        $turmaB = Turma::factory()->create([
            'escola_id' => $this->escolaB->id,
            'ano_lectivo_id' => AnoLectivo::factory()->activo()->create(['escola_id' => $this->escolaB->id])->id,
        ]);
        $this->actingAs(User::factory()->secretaria()->create(['entidade_id' => $this->escolaA->id]));

        $this->postJson('/api/v1/alunos', ['name' => 'Novo', 'email' => 'novo@siga.test', 'turma_id' => $turmaB->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('turma_id');
    }

    public function test_new_records_belong_to_the_current_school_and_names_are_unique_per_school(): void
    {
        Disciplina::factory()->create(['escola_id' => $this->escolaB->id, 'nome' => 'Matemática', 'codigo' => 'MAT']);
        $this->actingAs(User::factory()->adminEscola()->create(['entidade_id' => $this->escolaA->id]));

        $id = $this->postJson('/api/v1/disciplinas', ['nome' => 'Matemática', 'codigo' => 'MAT'])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('disciplinas', ['id' => $id, 'escola_id' => $this->escolaA->id]);
    }

    public function test_network_supervisors_consult_a_school_of_their_network_selected_in_the_header(): void
    {
        $alunoA = Aluno::factory()->create(['escola_id' => $this->escolaA->id]);
        $supervisor = User::factory()->comPerfil('supervisor_rede')->create(['entidade_id' => $this->rede->id]);
        $this->actingAs($supervisor);

        $this->getJson('/api/v1/alunos')->assertStatus(409);

        $this->getJson('/api/v1/alunos', ['X-Escola' => $this->escolaA->id])
            ->assertOk()
            ->assertJsonPath('data.0.id', $alunoA->id);

        // A escola B não pertence à rede do supervisor.
        $this->getJson('/api/v1/alunos', ['X-Escola' => $this->escolaB->id])->assertStatus(409);

        // Consulta apenas: não regista alunos.
        $this->postJson('/api/v1/alunos', ['name' => 'X', 'email' => 'x@siga.test'], ['X-Escola' => $this->escolaA->id])->assertForbidden();
    }

    public function test_options_list_the_schools_available_to_a_network(): void
    {
        $this->actingAs(User::factory()->comPerfil('rede_admin')->create(['entidade_id' => $this->rede->id]));

        $this->getJson('/api/v1/opcoes')
            ->assertOk()
            ->assertJsonPath('data.escola_actual', null)
            ->assertJsonPath('data.escolas.0.id', $this->escolaA->id)
            ->assertJsonCount(1, 'data.escolas');

        $this->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.tipo', 'jurisdicao')
            ->assertJsonPath('data.total_escolas', 1)
            ->assertJsonPath('data.total_redes', 1);
    }

    public function test_admin_configures_each_school_with_its_own_settings(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $configuracao = fn (Entidade $escola, string $nome) => [
            'escola_nome' => $nome,
            'escola_provincia' => 'Maputo',
            'escola_distrito' => 'Namaacha',
            'escola_zip' => 'ZIP '.$nome,
            'trimestre_actual' => 2,
            'carga_lectiva_obrigatoria' => 24,
        ];

        $this->putJson('/api/v1/configuracoes', $configuracao($this->escolaA, 'Escola A'))->assertStatus(409);

        $this->putJson('/api/v1/configuracoes', $configuracao($this->escolaA, 'Escola A'), ['X-Escola' => $this->escolaA->id])
            ->assertOk()
            ->assertJsonPath('data.trimestre_actual', '2');

        $this->getJson('/api/v1/configuracoes', ['X-Escola' => $this->escolaB->id])
            ->assertOk()
            ->assertJsonPath('data.trimestre_actual', '1')
            ->assertJsonPath('data.escola_zip', null);

        $this->assertSame('ZIP Escola A', $this->escolaA->refresh()->zip);
        $this->assertSame('Escola A', $this->escolaA->nome);
    }
}
