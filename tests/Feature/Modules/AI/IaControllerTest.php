<?php

namespace Tests\Feature\Modules\AI;

use App\Modules\Identity\Models\User;
use App\Modules\Integrations\Models\Integracao;
use App\Modules\Organizations\Models\Entidade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

class IaControllerTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    public function test_the_assistant_is_unavailable_until_the_school_activates_it(): void
    {
        $this->actingAs(User::factory()->comPerfil('professor')->create());

        $this->getJson('/api/v1/ia/estado')->assertOk()->assertJsonPath('data.activo', false);
        $this->postJson('/api/v1/ia/redigir', ['tipo' => 'comunicado', 'pedido' => 'Reunião de pais'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('ia');
    }

    public function test_a_school_in_a_network_uses_the_network_provider_only_after_activating_it(): void
    {
        $rede = Entidade::factory()->rede()->create();
        $escola = Entidade::factory()->naRede($rede)->create();
        Integracao::factory()->create(['entidade_id' => $rede->id, 'driver' => 'simulado']);
        $this->actingAs(User::factory()->comPerfil('director_escola')->create(['entidade_id' => $escola->id]));

        $this->getJson('/api/v1/ia/estado')->assertJsonPath('data.activo', false);

        Integracao::factory()->create(['entidade_id' => $escola->id, 'driver' => null, 'activo' => true]);

        $this->getJson('/api/v1/ia/estado')->assertJsonPath('data.activo', true);
        $this->postJson('/api/v1/ia/redigir', ['tipo' => 'comunicado', 'pedido' => 'Reunião de pais na sexta'])
            ->assertCreated()
            ->assertJsonPath('data.tipo', 'redaccao')
            ->assertJsonCount(2, 'data.mensagens');
    }

    public function test_the_anthropic_driver_calls_the_messages_api_with_the_configured_key(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response([
            'model' => 'claude-opus-5-5',
            'stop_reason' => 'end_turn',
            'content' => [['type' => 'text', 'text' => 'Plano de aula pronto.']],
            'usage' => ['input_tokens' => 120, 'output_tokens' => 40],
        ])]);
        Integracao::factory()->create(['driver' => 'anthropic', 'credenciais' => ['api_key' => 'sk-teste']]);
        $this->actingAs(User::factory()->comPerfil('professor')->create());

        $this->postJson('/api/v1/ia/planificar', ['disciplina' => 'Biologia', 'classe' => 10, 'tema' => 'A célula', 'duracao' => 90])
            ->assertCreated()
            ->assertJsonPath('data.mensagens.1.conteudo', 'Plano de aula pronto.')
            ->assertJsonPath('data.mensagens.1.tokens_saida', 40);

        Http::assertSent(fn ($pedido) => $pedido->hasHeader('x-api-key', 'sk-teste')
            && $pedido['model'] === 'claude-opus-5-5'
            && $pedido['fallbacks'] === 'default'
            && str_contains($pedido['messages'][0]['content'], 'A célula'));
    }

    public function test_an_openai_compatible_provider_with_a_custom_url(): void
    {
        Http::fake(['ollama.local/*' => Http::response(['model' => 'llama3', 'choices' => [['message' => ['content' => 'Olá']]], 'usage' => ['prompt_tokens' => 5, 'completion_tokens' => 1]])]);
        Integracao::factory()->create(['driver' => 'openai', 'opcoes' => ['modelo' => 'llama3', 'url' => 'http://ollama.local/v1']]);
        $this->actingAs(User::factory()->comPerfil('chefe_secretaria')->create());

        $this->postJson('/api/v1/ia/perguntar', ['mensagem' => 'Olá'])->assertCreated()->assertJsonPath('data.mensagens.1.conteudo', 'Olá');

        Http::assertSent(fn ($pedido) => $pedido->url() === 'http://ollama.local/v1/chat/completions' && $pedido['model'] === 'llama3');
    }

    public function test_teachers_analyse_only_their_classes_with_pseudonymised_students(): void
    {
        $this->criarCenario();
        Integracao::factory()->create();
        $outra = $this->criarOutraTurma();
        $this->actingAs($this->professor->user);

        $resposta = $this->postJson("/api/v1/ia/turmas/{$this->turmaDisciplina->turma_id}/analisar", ['trimestre' => 1])->assertCreated();

        $this->assertStringContainsString('Nº 1', $resposta->json('data.mensagens.0.conteudo'));
        $this->assertStringNotContainsString($this->aluno->user->name, $resposta->json('data.mensagens.0.conteudo'));

        $this->postJson("/api/v1/ia/turmas/{$outra['turma_disciplina']->turma_id}/analisar", ['trimestre' => 1])->assertForbidden();
    }

    public function test_disabled_features_are_refused_and_students_get_learning_support(): void
    {
        $this->criarCenario();
        Integracao::factory()->create(['opcoes' => ['funcionalidades' => ['aprendizagem']]]);

        $this->actingAs($this->aluno->user)
            ->postJson('/api/v1/ia/acompanhamento', [])
            ->assertCreated()
            ->assertJsonPath('data.tipo', 'aprendizagem');

        $this->actingAs($this->professor->user)
            ->postJson('/api/v1/ia/redigir', ['tipo' => 'mensagem', 'pedido' => 'Lembrete'])
            ->assertUnprocessable();
    }

    public function test_school_admin_configures_the_provider_without_exposing_the_key(): void
    {
        $this->actingAs(User::factory()->adminEscola()->create());

        $this->putJson('/api/v1/integracoes/ia', [
            'activo' => true, 'driver' => 'anthropic', 'credenciais' => ['api_key' => 'sk-segredo'], 'opcoes' => ['modelo' => 'claude-opus-5-5'],
        ])->assertOk()->assertJsonPath('data.credenciais_definidas', ['api_key'])->assertJsonMissingPath('data.credenciais');

        $this->assertSame('sk-segredo', Integracao::query()->firstOrFail()->credencial('api_key'));
        $this->assertStringNotContainsString('sk-segredo', (string) Integracao::query()->toBase()->value('credenciais'));

        $this->actingAs(User::factory()->comPerfil('professor')->create())
            ->putJson('/api/v1/integracoes/ia', ['activo' => false])
            ->assertForbidden();
    }
}
