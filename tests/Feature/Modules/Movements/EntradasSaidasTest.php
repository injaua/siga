<?php

namespace Tests\Feature\Modules\Movements;

use App\Modules\Accounting\Models\ContaContabilistica;
use App\Modules\Identity\Models\User;
use App\Modules\Movements\Stock\Models\Artigo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EntradasSaidasTest extends TestCase
{
    use RefreshDatabase;

    public function test_correspondence_is_numbered_per_year_and_direction_and_dispatched(): void
    {
        $director = User::factory()->comPerfil('director_escola')->create();
        $this->actingAs(User::factory()->comPerfil('chefe_secretaria')->create());
        $registo = fn (string $sentido) => $this->postJson('/api/v1/correspondencias', [
            'sentido' => $sentido, 'data' => '2026-11-20', 'entidade_externa' => 'SDEJT', 'assunto' => 'Circular', 'tipo_documento' => 'circular', 'prioridade' => 'normal',
        ])->assertCreated();

        $registo('entrada')->assertJsonPath('data.numero', 'E-2026/0001');
        $id = $registo('entrada')->assertJsonPath('data.numero', 'E-2026/0002')->json('data.id');
        $registo('saida')->assertJsonPath('data.numero', 'S-2026/0001');

        $this->postJson("/api/v1/correspondencias/{$id}/despacho", ['despacho' => 'Ao DAP', 'estado' => 'despachada'])->assertForbidden();

        $this->actingAs($director)->postJson("/api/v1/correspondencias/{$id}/despacho", ['despacho' => 'Ao DAP para seguimento', 'estado' => 'despachada'])
            ->assertOk()->assertJsonPath('data.estado', 'despachada');
    }

    public function test_the_gatehouse_registers_entries_and_a_single_exit(): void
    {
        $this->actingAs(User::factory()->comPerfil('porteiro')->create());

        $id = $this->postJson('/api/v1/portaria', ['tipo_pessoa' => 'visitante', 'nome' => 'João Visitante', 'motivo' => 'Reunião com o director'])
            ->assertCreated()->json('data.id');
        $this->postJson('/api/v1/portaria', ['tipo_pessoa' => 'aluno', 'nome' => 'Aluno', 'motivo' => 'Consulta médica'])
            ->assertUnprocessable()->assertJsonValidationErrors('autorizado_por');

        $this->getJson('/api/v1/portaria?presentes=1')->assertJsonCount(1, 'data');
        $this->postJson("/api/v1/portaria/{$id}/saida")->assertOk();
        $this->postJson("/api/v1/portaria/{$id}/saida")->assertUnprocessable();
        $this->getJson('/api/v1/portaria?presentes=1')->assertJsonCount(0, 'data');
    }

    public function test_stock_never_goes_negative(): void
    {
        $artigo = Artigo::factory()->create(['stock_minimo' => 5]);
        $this->actingAs(User::factory()->comPerfil('responsavel_patrimonio')->create());
        $movimento = fn (string $tipo, string $motivo, int $quantidade) => $this->postJson('/api/v1/stock/movimentos', [
            'artigo_id' => $artigo->id, 'tipo' => $tipo, 'motivo' => $motivo, 'quantidade' => $quantidade, 'data' => today()->toDateString(),
        ]);

        $movimento('entrada', 'compra', 10)->assertCreated();
        $movimento('saida', 'consumo', 12)->assertUnprocessable()->assertJsonValidationErrors('quantidade');
        $movimento('saida', 'compra', 1)->assertUnprocessable()->assertJsonValidationErrors('motivo');
        $movimento('saida', 'requisicao', 6)->assertCreated();

        $this->assertSame(4.0, (float) $artigo->refresh()->quantidade);
        $this->getJson('/api/v1/stock/alertas')->assertJsonPath('data.0.id', $artigo->id);
        $this->deleteJson("/api/v1/stock/artigos/{$artigo->id}")->assertUnprocessable();
    }

    public function test_cash_cannot_go_negative_and_every_movement_is_booked(): void
    {
        $this->actingAs(User::factory()->comPerfil('tesoureiro')->create());
        $movimento = fn (string $tipo, string $categoria, int $valor) => $this->postJson('/api/v1/tesouraria/movimentos', [
            'tipo' => $tipo, 'categoria' => $categoria, 'descricao' => 'Teste', 'valor' => $valor, 'data' => today()->toDateString(), 'metodo' => 'numerario', 'conta' => 'caixa',
        ]);

        $movimento('saida', 'material', 100)->assertUnprocessable()->assertJsonValidationErrors('valor');
        $movimento('entrada', 'doacoes', 1000)->assertCreated();
        $movimento('saida', 'material', 300)->assertCreated();

        $this->getJson('/api/v1/tesouraria/saldos')->assertJsonPath('data.caixa', 700);
        $caixa = ContaContabilistica::query()->where('codigo', '11')->firstOrFail();
        $linha = collect($this->getJson('/api/v1/contabilidade/balancete')->json('data'))->firstWhere('conta_id', $caixa->id);
        $this->assertSame(700, (int) $linha['saldo']);
    }

    public function test_manual_journal_entries_must_balance(): void
    {
        $this->actingAs(User::factory()->comPerfil('contabilista')->create());
        $contas = collect($this->getJson('/api/v1/contabilidade/contas')->assertOk()->json('data'))->keyBy('codigo');

        $this->postJson('/api/v1/contabilidade/lancamentos', ['data' => today()->toDateString(), 'descricao' => 'Abertura', 'linhas' => [
            ['conta_id' => $contas['12']['id'], 'debito' => 5000], ['conta_id' => $contas['51']['id'], 'credito' => 4000],
        ]])->assertUnprocessable()->assertJsonValidationErrors('linhas');

        $this->postJson('/api/v1/contabilidade/lancamentos', ['data' => today()->toDateString(), 'descricao' => 'Abertura', 'linhas' => [
            ['conta_id' => $contas['12']['id'], 'debito' => 5000], ['conta_id' => $contas['51']['id'], 'credito' => 5000],
        ]])->assertCreated()->assertJsonPath('data.numero', 1);
    }
}
