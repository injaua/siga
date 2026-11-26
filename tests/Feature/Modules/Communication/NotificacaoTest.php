<?php

namespace Tests\Feature\Modules\Communication;

use App\Modules\Communication\Models\Comunicacao;
use App\Modules\Finance\Models\Cobranca;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

/**
 * Avisos automáticos ao aluno e aos encarregados.
 */
class NotificacaoTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    public function test_students_are_notified_of_payments_ready_documents_and_incidents(): void
    {
        $this->criarCenario();
        $cobranca = Cobranca::factory()->create(['aluno_id' => $this->aluno->id, 'valor' => 1000]);

        $this->actingAs(User::factory()->comPerfil('tesoureiro')->create())
            ->postJson("/api/v1/financas/cobrancas/{$cobranca->id}/pagamentos", ['valor' => 1000, 'data' => today()->toDateString(), 'metodo' => 'numerario'])->assertSuccessful();

        $pedido = $this->actingAs($this->aluno->user)->postJson('/api/v1/pedidos-documentos', ['tipo' => 'declaracao_matricula'])->json('data.id');
        $this->actingAs(User::factory()->comPerfil('chefe_secretaria')->create())->postJson("/api/v1/pedidos-documentos/{$pedido}/emitir")->assertOk();

        $this->actingAs($this->professor->user)->postJson('/api/v1/ocorrencias', [
            'aluno_id' => $this->aluno->id, 'data' => today()->toDateString(), 'tipo' => 'positiva', 'descricao' => 'Ajudou os colegas.',
        ])->assertCreated()->assertJsonPath('data.encarregado_notificado_em', fn ($valor) => $valor !== null);
        $this->actingAs($this->professor->user)->postJson('/api/v1/ocorrencias', [
            'aluno_id' => $this->aluno->id, 'data' => today()->toDateString(), 'tipo' => 'observacao', 'descricao' => 'Nota interna.',
        ])->assertCreated();

        $assuntos = Comunicacao::query()->withoutGlobalScopes()->pluck('assunto')->all();
        $this->assertSame(['Pagamento recebido', 'Documento pronto', 'Ocorrência escolar'], $assuntos);

        $this->actingAs($this->aluno->user)->getJson('/api/v1/mensagens')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_online_test_grades_go_to_the_gradebook(): void
    {
        $this->criarCenario();
        $questao = $this->actingAs($this->professor->user)->postJson('/api/v1/questoes', [
            'disciplina_id' => $this->turmaDisciplina->disciplina_id, 'tipo' => 'verdadeiro_falso', 'enunciado' => 'A Terra é redonda.', 'resposta' => 'true', 'cotacao' => 1,
        ])->json('data.id');
        $teste = $this->actingAs($this->professor->user)->postJson('/api/v1/questionarios', [
            'turma_disciplina_id' => $this->turmaDisciplina->id, 'titulo' => 'ACS 1', 'inicio' => now()->subHour()->toDateTimeString(), 'fim' => now()->addHour()->toDateTimeString(), 'publicado' => false,
        ])->json('data.id');
        $this->actingAs($this->professor->user)->putJson("/api/v1/questionarios/{$teste}/questoes", ['questoes' => [['id' => $questao]]])->assertOk();
        $this->actingAs($this->professor->user)->putJson("/api/v1/questionarios/{$teste}", [
            'turma_disciplina_id' => $this->turmaDisciplina->id, 'titulo' => 'ACS 1', 'inicio' => now()->subHour()->toDateTimeString(), 'fim' => now()->addHour()->toDateTimeString(), 'publicado' => true,
        ])->assertOk();

        $tentativa = $this->actingAs($this->aluno->user)->postJson("/api/v1/testes/{$teste}/iniciar")->json('data.tentativa_id');
        $this->actingAs($this->aluno->user)->postJson("/api/v1/testes/tentativas/{$tentativa}/submeter", ['respostas' => [$questao => true]])->assertOk();

        $this->actingAs($this->professor->user)->postJson("/api/v1/questionarios/{$teste}/lancar-pauta", ['trimestre' => 1, 'tipo' => 'ACS', 'numero' => 2])
            ->assertOk()->assertJsonPath('data.lancadas', 1);
        $pauta = $this->actingAs($this->professor->user)->getJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/pauta?trimestre=1")->assertOk()->getContent();
        $this->assertStringContainsString('"valor":20', str_replace(' ', '', $pauta));
    }
}
