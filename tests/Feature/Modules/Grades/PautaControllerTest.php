<?php

namespace Tests\Feature\Modules\Grades;

use App\Modules\Grades\Models\Nota;
use App\Modules\Identity\Models\User;
use App\Modules\Schools\Models\Configuracao;
use App\Shared\Support\FolhaCalculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

class PautaControllerTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->criarCenario();
    }

    /**
     * @return array<string, mixed>
     */
    private function lancamento(float|int|null $at = 10): array
    {
        return [
            'trimestre' => 1,
            'notas' => [
                ['aluno_id' => $this->aluno->id, 'tipo' => 'ACS', 'numero' => 1, 'valor' => 12],
                ['aluno_id' => $this->aluno->id, 'tipo' => 'ACS', 'numero' => 2, 'valor' => 14],
                ['aluno_id' => $this->aluno->id, 'tipo' => 'AT', 'numero' => 1, 'valor' => $at],
            ],
        ];
    }

    public function test_professor_launches_grades_and_receives_the_trimester_average(): void
    {
        $this->actingAs($this->professor->user);

        $this->putJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/pauta", $this->lancamento())
            ->assertOk()
            ->assertJsonPath('data.alunos.0.aluno_id', $this->aluno->id)
            ->assertJsonPath('data.alunos.0.mt_arredondada', 12)
            ->assertJsonPath('data.alunos.0.classificacao.sigla', 'S');

        $this->assertSame(3, Nota::query()->where('aluno_id', $this->aluno->id)->count());
    }

    public function test_empty_value_deletes_an_existing_grade(): void
    {
        $this->actingAs($this->professor->user);
        $url = "/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/pauta";

        $this->putJson($url, $this->lancamento())->assertOk();
        $this->putJson($url, $this->lancamento(at: null))->assertOk();

        $this->assertDatabaseMissing('notas', ['aluno_id' => $this->aluno->id, 'tipo' => 'AT']);
    }

    public function test_rejects_grades_above_20_with_422(): void
    {
        $this->actingAs($this->professor->user);

        $this->putJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/pauta", $this->lancamento(at: 21))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('notas.2.valor');
    }

    public function test_rejects_grades_for_students_of_another_class_with_422(): void
    {
        $this->actingAs($this->professor->user);
        $outro = $this->criarOutraTurma()['aluno'];

        $this->putJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/pauta", [
            'trimestre' => 1,
            'notas' => [['aluno_id' => $outro->id, 'tipo' => 'ACS', 'numero' => 1, 'valor' => 12]],
        ])->assertUnprocessable()->assertJsonValidationErrors('notas.0.aluno_id');
    }

    public function test_forbids_another_teacher_with_403(): void
    {
        $this->actingAs($this->criarOutraTurma()['turma_disciplina']->professor->user);

        $this->putJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/pauta", $this->lancamento())
            ->assertForbidden();
    }

    public function test_forbids_students_from_reading_the_class_grade_sheet_with_403(): void
    {
        $this->actingAs($this->aluno->user);

        $this->getJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/pauta")->assertForbidden();
    }

    public function test_secretaria_reads_the_grade_sheet_without_edit_permission(): void
    {
        $this->actingAs(User::factory()->secretaria()->create());

        $this->getJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/pauta?trimestre=1")
            ->assertOk()
            ->assertJsonPath('data.pode_editar', false);
    }

    public function test_the_dec_shows_the_whole_year_and_only_the_current_trimester_is_open(): void
    {
        Configuracao::factory()->create(['escola_id' => $this->turmaDisciplina->turma->escola_id, 'chave' => 'trimestre_actual', 'valor' => '2']);
        Nota::factory()->create(['aluno_id' => $this->aluno->id, 'turma_disciplina_id' => $this->turmaDisciplina->id, 'trimestre' => 1, 'tipo' => 'ACS', 'numero' => 1, 'valor' => 12]);
        Nota::factory()->create(['aluno_id' => $this->aluno->id, 'turma_disciplina_id' => $this->turmaDisciplina->id, 'trimestre' => 1, 'tipo' => 'AT', 'numero' => 1, 'valor' => 9]);
        $this->actingAs($this->professor->user);
        $url = "/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/dec";
        $nota = fn (int $trimestre, string $tipo, int $numero, $valor) => ['aluno_id' => $this->aluno->id, 'trimestre' => $trimestre, 'tipo' => $tipo, 'numero' => $numero, 'valor' => $valor];

        $this->putJson($url, ['notas' => [$nota(1, 'ACS', 1, 18)]])->assertUnprocessable()->assertJsonValidationErrors('notas.0.trimestre');

        $this->putJson($url, ['notas' => [$nota(2, 'ACS', 1, 15), $nota(2, 'AT', 1, 12)]])
            ->assertOk()
            ->assertJsonPath('data.trimestre_actual', 2)
            ->assertJsonPath('data.alunos.0.trimestres.1.macs', 12)
            ->assertJsonPath('data.alunos.0.trimestres.1.mt_arredondada', 11)
            ->assertJsonPath('data.alunos.0.trimestres.2.mt_arredondada', 14)
            ->assertJsonPath('data.alunos.0.trimestres.3.mt', null)
            // (11 + 14) ÷ 2 = 12,5, arredondada a 13.
            ->assertJsonPath('data.alunos.0.mfd_arredondada', 13);

        $this->assertSame(4, Nota::query()->where('aluno_id', $this->aluno->id)->count());
        $this->putJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/pauta", ['trimestre' => 1, 'notas' => [['aluno_id' => $this->aluno->id, 'tipo' => 'AT', 'numero' => 1, 'valor' => 20]]])
            ->assertUnprocessable()->assertJsonValidationErrors('trimestre');
    }

    public function test_an_exported_dec_is_read_back_for_the_current_trimester_without_saving(): void
    {
        $this->actingAs($this->professor->user);
        $this->aluno->update(['numero_matricula' => 'M-001']);
        $outro = $this->matricularNovoAluno($this->turmaDisciplina->turma);
        $cabecalho = ['Nº', 'Código', 'Nome do aluno', 'Género', 'I Trim. ACS 1', 'I Trim. ACS 2', 'I Trim. Média', 'I Trim. AT', 'II Trim. ACS 1', 'II Trim. AT', 'MT I', 'Média Final'];
        $ficheiro = FolhaCalculo::xlsx('DEC', $cabecalho, [
            [1, 'M-001', 'Nome qualquer', 'M', 12, '14,5', 13.3, 11, 17, 16, 12, 12],
            [2, '', $outro->user->name, 'F', '', 25, null, 'x', null, null, null, null],
            [3, '', 'Aluno de fora', 'F', 10, 10, 10, 10, null, null, null, null],
            [],
            ['Mapa Estatístico'],
            ['Avaliados', null, null, 'M', 1, 1],
        ]);
        $caminho = tempnam(sys_get_temp_dir(), 'dec');
        file_put_contents($caminho, $ficheiro);

        $resposta = $this->post("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/dec/importar", [
            'ficheiro' => new UploadedFile($caminho, 'dec.xlsx', null, null, true),
        ], ['Accept' => 'application/json'])->assertOk();

        $this->assertSame(1, $resposta->json('data.trimestre'));
        $this->assertSame(2, $resposta->json('data.alunos'));
        $this->assertEqualsCanonicalizing([
            ['aluno_id' => $this->aluno->id, 'trimestre' => 1, 'tipo' => 'ACS', 'numero' => 1, 'valor' => 12],
            ['aluno_id' => $this->aluno->id, 'trimestre' => 1, 'tipo' => 'ACS', 'numero' => 2, 'valor' => 14.5],
            ['aluno_id' => $this->aluno->id, 'trimestre' => 1, 'tipo' => 'AT', 'numero' => 1, 'valor' => 11],
        ], $resposta->json('data.notas'));
        $avisos = implode(' | ', $resposta->json('data.avisos'));
        $this->assertStringContainsString('só o 1.º trimestre está aberto', $avisos);
        $this->assertStringContainsString('Aluno de fora', $avisos);
        $this->assertStringContainsString('(25)', $avisos);
        $this->assertSame(0, Nota::query()->count());

        $this->actingAs($this->aluno->user)->post("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/dec/importar", [
            'ficheiro' => new UploadedFile($caminho, 'dec.xlsx', null, null, true),
        ], ['Accept' => 'application/json'])->assertForbidden();
    }

    public function test_the_dec_only_accepts_acs_and_at(): void
    {
        $this->actingAs($this->professor->user);

        $this->putJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/dec", ['notas' => [
            ['aluno_id' => $this->aluno->id, 'trimestre' => 1, 'tipo' => 'ACP', 'numero' => 1, 'valor' => 12],
        ]])->assertUnprocessable()->assertJsonValidationErrors('notas.0.tipo');

        $this->putJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/dec", ['notas' => [
            ['aluno_id' => $this->aluno->id, 'tipo' => 'ACS', 'numero' => 1, 'valor' => 12],
        ]])->assertUnprocessable()->assertJsonValidationErrors('notas.0.trimestre');
    }

    public function test_others_only_read_the_dec(): void
    {
        $this->actingAs(User::factory()->secretaria()->create())
            ->getJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/dec")->assertOk()->assertJsonPath('data.pode_editar', false);
        $this->actingAs($this->aluno->user)
            ->getJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/dec")->assertForbidden();
        $this->actingAs($this->criarOutraTurma()['turma_disciplina']->professor->user)
            ->putJson("/api/v1/turma-disciplinas/{$this->turmaDisciplina->id}/dec", ['notas' => []])->assertForbidden();
    }
}
