<?php

namespace Tests\Feature\Modules\Finance;

use App\Modules\Accounting\Models\Lancamento;
use App\Modules\Finance\Models\Cobranca;
use App\Modules\Finance\Models\Rubrica;
use App\Modules\Identity\Models\User;
use App\Modules\Movements\Cash\Models\MovimentoCaixa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

class FinancasTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    public function test_fees_are_issued_once_per_student_and_payments_flow_to_treasury_and_accounting(): void
    {
        $this->criarCenario(10);
        $rubrica = Rubrica::factory()->create(['valor' => 1500, 'classe' => 10]);
        $this->actingAs(User::factory()->comPerfil('tesoureiro')->create());

        $this->postJson('/api/v1/financas/cobrancas/gerar', ['rubrica_id' => $rubrica->id, 'referencia' => '2026-03', 'vencimento' => '2026-03-10'])
            ->assertOk()->assertJsonPath('data.emitidas', 1);
        $this->postJson('/api/v1/financas/cobrancas/gerar', ['rubrica_id' => $rubrica->id, 'referencia' => '2026-03', 'vencimento' => '2026-03-10'])
            ->assertJsonPath('data.emitidas', 0);

        $cobranca = Cobranca::query()->firstOrFail();

        $this->postJson("/api/v1/financas/cobrancas/{$cobranca->id}/pagamentos", ['valor' => 2000, 'data' => today()->toDateString(), 'metodo' => 'mpesa'])
            ->assertUnprocessable()->assertJsonValidationErrors('valor');

        $this->postJson("/api/v1/financas/cobrancas/{$cobranca->id}/pagamentos", ['valor' => 500, 'data' => today()->toDateString(), 'metodo' => 'numerario'])
            ->assertCreated()->assertJsonPath('data.recibo', 'R'.today()->year.'/00001');
        $this->assertSame('parcial', $cobranca->refresh()->estado);

        $this->postJson("/api/v1/financas/cobrancas/{$cobranca->id}/pagamentos", ['valor' => 1000, 'data' => today()->toDateString(), 'metodo' => 'mpesa'])->assertCreated();
        $this->assertSame('paga', $cobranca->refresh()->estado);

        $this->assertSame(1500.0, (float) MovimentoCaixa::query()->where('categoria', 'propinas')->sum('valor'));
        $this->assertSame(500.0, (float) MovimentoCaixa::query()->where('conta', 'caixa')->sum('valor'));
        $this->assertSame(2, Lancamento::query()->count());

        $this->getJson('/api/v1/contabilidade/resultados')->assertOk()->assertJsonPath('data.total_rendimentos', 1500);
    }

    public function test_students_and_guardians_see_only_their_own_fees(): void
    {
        $this->criarCenario();
        Cobranca::factory()->create(['aluno_id' => $this->aluno->id]);
        Cobranca::factory()->create();

        $this->actingAs($this->aluno->user)->getJson('/api/v1/financas/minhas-cobrancas')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/financas/cobrancas')->assertForbidden();
    }

    public function test_a_fee_with_payments_cannot_be_cancelled(): void
    {
        $cobranca = Cobranca::factory()->create();
        $this->actingAs(User::factory()->comPerfil('tesoureiro')->create());
        $this->postJson("/api/v1/financas/cobrancas/{$cobranca->id}/pagamentos", ['valor' => 100, 'data' => today()->toDateString(), 'metodo' => 'mpesa'])->assertCreated();

        $this->postJson("/api/v1/financas/cobrancas/{$cobranca->id}/anular")->assertUnprocessable();
    }
}
