<?php

namespace Tests\Feature\Modules\Assessments;

use App\Modules\Assessments\Models\TentativaQuestionario;
use App\Modules\Assessments\Services\QuestionarioService;
use App\Modules\Integrations\Models\Integracao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

/**
 * Testes online: banco de questões, publicação, realização pelo aluno, correcção automática e
 * correcção manual das respostas abertas.
 */
class AvaliacaoOnlineTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    private int $questionario;

    /** @var list<int> */
    private array $questoes = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarCenario();
        $professor = $this->professor->user;
        $disciplina = $this->turmaDisciplina->disciplina_id;

        foreach ([
            ['tipo' => 'escolha_unica', 'enunciado' => 'Capital de Moçambique?', 'opcoes' => [['texto' => 'Beira', 'correcta' => false], ['texto' => 'Maputo', 'correcta' => true]], 'cotacao' => 2],
            ['tipo' => 'verdadeiro_falso', 'enunciado' => 'O Zambeze é um rio.', 'resposta' => 'true', 'cotacao' => 1],
            ['tipo' => 'resposta_curta', 'enunciado' => 'Quanto é 3 × 3?', 'resposta' => '9|nove', 'cotacao' => 1],
            ['tipo' => 'resposta_aberta', 'enunciado' => 'Explique o ciclo da água.', 'cotacao' => 4],
        ] as $questao) {
            $this->questoes[] = $this->actingAs($professor)->postJson('/api/v1/questoes', [...$questao, 'disciplina_id' => $disciplina])->assertCreated()->json('data.id');
        }

        $this->questionario = $this->actingAs($professor)->postJson('/api/v1/questionarios', [
            'turma_disciplina_id' => $this->turmaDisciplina->id, 'titulo' => 'Teste 1', 'inicio' => now()->subHour()->toDateTimeString(), 'fim' => now()->addDay()->toDateTimeString(), 'duracao_minutos' => 30,
        ])->assertCreated()->json('data.id');
        $this->actingAs($professor)->putJson("/api/v1/questionarios/{$this->questionario}/questoes", ['questoes' => array_map(fn ($id) => ['id' => $id], $this->questoes)])->assertOk();
        $this->actingAs($professor)->putJson("/api/v1/questionarios/{$this->questionario}", [
            'turma_disciplina_id' => $this->turmaDisciplina->id, 'titulo' => 'Teste 1', 'inicio' => now()->subHour()->toDateTimeString(), 'fim' => now()->addDay()->toDateTimeString(), 'duracao_minutos' => 30, 'publicado' => true,
        ])->assertOk();
    }

    public function test_students_take_the_test_without_seeing_the_answers_and_get_their_grade(): void
    {
        $this->actingAs($this->aluno->user)->getJson('/api/v1/testes')->assertOk()->assertJsonPath('data.0.estado', 'disponivel');

        $inicio = $this->actingAs($this->aluno->user)->postJson("/api/v1/testes/{$this->questionario}/iniciar")->assertOk()->json('data');
        $this->assertCount(4, $inicio['questoes']);
        $this->assertSame(['Beira', 'Maputo'], $inicio['questoes'][0]['opcoes']);
        $this->assertStringNotContainsString('correcta', json_encode($inicio));
        $this->assertStringNotContainsString('nove', json_encode($inicio));

        [$escolha, $vf, $curta, $aberta] = $this->questoes;
        $resultado = $this->actingAs($this->aluno->user)->postJson("/api/v1/testes/tentativas/{$inicio['tentativa_id']}/submeter", ['respostas' => [
            $escolha => 1, $vf => true, $curta => ' Nove ', $aberta => 'A água evapora, condensa e precipita.',
        ]])->assertOk()->json('data');

        $this->assertEquals(4, $resultado['pontos']);
        $this->assertEquals(10.0, $resultado['nota']);
        $this->assertTrue($resultado['pendente_correcao']);

        $this->actingAs($this->aluno->user)->postJson("/api/v1/testes/tentativas/{$inicio['tentativa_id']}/submeter", ['respostas' => []])->assertUnprocessable();

        $this->actingAs($this->professor->user)->putJson("/api/v1/tentativas/{$inicio['tentativa_id']}/correccao", ['correccoes' => [$aberta => 3]])->assertOk()
            ->assertJsonPath('data.pendente_correcao', false)->assertJsonPath('data.nota', '17.5');
        $this->actingAs($this->professor->user)->getJson("/api/v1/questionarios/{$this->questionario}/resultados")->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($this->professor->user)->putJson("/api/v1/questionarios/{$this->questionario}/questoes", ['questoes' => []])->assertUnprocessable();
    }

    public function test_late_submissions_and_other_teachers_are_refused(): void
    {
        $id = $this->actingAs($this->aluno->user)->postJson("/api/v1/testes/{$this->questionario}/iniciar")->json('data.tentativa_id');
        TentativaQuestionario::query()->whereKey($id)->update(['limite_em' => now()->subMinutes(5)]);
        $this->actingAs($this->aluno->user)->postJson("/api/v1/testes/tentativas/{$id}/submeter", ['respostas' => []])->assertUnprocessable();

        $outra = $this->criarOutraTurma();
        $this->actingAs($outra['aluno']->user)->postJson("/api/v1/testes/{$this->questionario}/iniciar")->assertForbidden();
        $this->actingAs($outra['turma_disciplina']->professor->user)->getJson("/api/v1/questionarios/{$this->questionario}")->assertForbidden();
    }

    public function test_ai_question_proposals_are_parsed_and_invalid_output_is_reported(): void
    {
        $propostas = app(QuestionarioService::class)->questoesDeTexto('Aqui estão: [{"tipo":"escolha_unica","enunciado":"2+2?","opcoes":[{"texto":"4","correcta":true},{"texto":"5"}]},{"tipo":"invalido","enunciado":"x"}]');
        $this->assertCount(1, $propostas);
        $this->assertTrue($propostas[0]['opcoes'][0]['correcta']);

        Integracao::factory()->create();
        $this->actingAs($this->professor->user)->postJson('/api/v1/questoes/gerar', [
            'disciplina_id' => $this->turmaDisciplina->disciplina_id, 'classe' => 10, 'tema' => 'Fracções', 'quantidade' => 3,
        ])->assertUnprocessable()->assertJsonValidationErrors('tema');
    }
}
