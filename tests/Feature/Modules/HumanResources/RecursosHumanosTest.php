<?php

namespace Tests\Feature\Modules\HumanResources;

use App\Modules\HumanResources\Models\Ausencia;
use App\Modules\HumanResources\Models\FaltaFuncionario;
use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\HumanResources\Models\Vaga;
use App\Modules\Identity\Models\User;
use App\Modules\Movements\Cash\Models\MovimentoCaixa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecursosHumanosTest extends TestCase
{
    use RefreshDatabase;

    public function test_payroll_discounts_unjustified_absences_and_closing_pays_from_the_bank(): void
    {
        $funcionario = Funcionario::factory()->create(['salario_base' => 30000, 'subsidios' => 0]);
        FaltaFuncionario::factory()->create(['funcionario_id' => $funcionario->id, 'data' => '2026-10-05', 'dias' => 2]);
        FaltaFuncionario::factory()->create(['funcionario_id' => $funcionario->id, 'data' => '2026-10-06', 'tipo' => 'justificada']);
        $this->actingAs(User::factory()->comPerfil('tecnico_rh')->create());

        $id = $this->postJson('/api/v1/rh/salarios', ['referencia' => '2026-10'])->assertCreated()->json('data.id');
        $recibo = $this->getJson("/api/v1/rh/salarios/{$id}")->assertOk()->json('data.recibos.0');

        // 30 000 ÷ 30 × 2 dias = 2 000; INSS 3% de 28 000 = 840.
        $this->assertSame('2000.00', $recibo['desconto_faltas']);
        $this->assertSame('840.00', $recibo['inss']);
        $this->assertSame('27160.00', $recibo['liquido']);

        $this->postJson("/api/v1/rh/salarios/{$id}/fechar")->assertOk()->assertJsonPath('data.estado', 'fechado');
        $this->assertSame(27160.0, (float) MovimentoCaixa::query()->where('categoria', 'salarios')->value('valor'));
        $this->postJson('/api/v1/rh/salarios', ['referencia' => '2026-10'])->assertUnprocessable();
    }

    public function test_employees_request_leave_without_overlaps_and_hr_decides(): void
    {
        $user = User::factory()->comPerfil('professor')->create();
        $funcionario = Funcionario::factory()->create(['user_id' => $user->id]);
        $this->actingAs($user);

        $id = $this->postJson('/api/v1/rh/eu/ausencias', ['tipo' => 'ferias', 'inicio' => '2026-12-14', 'fim' => '2026-12-18'])
            ->assertCreated()->assertJsonPath('data.dias', 5)->json('data.id');
        $this->postJson('/api/v1/rh/eu/ausencias', ['tipo' => 'dispensa', 'inicio' => '2026-12-16', 'fim' => '2026-12-16'])->assertUnprocessable();
        $this->getJson('/api/v1/rh/eu')->assertOk()->assertJsonPath('data.funcionario.id', $funcionario->id);
        $this->postJson("/api/v1/rh/ausencias/{$id}/decisao", ['aprovada' => true])->assertForbidden();

        $this->actingAs(User::factory()->comPerfil('tecnico_rh')->create())
            ->postJson("/api/v1/rh/ausencias/{$id}/decisao", ['aprovada' => true])
            ->assertOk()->assertJsonPath('data.estado', 'aprovada');
        $this->assertSame('aprovada', Ausencia::query()->find($id)->estado);
    }

    public function test_hiring_a_candidate_creates_the_employee_and_closes_a_filled_vacancy(): void
    {
        $vaga = Vaga::factory()->create(['quantidade' => 1]);
        $this->actingAs(User::factory()->comPerfil('tecnico_rh')->create());

        $id = $this->postJson('/api/v1/rh/candidaturas', ['vaga_id' => $vaga->id, 'nome' => 'Ana Candidata'])->assertCreated()->json('data.id');
        $this->postJson("/api/v1/rh/candidaturas/{$id}/contratar", ['tipo_vinculo' => 'contratado', 'data_admissao' => '2027-01-02', 'salario_base' => 18000])
            ->assertCreated()->assertJsonPath('data.nome', 'Ana Candidata');

        $this->assertSame('fechada', $vaga->refresh()->estado);
        $this->postJson("/api/v1/rh/candidaturas/{$id}/contratar", ['tipo_vinculo' => 'contratado', 'data_admissao' => '2027-01-02', 'salario_base' => 18000])->assertUnprocessable();
    }
}
