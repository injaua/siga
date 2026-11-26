<?php

namespace Tests\Feature\Shared;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Grades\Models\Nota;
use App\Modules\Identity\Models\User;
use App\Modules\Library\Models\Livro;
use App\Modules\Students\Models\Aluno;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Importação em massa a partir de Excel ou CSV, com validação prévia linha a linha.
 */
class ImportacaoTest extends TestCase
{
    use RefreshDatabase;

    private function csv(string $conteudo): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('dados.csv', "\xEF\xBB\xBF".$conteudo);
    }

    public function test_students_are_imported_with_their_class_and_invalid_rows_are_reported(): void
    {
        $turma = Turma::factory()->create(['ano_lectivo_id' => AnoLectivo::factory()->activo()->create()->id, 'nome' => '8.ª A']);
        $chefe = User::factory()->comPerfil('chefe_secretaria')->create();
        $ficheiro = "Nome*;Email*;Data de nascimento;Sexo (M/F);Turma\nAna Cossa;ana@escola.test;10/02/2013;F;8.ª A\nSem Email;;;M;\nBento;bento@escola.test;;Masculino;9.ª Z\n";

        $this->actingAs($chefe)->getJson('/api/v1/importacoes')->assertOk()->assertJsonFragment(['tipo' => 'alunos']);
        $this->assertStringStartsWith('PK', $this->actingAs($chefe)->get('/api/v1/importacoes/alunos/modelo')->assertOk()->getContent());

        $this->actingAs($chefe)->post('/api/v1/importacoes/alunos/validar', ['ficheiro' => $this->csv($ficheiro)], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.validas', 1)->assertJsonPath('data.invalidas', 2);

        $resultado = $this->actingAs($chefe)->post('/api/v1/importacoes/alunos', ['ficheiro' => $this->csv($ficheiro)], ['Accept' => 'application/json'])->assertOk()->json('data');

        $this->assertSame(1, $resultado['importadas']);
        $this->assertCount(2, $resultado['rejeitadas']);
        $aluno = Aluno::query()->with(['user', 'matriculaActual'])->first();
        $this->assertSame(['Ana Cossa', 'F', '2013-02-10', $turma->id], [$aluno->user->name, $aluno->sexo, $aluno->data_nascimento->toDateString(), $aluno->matriculaActual->turma_id]);
    }

    public function test_each_type_requires_its_permission(): void
    {
        $bibliotecario = User::factory()->comPerfil('bibliotecario')->create();

        $this->actingAs($bibliotecario)->post('/api/v1/importacoes/alunos', ['ficheiro' => $this->csv("Nome*\nA\n")], ['Accept' => 'application/json'])->assertForbidden();
        $this->actingAs($bibliotecario)->post('/api/v1/importacoes/livros', ['ficheiro' => $this->csv("Título*,Exemplares*\nOs Lusíadas,3\n")], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.importadas', 1);
        $this->assertSame(3, Livro::query()->first()->exemplares);
    }

    public function test_old_grades_are_imported_into_the_class_of_that_year(): void
    {
        $ano = AnoLectivo::factory()->create(['ano' => 2024, 'activo' => false]);
        $turma = Turma::factory()->create(['ano_lectivo_id' => $ano->id]);
        $turmaDisciplina = TurmaDisciplina::factory()->create(['turma_id' => $turma->id]);
        $aluno = Aluno::factory()->create(['numero_matricula' => '20240001']);
        Matricula::factory()->create(['aluno_id' => $aluno->id, 'turma_id' => $turma->id, 'ano_lectivo_id' => $ano->id]);
        $disciplina = $turmaDisciplina->disciplina->nome;
        $validador = User::factory()->comPerfil('validador_resultados')->create();

        $ficheiro = "Número de matrícula*;Ano lectivo*;Disciplina*;Trimestre*;Tipo (ACS/ACP/AT)*;Número;Nota*\n20240001;2024;{$disciplina};1;acs;1;14,5\n20240001;2023;{$disciplina};1;ACS;1;12\n";
        $this->actingAs($validador)->post('/api/v1/importacoes/notas', ['ficheiro' => $this->csv($ficheiro)], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.importadas', 1);

        $this->assertEquals(14.5, Nota::query()->where('aluno_id', $aluno->id)->value('valor'));
    }
}
