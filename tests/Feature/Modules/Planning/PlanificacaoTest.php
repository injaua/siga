<?php

namespace Tests\Feature\Modules\Planning;

use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\NivelEnsino;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use App\Modules\Identity\Models\User;
use App\Modules\Planning\Models\FuncaoPedagogica as Funcao;
use App\Modules\Planning\Models\Planificacao;
use App\Modules\Teachers\Models\Professor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;
use ZipArchive;

/**
 * Planificação pedagógica: cada perfil vê e elabora os documentos do seu âmbito, o plano de aula
 * é do professor e subordina-se ao plano quinzenal, e os documentos lêem-se de Word ou PDF.
 */
class PlanificacaoTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    private Disciplina $disciplina;

    private Disciplina $outraDisciplina;

    protected function setUp(): void
    {
        parent::setUp();

        NivelEnsino::factory()->comCiclosPadrao()->create();
        $this->criarCenario(classe: 10);
        $this->disciplina = $this->turmaDisciplina->disciplina;
        $this->outraDisciplina = Disciplina::factory()->create(['nome' => 'Química', 'codigo' => 'QUI']);
    }

    /**
     * @param  array<string, mixed>  $dados
     * @return array<string, mixed>
     */
    private function analitico(array $dados = []): array
    {
        return [
            'tipo' => 'analitico',
            'classe' => 10,
            'disciplina_id' => $this->disciplina->id,
            'ano_lectivo_id' => $this->turmaDisciplina->turma->ano_lectivo_id,
            'trimestre' => 2,
            'cabecalho' => ['REPÚBLICA DE MOÇAMBIQUE', 'GOVERNO DA PROVÍNCIA DO MAPUTO'],
            'linhas' => [[
                'unidade_tematica' => 'Genética', 'numero_aulas' => '8', 'semana' => '1.ª', 'objectivos_especificos' => 'Explicar as leis de Mendel',
                'conteudos' => 'Leis de Mendel', 'coluna_inexistente' => 'ignorada',
            ]],
            ...$dados,
        ];
    }

    private function delegado(Disciplina $disciplina): User
    {
        $user = User::factory()->comPerfil('delegado_disciplina')->create();
        Funcao::factory()->create(['user_id' => $user->id, 'disciplina_id' => $disciplina->id]);

        return $user;
    }

    public function test_subject_delegate_elaborates_documents_of_their_subject_only(): void
    {
        $this->actingAs($this->delegado($this->disciplina));

        $this->postJson('/api/v1/planificacoes', $this->analitico())
            ->assertCreated()
            ->assertJsonPath('data.ensino.ciclo_label', 'II Ciclo')
            ->assertJsonPath('data.linhas.0.unidade_tematica', 'Genética')
            ->assertJsonPath('data.linhas.0.sugestoes_material', '')
            ->assertJsonMissingPath('data.linhas.0.coluna_inexistente')
            ->assertJsonPath('data.titulo_documento.0', 'PLANO ANALÍTICO DA DISCIPLINA DE '.mb_strtoupper($this->disciplina->nome))
            ->assertJsonPath('data.titulo_documento.1', '10ª CLASSE, II TRIMESTRE, 2026');

        $this->postJson('/api/v1/planificacoes', $this->analitico(['disciplina_id' => $this->outraDisciplina->id]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('disciplina_id');
    }

    public function test_teachers_see_and_elaborate_plans_of_what_they_teach_but_not_the_syllabus(): void
    {
        $doProfessor = Planificacao::factory()->create(['classe' => 10, 'disciplina_id' => $this->disciplina->id]);
        Planificacao::factory()->create(['classe' => 10, 'disciplina_id' => $this->outraDisciplina->id]);
        Planificacao::factory()->create(['classe' => 11, 'disciplina_id' => $this->disciplina->id]);
        $this->actingAs($this->professor->user);

        $this->getJson('/api/v1/planificacoes?tipo=analitico')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $doProfessor->id);

        $this->postJson('/api/v1/planificacoes', $this->analitico(['tipo' => 'quinzenal', 'data_inicio' => '2026-05-04', 'data_fim' => '2026-05-15', 'linhas' => []]))
            ->assertCreated();

        $this->postJson('/api/v1/planificacoes', $this->analitico(['tipo' => 'programa', 'trimestre' => null]))
            ->assertUnprocessable();
    }

    public function test_cycle_coordinator_sees_the_classes_of_their_cycle_and_the_direction_sees_everything(): void
    {
        $primeiroCiclo = Planificacao::factory()->create(['classe' => 8]);
        Planificacao::factory()->create(['classe' => 11]);
        $coordenador = User::factory()->comPerfil('coordenador_ciclo')->create();
        Funcao::factory()->coordenadorCiclo('secundario', 1)->create(['user_id' => $coordenador->id]);

        $this->actingAs($coordenador)
            ->getJson('/api/v1/planificacoes?tipo=analitico')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $primeiroCiclo->id);

        $this->actingAs(User::factory()->comPerfil('director_escola')->create())
            ->getJson('/api/v1/planificacoes?tipo=analitico&nivel=secundario&ciclo=2')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_lesson_plan_belongs_to_the_teacher_and_to_a_fortnightly_plan_of_the_period(): void
    {
        $quinzenal = Planificacao::factory()->quinzenal('2026-05-04')->create(['classe' => 10, 'disciplina_id' => $this->disciplina->id, 'trimestre' => 2]);
        $alheia = Turma::factory()->create(['ano_lectivo_id' => $this->turmaDisciplina->turma->ano_lectivo_id, 'classe' => 10]);
        $daTurmaAlheia = TurmaDisciplina::factory()->create(['turma_id' => $alheia->id, 'disciplina_id' => $this->disciplina->id]);
        $plano = [
            'tipo' => 'aula', 'plano_pai_id' => $quinzenal->id, 'data' => '2026-05-06', 'hora_inicio' => '07:30', 'duracao' => 45,
            'turma_ids' => [$this->turmaDisciplina->turma_id], 'campos' => ['tema' => 'Leis de Mendel'],
            'linhas' => [['funcao_didactica' => 'Introdução e motivação', 'tempo' => '5 min']],
        ];
        $this->actingAs($this->professor->user);

        $this->postJson('/api/v1/planificacoes', [...$plano, 'data' => '2026-05-20'])->assertUnprocessable()->assertJsonValidationErrors('data');
        $this->postJson('/api/v1/planificacoes', [...$plano, 'turma_ids' => [$alheia->id]])->assertUnprocessable()->assertJsonValidationErrors('turma_ids');

        $id = $this->postJson('/api/v1/planificacoes', $plano)
            ->assertCreated()
            ->assertJsonPath('data.classe', 10)
            ->assertJsonPath('data.disciplina_id', $this->disciplina->id)
            ->assertJsonPath('data.turmas.0.id', $this->turmaDisciplina->turma_id)
            ->assertJsonPath('data.titulo', "Plano de aula de {$this->disciplina->nome} — Leis de Mendel")
            ->json('data.id');

        $colega = Professor::factory()->create();
        $daTurmaAlheia->update(['professor_id' => $colega->id]);
        $this->actingAs($colega->user)->getJson("/api/v1/planificacoes/{$id}")->assertForbidden();
        $this->actingAs($this->delegado($this->disciplina))->getJson("/api/v1/planificacoes/{$id}")->assertOk();
        $this->actingAs($this->delegado($this->disciplina))->postJson("/api/v1/planificacoes/{$id}", $plano)->assertForbidden();

        $this->actingAs($this->professor->user)->deleteJson("/api/v1/planificacoes/{$quinzenal->id}")->assertUnprocessable();
    }

    public function test_analytic_plan_is_read_from_a_word_file_and_saved_with_the_original(): void
    {
        Storage::fake();
        $this->actingAs($this->delegado($this->disciplina));
        $ficheiro = $this->docx($this->disciplina->nome);

        $this->postJson('/api/v1/planificacoes/extrair', ['tipo' => 'analitico', 'ficheiro' => $ficheiro])
            ->assertOk()
            ->assertJsonPath('data.cabecalho', ['REPÚBLICA DE MOÇAMBIQUE', 'GOVERNO DA PROVÍNCIA DO MAPUTO', 'DIRECÇÃO PROVINCIAL DE EDUCAÇÃO'])
            ->assertJsonPath('data.sugestoes.classe', 12)
            ->assertJsonPath('data.sugestoes.trimestre', 2)
            ->assertJsonPath('data.sugestoes.ano', 2021)
            ->assertJsonPath('data.sugestoes.disciplina_id', $this->disciplina->id)
            ->assertJsonCount(2, 'data.linhas')
            ->assertJsonPath('data.linhas.0.unidade_tematica', 'Hereditariedade')
            ->assertJsonPath('data.linhas.0.numero_aulas', '10')
            ->assertJsonPath('data.linhas.1.unidade_tematica', 'Hereditariedade')
            ->assertJsonPath('data.linhas.1.semana', '2.ª')
            ->assertJsonPath('data.linhas.1.sugestoes_metodologicas', 'Trabalho em grupo');

        $id = $this->post('/api/v1/planificacoes', [
            'dados' => json_encode($this->analitico(['classe' => 12])),
            'ficheiro' => $this->docx($this->disciplina->nome),
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.origem', 'ficheiro')->json('data.id');

        $this->get("/api/v1/planificacoes/{$id}/ficheiro")->assertOk()->assertDownload('plano.docx');
    }

    public function test_pdf_text_is_extracted(): void
    {
        $this->actingAs($this->delegado($this->disciplina));
        $pdf = UploadedFile::fake()->createWithContent('programa.pdf', $this->pdf(['REPUBLICA DE MOCAMBIQUE', 'PROGRAMA DE ENSINO DE BIOLOGIA', '10a CLASSE']));

        $this->postJson('/api/v1/planificacoes/extrair', ['tipo' => 'programa', 'ficheiro' => $pdf])
            ->assertOk()
            ->assertJsonPath('data.sugestoes.classe', 10)
            ->assertJson(fn ($json) => $json->where('data.texto_integral', fn (string $texto) => str_contains($texto, 'PROGRAMA DE ENSINO DE BIOLOGIA'))->etc());
    }

    public function test_roles_are_assigned_in_the_teacher_form_with_their_profiles_and_scope(): void
    {
        $professor = $this->professor;
        $turma = $this->turmaDisciplina->turma;
        $dados = ['name' => $professor->user->name, 'email' => $professor->user->email];
        $this->actingAs(User::factory()->adminEscola()->create());

        $this->putJson("/api/v1/professores/{$professor->id}", [...$dados, 'funcoes' => [['funcao' => 'delegado_disciplina']]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('funcoes.0.disciplina_id');

        $this->putJson("/api/v1/professores/{$professor->id}", [...$dados,
            'funcoes' => [
                ['funcao' => 'delegado_disciplina', 'disciplina_id' => $this->outraDisciplina->id],
                ['funcao' => 'director_turma', 'turma_id' => $turma->id],
                ['funcao' => 'membro_conselho_escola'],
            ],
            'permissoes' => ['biblioteca.gerir'],
        ])->assertOk();

        $this->getJson("/api/v1/professores/{$professor->id}")
            ->assertOk()
            ->assertJsonCount(3, 'data.funcoes')
            ->assertJsonPath('data.funcoes.1.turma.id', $turma->id)
            ->assertJsonPath('data.permissoes', ['biblioteca.gerir']);
        $this->assertEqualsCanonicalizing(
            ['professor', 'delegado_disciplina', 'director_classe', 'membro_conselho_escola'],
            $professor->user->perfis()->pluck('slug')->all(),
        );

        // Ao retirar funções, os perfis respectivos saem também; o de professor fica.
        $this->putJson("/api/v1/professores/{$professor->id}", [...$dados, 'funcoes' => [['funcao' => 'director_turma', 'turma_id' => $turma->id]]])->assertOk();
        $this->assertEqualsCanonicalizing(['professor', 'director_classe'], $professor->user->perfis()->pluck('slug')->all());
    }

    public function test_only_who_manages_assignments_gives_roles_and_class_directors_only_consult(): void
    {
        $professor = $this->professor;
        $dados = ['name' => $professor->user->name, 'email' => $professor->user->email];

        $soGereProfessores = User::factory()->create();
        $soGereProfessores->permissoesDirectas()->attach(Permissao::query()->where('chave', 'professores.gerir')->pluck('id'));

        $this->actingAs($soGereProfessores)
            ->putJson("/api/v1/professores/{$professor->id}", [...$dados, 'funcoes' => [['funcao' => 'membro_conselho_escola']]])
            ->assertForbidden();

        $director = Professor::factory()->create();
        Funcao::factory()->create(['user_id' => $director->user_id, 'funcao' => 'director_turma', 'disciplina_id' => null, 'turma_id' => $this->turmaDisciplina->turma_id]);
        $director->user->perfis()->attach(Perfil::doSistema('director_classe'));
        $visivel = Planificacao::factory()->create(['classe' => 10, 'disciplina_id' => $this->outraDisciplina->id]);
        Planificacao::factory()->create(['classe' => 11]);

        $this->actingAs($director->user->fresh())
            ->getJson('/api/v1/planificacoes?tipo=analitico')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $visivel->id)
            ->assertJsonPath('data.0.pode_alterar', false);
    }

    /**
     * Plano analítico em Word: cabeçalho, título e uma tabela com a unidade temática unida na
     * vertical e o cabeçalho em duas linhas (Unidade temática → Designação | N.º de aulas).
     */
    private function docx(string $disciplina): UploadedFile
    {
        $p = fn (string $texto) => "<w:p><w:r><w:t>{$texto}</w:t></w:r></w:p>";
        $c = fn (string $texto, string $props = '') => "<w:tc><w:tcPr>{$props}</w:tcPr>{$p($texto)}</w:tc>";
        $linha = fn (string ...$celulas) => '<w:tr>'.implode('', $celulas).'</w:tr>';
        $tabela = '<w:tbl>'
            .$linha($c('Unidade temática', '<w:gridSpan w:val="2"/>'), $c('Semana'), $c('Objectivos específicos'), $c('Conteúdos'), $c('Competências básicas'), $c('Sugestões metodológicas'), $c('Sugestões de material'))
            .$linha($c('Designação'), $c('N.º de aulas'), $c(''), $c(''), $c(''), $c(''), $c(''), $c(''))
            .$linha($c('Hereditariedade', '<w:vMerge w:val="restart"/>'), $c('10', '<w:vMerge w:val="restart"/>'), $c('1.ª'), $c('Enunciar as leis de Mendel'), $c('Leis de Mendel'), $c('Raciocínio'), $c('Exposição'), $c('Manual'))
            .$linha($c('', '<w:vMerge/>'), $c('', '<w:vMerge/>'), $c('2.ª'), $c('Resolver cruzamentos'), $c('Cruzamentos'), $c('Resolução de problemas'), $c('Trabalho em grupo'), $c('Quadro'))
            .'</w:tbl>';
        $corpo = $p('REPÚBLICA DE MOÇAMBIQUE').$p('________').$p('GOVERNO DA PROVÍNCIA DO MAPUTO').$p('DIRECÇÃO PROVINCIAL DE EDUCAÇÃO')
            .$p('PLANO ANALITICO DA DISCIPLINA DE '.mb_strtoupper($disciplina)).$p('12ª CLASSE, II TRIMESTRE, 2021').$tabela;
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>'.$corpo.'</w:body></w:document>';

        $caminho = tempnam(sys_get_temp_dir(), 'docx');
        $zip = new ZipArchive;
        $zip->open($caminho, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"/>');
        $zip->addFromString('word/document.xml', $xml);
        $zip->close();

        return new UploadedFile($caminho, 'plano.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', null, true);
    }

    /**
     * PDF mínimo com uma linha de texto por elemento.
     *
     * @param  list<string>  $linhas
     */
    private function pdf(array $linhas): string
    {
        $conteudo = "BT /F1 12 Tf 50 750 Td 14 TL\n".implode("\n", array_map(fn (string $l) => "({$l}) Tj T*", $linhas))."\nET";
        $objectos = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($conteudo)." >>\nstream\n{$conteudo}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $posicoes = [];

        foreach ($objectos as $i => $objecto) {
            $posicoes[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$objecto}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objectos) + 1)."\n0000000000 65535 f \n";

        foreach ($posicoes as $posicao) {
            $pdf .= sprintf("%010d 00000 n \n", $posicao);
        }

        return $pdf.'trailer << /Size '.(count($objectos) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }
}
