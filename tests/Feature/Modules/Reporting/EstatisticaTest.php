<?php

namespace Tests\Feature\Modules\Reporting;

use App\Modules\Academic\Models\Turma;
use App\Modules\Grades\Models\Nota;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Entidade;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CriaCenarioEscolar;
use Tests\TestCase;

/**
 * Mapas estatísticos, exportação de tabelas e comparativo das escolas da rede.
 */
class EstatisticaTest extends TestCase
{
    use CriaCenarioEscolar, RefreshDatabase;

    public function test_enrolment_map_counts_students_by_grade_sex_and_age(): void
    {
        $this->criarCenario(8);
        $this->aluno->update(['sexo' => 'F', 'data_nascimento' => '2013-01-10']);
        $outro = $this->matricularNovoAluno(Turma::query()->first());
        $outro->update(['sexo' => 'M', 'data_nascimento' => '2012-06-01']);

        $mapa = $this->actingAs(User::factory()->comPerfil('director_escola')->create())->getJson('/api/v1/relatorios/estatistica-oficial/efectivos')->assertOk()->json('data');

        $this->assertSame(['classe' => 8, 'turmas' => 1, 'hm' => 2, 'm' => 1, 'repetentes_hm' => 0, 'repetentes_m' => 0], $mapa['por_classe'][0]);
        $this->assertSame(['13'], $mapa['idades']);
        $this->assertSame(2, $mapa['por_idade'][0]['13']);

        $this->actingAs(User::factory()->comPerfil('director_escola')->create())->getJson('/api/v1/relatorios/estatistica-oficial/aproveitamento')->assertOk()
            ->assertJsonPath('data.por_classe.0.matriculados_hm', 2)->assertJsonPath('data.por_classe.0.sem_situacao', 2);
        $this->actingAs($this->aluno->user)->getJson('/api/v1/relatorios/estatistica-oficial/efectivos')->assertForbidden();
    }

    public function test_tables_export_to_excel_and_csv(): void
    {
        $user = User::factory()->comPerfil('professor')->create();
        $dados = ['titulo' => 'Lista de alunos', 'colunas' => ['Nome', 'Nota'], 'linhas' => [['Ana', 14], ['Bento', 9.5]]];

        $xlsx = $this->actingAs($user)->postJson('/api/v1/exportar', [...$dados, 'formato' => 'xlsx'])->assertOk();
        $this->assertStringStartsWith('PK', $xlsx->getContent());
        $this->assertStringContainsString('lista-de-alunos', $xlsx->headers->get('Content-Disposition'));

        $csv = $this->actingAs($user)->postJson('/api/v1/exportar', [...$dados, 'formato' => 'csv'])->assertOk()->getContent();
        $this->assertStringContainsString('Bento;9,5', $csv);
    }

    public function test_networks_compare_their_schools_and_get_alerts(): void
    {
        $this->criarCenario();
        Nota::factory()->create(['aluno_id' => $this->aluno->id, 'turma_disciplina_id' => $this->turmaDisciplina->id, 'trimestre' => 1, 'valor' => 15]);
        $escola = Entidade::query()->escolas()->first();
        $rede = Entidade::factory()->rede()->create();
        $escola->update(['rede_id' => $rede->id]);
        Entidade::factory()->create(['rede_id' => $rede->id, 'nome' => 'Escola B']);

        $admin = User::factory()->comPerfil('rede_admin')->create(['entidade_id' => $rede->id]);
        $dados = $this->actingAs($admin)->getJson('/api/v1/rede/comparativo')->assertOk()->json('data');

        $this->assertCount(2, $dados['escolas']);
        $linha = collect($dados['escolas'])->firstWhere('id', $escola->id);
        $this->assertSame([1, 100], [$linha['alunos'], (int) $linha['positivas']]);

        $this->actingAs(User::factory()->comPerfil('director_escola')->create())->getJson('/api/v1/rede/comparativo')->assertForbidden();
    }
}
