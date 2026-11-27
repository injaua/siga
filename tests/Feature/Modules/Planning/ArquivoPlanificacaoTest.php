<?php

namespace Tests\Feature\Modules\Planning;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Identity\Models\User;
use App\Modules\Planning\Models\DocumentoPlanificacao;
use App\Modules\Planning\Models\FuncaoPedagogica as Funcao;
use App\Modules\Teachers\Models\Professor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;
use ZipArchive;

/**
 * Arquivo da planificação: programas de ensino e planos analíticos e quinzenais carregados como
 * ficheiros em pastas (com subpastas), pré-visualizados, enviados e recebidos. Os professores só
 * os consultam.
 */
class ArquivoPlanificacaoTest extends TestCase
{
    use RefreshDatabase;

    private Disciplina $disciplina;

    private AnoLectivo $ano;

    protected function setUp(): void
    {
        parent::setUp();
        $this->disciplina = Disciplina::factory()->create(['nome' => 'Biologia']);
        $this->ano = AnoLectivo::factory()->activo()->create(['ano' => 2026, 'data_inicio' => '2026-02-02', 'data_fim' => '2026-12-11']);
    }

    private function delegado(?Disciplina $disciplina = null): User
    {
        $user = User::factory()->comPerfil('delegado_disciplina')->create();
        Funcao::factory()->create(['user_id' => $user->id, 'disciplina_id' => ($disciplina ?? $this->disciplina)->id]);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $dados
     */
    private function carregar(string $tipo, array $dados, ?UploadedFile $ficheiro = null): TestResponse
    {
        return $this->post("/api/v1/planificacao/arquivo/{$tipo}", ['ficheiro' => $ficheiro ?? $this->pdf("{$tipo}.pdf"), ...$dados], ['Accept' => 'application/json']);
    }

    /**
     * Programa → plano analítico → plano quinzenal da 10.ª classe de Biologia.
     *
     * @return array{programa: int, analitico: int, quinzenal: int}
     */
    private function cadeia(): array
    {
        $programa = $this->carregar('programa', ['classe' => 10])->assertCreated()->json('data.id');
        $analitico = $this->carregar('analitico', ['documento_pai_id' => $programa, 'disciplina_id' => $this->disciplina->id, 'ano_lectivo_id' => $this->ano->id, 'trimestre' => 2])->assertCreated()->json('data.id');
        $quinzenal = $this->carregar('quinzenal', ['documento_pai_id' => $analitico, 'data_inicio' => '2026-05-04', 'data_fim' => '2026-05-15'])->assertCreated()->json('data.id');

        return compact('programa', 'analitico', 'quinzenal');
    }

    private function pdf(string $nome = 'programa.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nome, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
    }

    private function docx(): UploadedFile
    {
        $caminho = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new ZipArchive;
        $zip->open($caminho, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $zip->addFromString('word/document.xml', '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'
            .'<w:p><w:r><w:t>PLANO ANALÍTICO DE BIOLOGIA</w:t></w:r></w:p><w:tbl><w:tr><w:tc><w:p><w:r><w:t>Genética &amp; hereditariedade</w:t></w:r></w:p></w:tc></w:tr></w:tbl></w:body></w:document>');
        $zip->close();

        return new UploadedFile($caminho, 'analitico.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);
    }

    public function test_managers_upload_files_into_folders_and_subfolders_of_each_type(): void
    {
        Storage::fake();
        $this->actingAs($this->delegado());

        $ano = $this->postJson('/api/v1/planificacao/arquivo/programa/pastas', ['nome' => '2026'])->assertCreated()->json('data.id');
        $classe = $this->postJson('/api/v1/planificacao/arquivo/programa/pastas', ['nome' => '10.ª classe', 'pasta_pai_id' => $ano])->assertCreated()->json('data.id');
        $this->postJson('/api/v1/planificacao/arquivo/programa/pastas', ['nome' => '2026'])->assertUnprocessable()->assertJsonValidationErrors('nome');

        $dados = ['classe' => 10, 'pasta_id' => $classe];
        $this->carregar('programa', $dados)->assertCreated()->assertJsonPath('data.titulo', 'programa')->assertJsonPath('data.disciplina_id', null);
        $this->carregar('programa', $dados, UploadedFile::fake()->create('foto.png', 10, 'image/png'))->assertUnprocessable()->assertJsonValidationErrors('ficheiro');

        $this->getJson('/api/v1/planificacao/arquivo/programa')->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('pastas.0.nome', '2026')
            ->assertJsonPath('pastas.0.subpastas_count', 1)
            ->assertJsonPath('pode_gerir', true);
        $this->getJson("/api/v1/planificacao/arquivo/programa?pasta_id={$classe}")->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('caminho.0.nome', '2026')
            ->assertJsonPath('caminho.1.nome', '10.ª classe');

        // Cada tipo tem as suas pastas.
        $this->getJson('/api/v1/planificacao/arquivo/analitico')->assertOk()->assertJsonCount(0, 'pastas');
        $this->getJson("/api/v1/planificacao/arquivo/analitico?pasta_id={$classe}")->assertNotFound();
        $this->getJson('/api/v1/planificacao/arquivo/aula')->assertNotFound();

        $this->deleteJson("/api/v1/planificacao/arquivo/programa/pastas/{$ano}")->assertUnprocessable();
    }

    public function test_teachers_only_view_preview_and_download(): void
    {
        Storage::fake();
        $this->actingAs($this->delegado());
        $id = $this->cadeia()['quinzenal'];

        $professor = Professor::factory()->create();
        $this->actingAs($professor->user);

        $this->getJson('/api/v1/planificacao/arquivo/quinzenal')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('pode_gerir', false);
        $this->get("/api/v1/planificacao/arquivo/documentos/{$id}/pre-visualizacao")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get("/api/v1/planificacao/arquivo/documentos/{$id}/ficheiro")->assertOk()->assertDownload('quinzenal.pdf');

        $this->carregar('programa', ['classe' => 10])->assertForbidden();
        $this->postJson('/api/v1/planificacao/arquivo/quinzenal/pastas', ['nome' => 'Minha'])->assertForbidden();
        $this->deleteJson("/api/v1/planificacao/arquivo/documentos/{$id}")->assertForbidden();
        $this->assertFalse($professor->user->temPermissao('planificacoes.gerir'));
    }

    public function test_word_files_are_previewed_as_text_when_the_server_cannot_convert_them(): void
    {
        Storage::fake();
        Process::fake();
        $this->actingAs($this->delegado());
        $id = $this->carregar('programa', ['classe' => 10], $this->docx())->assertCreated()->json('data.id');

        $this->getJson("/api/v1/planificacao/arquivo/documentos/{$id}/pre-visualizacao")->assertOk()
            ->assertJson(fn ($json) => $json->where('data.html', fn (string $html) => str_contains($html, '<p>PLANO ANALÍTICO DE BIOLOGIA</p>')
                && str_contains($html, '<td>Genética &amp; hereditariedade</td>')));
    }

    public function test_documents_are_sent_to_people_and_received_documents_are_saved_in_the_archive(): void
    {
        Storage::fake();
        $delegado = $this->delegado();
        // Um professor da disciplina do delegado (o envio chega só às pessoas do seu âmbito).
        $professor = Professor::factory()->create();
        TurmaDisciplina::factory()->create(['turma_id' => Turma::factory()->create(['ano_lectivo_id' => $this->ano->id, 'classe' => 10])->id,
            'disciplina_id' => $this->disciplina->id, 'professor_id' => $professor->id]);
        $this->actingAs($delegado);
        $id = $this->carregar('programa', ['classe' => 10])->json('data.id');

        $this->postJson("/api/v1/planificacao/arquivo/documentos/{$id}/enviar", ['utilizadores' => [$professor->user_id], 'mensagem' => 'Programa do ano'])
            ->assertOk()->assertJsonPath('data.enviados', 1);

        $recebido = $this->actingAs($professor->user)->getJson('/api/v1/documentos/caixa/recebidos')->assertOk()
            ->assertJsonPath('data.0.documento.titulo', 'programa')
            ->assertJsonPath('data.0.documento.categoria', 'Programa de ensino')
            ->json('data.0');
        $this->postJson("/api/v1/planificacao/arquivo/programa/recebidos/{$recebido['id']}")->assertForbidden();

        // A direcção pedagógica recebe-o e guarda-o como plano analítico (do programa), numa pasta.
        $coordenador = User::factory()->comPerfil('coordenador_pedagogico')->create();
        $this->actingAs($delegado)->postJson("/api/v1/planificacao/arquivo/documentos/{$id}/enviar", ['utilizadores' => [$coordenador->id]])->assertOk();
        $envio = $this->actingAs($coordenador)->getJson('/api/v1/documentos/caixa/recebidos')->json('data.0.id');
        $pasta = $this->postJson('/api/v1/planificacao/arquivo/analitico/pastas', ['nome' => 'Recebidos da DPE'])->json('data.id');

        $this->postJson("/api/v1/planificacao/arquivo/analitico/recebidos/{$envio}", ['pasta_id' => $pasta])->assertUnprocessable()
            ->assertJsonValidationErrors(['documento_pai_id', 'disciplina_id', 'ano_lectivo_id', 'trimestre']);
        $this->postJson("/api/v1/planificacao/arquivo/analitico/recebidos/{$envio}", ['pasta_id' => $pasta, 'documento_pai_id' => $id, 'disciplina_id' => $this->disciplina->id, 'ano_lectivo_id' => $this->ano->id, 'trimestre' => 1])
            ->assertCreated()->assertJsonPath('data.classe', 10);
        $guardado = DocumentoPlanificacao::query()->where('tipo', 'analitico')->firstOrFail();
        $this->assertSame($pasta, $guardado->pasta_id);
        Storage::assertExists($guardado->ficheiro_path);
    }

    public function test_each_document_depends_on_the_previous_and_inherits_its_class_and_subject(): void
    {
        Storage::fake();
        $this->actingAs($this->delegado());
        $ids = $this->cadeia();

        $this->getJson("/api/v1/planificacao/arquivo/quinzenal?classe=10&disciplina_id={$this->disciplina->id}")->assertOk()
            ->assertJsonPath('data.0.id', $ids['quinzenal'])
            ->assertJsonPath('data.0.classe', 10)
            ->assertJsonPath('data.0.disciplina_id', $this->disciplina->id)
            ->assertJsonPath('data.0.ano_lectivo.ano', 2026)
            ->assertJsonPath('data.0.trimestre', 2)
            ->assertJsonPath('data.0.pai.id', $ids['analitico']);
        $this->getJson('/api/v1/planificacao/arquivo/analitico/documentos?classe=10')->assertOk()->assertJsonCount(1, 'data');

        // O documento de que depende tem de ser do tipo anterior.
        $this->carregar('quinzenal', ['documento_pai_id' => $ids['programa'], 'data_inicio' => '2026-05-04', 'data_fim' => '2026-05-15'])
            ->assertUnprocessable()->assertJsonValidationErrors('documento_pai_id');
        // Duas semanas no máximo, dentro do ano lectivo.
        $this->carregar('quinzenal', ['documento_pai_id' => $ids['analitico'], 'data_inicio' => '2026-05-04', 'data_fim' => '2026-05-20'])
            ->assertUnprocessable()->assertJsonValidationErrors('data_fim');
        $this->carregar('quinzenal', ['documento_pai_id' => $ids['analitico'], 'data_inicio' => '2026-12-14', 'data_fim' => '2026-12-18'])
            ->assertUnprocessable()->assertJsonValidationErrors('data_inicio');
        $this->carregar('analitico', ['documento_pai_id' => $ids['programa'], 'disciplina_id' => $this->disciplina->id, 'ano_lectivo_id' => $this->ano->id, 'trimestre' => 4])
            ->assertUnprocessable()->assertJsonValidationErrors('trimestre');
        $this->carregar('analitico', ['documento_pai_id' => $ids['programa'], 'ano_lectivo_id' => $this->ano->id, 'trimestre' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('disciplina_id');
        $this->getJson('/api/v1/planificacao/arquivo/programa?classe=10')->assertOk()
            ->assertJsonPath('data.0.disciplina_id', null)
            ->assertJsonPath('data.0.filhos_count', 1);

        // Com dependentes, não se elimina nem muda de classe ou disciplina.
        $this->deleteJson("/api/v1/planificacao/arquivo/documentos/{$ids['programa']}")->assertUnprocessable();
        $this->putJson("/api/v1/planificacao/arquivo/documentos/{$ids['programa']}", ['classe' => 11])->assertUnprocessable();
        $this->putJson("/api/v1/planificacao/arquivo/documentos/{$ids['programa']}", ['titulo' => 'Programa de Biologia'])->assertOk()->assertJsonPath('data.titulo', 'Programa de Biologia');
        $this->deleteJson("/api/v1/planificacao/arquivo/documentos/{$ids['quinzenal']}")->assertNoContent();
    }

    public function test_syllabuses_are_by_class_and_analytic_plans_choose_the_subject(): void
    {
        Storage::fake();
        $quimica = Disciplina::factory()->create(['nome' => 'Química']);
        $coordenador = User::factory()->comPerfil('coordenador_classe')->create();
        Funcao::factory()->create(['user_id' => $coordenador->id, 'funcao' => 'coordenador_classe', 'classe' => 10, 'disciplina_id' => null]);

        // O programa de ensino é da classe: o coordenador da 10.ª classe só carrega os dessa classe.
        $programa = $this->actingAs($coordenador)->carregar('programa', ['classe' => 10])->assertCreated()->json('data.id');
        $this->actingAs($coordenador)->carregar('programa', ['classe' => 11])->assertUnprocessable()->assertJsonValidationErrors('classe');

        // O plano analítico escolhe a disciplina; o delegado só a da sua.
        $analitico = ['documento_pai_id' => $programa, 'ano_lectivo_id' => $this->ano->id, 'trimestre' => 1];
        $this->actingAs($this->delegado());
        $this->carregar('analitico', [...$analitico, 'disciplina_id' => $quimica->id])->assertUnprocessable()->assertJsonValidationErrors('disciplina_id');
        $deBiologia = $this->carregar('analitico', [...$analitico, 'disciplina_id' => $this->disciplina->id])->assertCreated()
            ->assertJsonPath('data.classe', 10)->assertJsonPath('data.disciplina.nome', 'Biologia')->json('data.id');

        $this->actingAs($this->delegado($quimica))->deleteJson("/api/v1/planificacao/arquivo/documentos/{$deBiologia}")->assertForbidden();
    }

    public function test_lesson_plans_depend_on_a_fortnightly_plan_and_its_period(): void
    {
        Storage::fake();
        $this->actingAs($this->delegado());
        $quinzenal = $this->cadeia()['quinzenal'];
        $turma = Turma::factory()->create(['ano_lectivo_id' => $this->ano->id, 'classe' => 10]);
        $outraTurma = Turma::factory()->create(['ano_lectivo_id' => $this->ano->id, 'classe' => 10]);
        $professor = Professor::factory()->create();
        TurmaDisciplina::factory()->create(['turma_id' => $turma->id, 'disciplina_id' => $this->disciplina->id, 'professor_id' => $professor->id]);
        TurmaDisciplina::factory()->create(['turma_id' => $outraTurma->id, 'disciplina_id' => $this->disciplina->id, 'professor_id' => $professor->id]);
        $plano = ['tipo' => 'aula', 'documento_quinzenal_id' => $quinzenal, 'data' => '2026-05-06', 'hora_inicio' => '07:30', 'duracao' => 45,
            'turma_ids' => [$turma->id, $outraTurma->id], 'campos' => ['tema' => 'Leis de Mendel']];
        $this->actingAs($professor->user);

        $this->postJson('/api/v1/planificacoes', [...$plano, 'documento_quinzenal_id' => null])->assertUnprocessable()->assertJsonValidationErrors('documento_quinzenal_id');
        $this->postJson('/api/v1/planificacoes', [...$plano, 'data' => '2026-05-20'])->assertUnprocessable()->assertJsonValidationErrors('data');

        $id = $this->postJson('/api/v1/planificacoes', $plano)->assertCreated()
            ->assertJsonPath('data.classe', 10)
            ->assertJsonPath('data.disciplina_id', $this->disciplina->id)
            ->assertJsonPath('data.trimestre', 2)
            ->assertJsonPath('data.quinzenal.id', $quinzenal)
            ->assertJsonCount(2, 'data.turmas')
            ->json('data.id');

        // O plano quinzenal com planos de aula não se elimina.
        $this->actingAs($this->delegado())->deleteJson("/api/v1/planificacao/arquivo/documentos/{$quinzenal}")->assertUnprocessable();
        $this->assertNotNull($id);
    }
}
