<?php

namespace Tests\Feature\Modules\Communication;

use App\Modules\Communication\Models\Comunicacao;
use App\Modules\Identity\Models\User;
use App\Modules\Integrations\Models\Integracao;
use App\Modules\Students\Models\Encarregado;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

class ComunicacaoTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    public function test_platform_messages_reach_the_class_and_appear_in_the_inbox(): void
    {
        $this->criarCenario();
        $this->actingAs(User::factory()->comPerfil('director_escola')->create());

        $this->postJson('/api/v1/comunicacoes', [
            'canal' => 'plataforma', 'assunto' => 'Reunião', 'mensagem' => 'Reunião de turma na sexta.',
            'criterios' => ['tipo' => 'turmas', 'turmas' => [$this->turmaDisciplina->turma_id], 'publico' => 'alunos'],
        ])->assertCreated();

        $this->assertSame('concluida', Comunicacao::query()->firstOrFail()->estado);

        $destinatario = $this->actingAs($this->aluno->user)->getJson('/api/v1/mensagens')->assertOk()
            ->assertJsonPath('nao_lidas', 1)->assertJsonPath('data.0.comunicacao.assunto', 'Reunião')->json('data.0.id');
        $this->postJson("/api/v1/mensagens/{$destinatario}/lida")->assertNoContent();
        $this->getJson('/api/v1/mensagens')->assertJsonPath('nao_lidas', 0);
    }

    public function test_sms_requires_the_permission_and_an_active_provider_and_goes_to_guardians(): void
    {
        $this->criarCenario();
        $encarregado = Encarregado::factory()->create(['contacto' => '84 123 4567']);
        $this->aluno->encarregados()->attach($encarregado->id);
        $dados = ['canal' => 'sms', 'mensagem' => 'Lembrete', 'criterios' => ['tipo' => 'turmas', 'turmas' => [$this->turmaDisciplina->turma_id], 'publico' => 'encarregados']];

        $this->actingAs(User::factory()->comPerfil('coordenador_pedagogico')->create())->postJson('/api/v1/comunicacoes', $dados)->assertForbidden();

        $this->actingAs(User::factory()->comPerfil('director_escola')->create());
        $this->postJson('/api/v1/comunicacoes', $dados)->assertUnprocessable()->assertJsonValidationErrors('canal');

        Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM1'], 201)]);
        Integracao::factory()->create(['tipo' => 'sms', 'driver' => 'twilio', 'credenciais' => ['conta_sid' => 'AC1', 'token' => 't'], 'opcoes' => ['remetente' => '+15550001']]);

        $this->postJson('/api/v1/comunicacoes', $dados)->assertCreated();

        $this->assertSame(1, Comunicacao::query()->value('enviados'));
        Http::assertSent(fn ($pedido) => $pedido['To'] === '+258841234567' && $pedido['Body'] === 'Lembrete');
    }
}
