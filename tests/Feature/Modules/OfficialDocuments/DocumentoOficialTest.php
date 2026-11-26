<?php

namespace Tests\Feature\Modules\OfficialDocuments;

use App\Modules\Identity\Models\User;
use App\Modules\OfficialDocuments\Models\DocumentoOficial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

/**
 * Documentos oficiais: emissão numerada, aprovação pela direcção, impressão com QR, verificação
 * pública e pedidos feitos pelo aluno.
 */
class DocumentoOficialTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->criarCenario();
    }

    public function test_documents_issued_without_approval_rights_wait_for_the_direction(): void
    {
        $funcionario = User::factory()->comPerfil('funcionario_secretaria')->create();

        $documento = $this->actingAs($funcionario)->postJson('/api/v1/documentos-oficiais', [
            'aluno_id' => $this->aluno->id, 'tipo' => 'declaracao_matricula', 'finalidade' => 'abono de família',
        ])->assertCreated()->json('data');

        $this->assertSame('por_aprovar', $documento['estado']);
        $this->assertSame('00001/'.date('Y'), $documento['numero']);
        $this->getJson("/api/v1/publico/verificar/{$documento['codigo']}")->assertOk()->assertJsonPath('data.valido', false);

        $this->actingAs($funcionario)->postJson("/api/v1/documentos-oficiais/{$documento['id']}/aprovar")->assertForbidden();
        $this->actingAs(User::factory()->comPerfil('director_escola')->create())
            ->postJson("/api/v1/documentos-oficiais/{$documento['id']}/aprovar")->assertOk()->assertJsonPath('data.estado', 'emitido');

        $this->getJson("/api/v1/publico/verificar/{$documento['codigo']}")->assertOk()
            ->assertJsonPath('data.valido', true)
            ->assertJsonPath('data.aluno', $this->aluno->user->name);
        $this->getJson('/api/v1/publico/verificar/NAOEXISTE')->assertNotFound();
    }

    public function test_the_printed_document_freezes_the_content_and_carries_the_qr_code(): void
    {
        $director = User::factory()->comPerfil('chefe_secretaria')->create();
        $this->actingAs($director)->putJson('/api/v1/documentos-oficiais/modelos/declaracao_frequencia', [
            'titulo' => 'DECLARAÇÃO DE FREQUÊNCIA ESCOLAR', 'corpo' => 'Declara-se que {aluno.nome} frequenta a {turma.classe}.ª classe.',
        ])->assertSuccessful();

        $id = $this->actingAs($director)->postJson('/api/v1/documentos-oficiais', ['aluno_id' => $this->aluno->id, 'tipo' => 'declaracao_frequencia'])
            ->assertCreated()->assertJsonPath('data.estado', 'emitido')->json('data.id');

        $this->actingAs($director)->putJson('/api/v1/documentos-oficiais/modelos/declaracao_frequencia', ['titulo' => 'OUTRO', 'corpo' => 'Outro texto.'])->assertSuccessful();

        $html = $this->actingAs($director)->get("/api/v1/documentos-oficiais/{$id}/imprimir")->assertOk()->getContent();
        $this->assertStringContainsString('DECLARAÇÃO DE FREQUÊNCIA ESCOLAR', $html);
        $this->assertStringContainsString(e($this->aluno->user->name), $html);
        $this->assertStringContainsString('<svg', $html);
        $this->assertStringContainsString(DocumentoOficial::query()->find($id)->codigo, $html);
        $this->assertStringNotContainsString('Outro texto', $html);
    }

    public function test_report_card_documents_include_the_grades_table(): void
    {
        $director = User::factory()->comPerfil('chefe_secretaria')->create();

        $id = $this->actingAs($director)->postJson('/api/v1/documentos-oficiais', ['aluno_id' => $this->aluno->id, 'tipo' => 'boletim'])->assertCreated()->json('data.id');

        $this->assertStringContainsString('<table class="notas">', DocumentoOficial::query()->find($id)->conteudo);
        $this->actingAs($director)->postJson('/api/v1/documentos-oficiais', ['aluno_id' => $this->aluno->id, 'tipo' => 'guia_transferencia'])
            ->assertUnprocessable()->assertJsonValidationErrors('escola_destino');
    }

    public function test_students_request_documents_and_print_them_once_issued(): void
    {
        $pedido = $this->actingAs($this->aluno->user)->postJson('/api/v1/pedidos-documentos', ['tipo' => 'declaracao_matricula', 'finalidade' => 'bolsa de estudo'])
            ->assertCreated()->json('data');
        $this->actingAs($this->aluno->user)->postJson('/api/v1/pedidos-documentos', ['tipo' => 'declaracao_matricula'])->assertUnprocessable();

        $chefe = User::factory()->comPerfil('chefe_secretaria')->create();
        $this->actingAs($chefe)->getJson('/api/v1/pedidos-documentos')->assertOk()->assertJsonCount(1, 'data');
        $emitido = $this->actingAs($chefe)->postJson("/api/v1/pedidos-documentos/{$pedido['id']}/emitir")->assertOk()->json('data');

        $this->assertSame('pronto', $emitido['estado']);
        $this->assertStringContainsString('bolsa de estudo', DocumentoOficial::query()->find($emitido['documento_oficial_id'])->conteudo);

        $this->actingAs($this->aluno->user)->getJson('/api/v1/pedidos-documentos')->assertOk()->assertJsonPath('data.0.estado', 'pronto');
        $this->actingAs($this->aluno->user)->get("/api/v1/documentos-oficiais/{$emitido['documento_oficial_id']}/imprimir")->assertOk();

        $outro = $this->criarOutraTurma()['aluno'];
        $this->actingAs($outro->user)->get("/api/v1/documentos-oficiais/{$emitido['documento_oficial_id']}/imprimir")->assertForbidden();
        $this->actingAs($outro->user)->getJson('/api/v1/pedidos-documentos')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_annulled_documents_are_no_longer_valid(): void
    {
        $director = User::factory()->comPerfil('chefe_secretaria')->create();
        $documento = $this->actingAs($director)->postJson('/api/v1/documentos-oficiais', ['aluno_id' => $this->aluno->id, 'tipo' => 'declaracao_matricula'])->json('data');

        $this->actingAs($director)->postJson("/api/v1/documentos-oficiais/{$documento['id']}/anular", ['motivo' => 'Dados errados'])->assertOk();

        $this->getJson("/api/v1/publico/verificar/{$documento['codigo']}")->assertJsonPath('data.valido', false)->assertJsonPath('data.estado', 'anulado');
    }
}
