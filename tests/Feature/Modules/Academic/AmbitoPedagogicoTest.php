<?php

namespace Tests\Feature\Modules\Academic;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\NivelEnsino;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\User;
use App\Modules\Planning\Models\FuncaoPedagogica as Funcao;
use App\Modules\Students\Models\Aluno;
use App\Modules\Teachers\Models\Professor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Perfis da gestão pedagógica com âmbito: o Director Adjunto Pedagógico e o Coordenador de um
 * ciclo vêem as classes do ciclo, o Coordenador de Classe a classe, o Director de Turma a turma e
 * o Delegado de Disciplina a sua disciplina no ciclo. Quem tem também um perfil geral vê tudo.
 */
class AmbitoPedagogicoTest extends TestCase
{
    use RefreshDatabase;

    private AnoLectivo $ano;

    /** @var array<string, Turma> */
    private array $turmas = [];

    private Disciplina $matematica;

    private Disciplina $biologia;

    protected function setUp(): void
    {
        parent::setUp();
        NivelEnsino::factory()->comCiclosPadrao()->create();
        $this->ano = AnoLectivo::factory()->activo()->create();
        $this->matematica = Disciplina::factory()->create(['nome' => 'Matemática']);
        $this->biologia = Disciplina::factory()->create(['nome' => 'Biologia']);

        foreach (['8A' => 8, '8B' => 8, '9A' => 9, '11A' => 11] as $nome => $classe) {
            $turma = Turma::factory()->create(['ano_lectivo_id' => $this->ano->id, 'nome' => $nome, 'classe' => $classe]);
            TurmaDisciplina::factory()->create(['turma_id' => $turma->id, 'disciplina_id' => $this->matematica->id]);
            TurmaDisciplina::factory()->create(['turma_id' => $turma->id, 'disciplina_id' => $this->biologia->id]);
            $aluno = Aluno::factory()->create();
            Matricula::factory()->create(['aluno_id' => $aluno->id, 'turma_id' => $turma->id, 'ano_lectivo_id' => $this->ano->id]);
            $this->turmas[$nome] = $turma;
        }
    }

    /**
     * @return list<string>
     */
    private function turmasVistas(User $user): array
    {
        return collect($this->actingAs($user)->getJson('/api/v1/turmas')->assertOk()->json('data'))->pluck('nome')->sort()->values()->all();
    }

    private function comFuncao(string $perfil, array $funcao): User
    {
        $user = User::factory()->comPerfil($perfil)->create();
        Funcao::factory()->create(['user_id' => $user->id, 'disciplina_id' => null, ...$funcao]);

        return $user;
    }

    public function test_the_cycle_deputy_director_sees_and_manages_only_the_classes_of_the_cycle(): void
    {
        $dap = User::factory()->comPerfil('director_adjunto_pedagogico_1ciclo')->create();

        $this->assertSame(['8A', '8B', '9A'], $this->turmasVistas($dap));
        $this->getJson("/api/v1/turmas/{$this->turmas['11A']->id}")->assertForbidden();
        $this->getJson("/api/v1/turmas/{$this->turmas['8A']->id}")->assertOk()->assertJsonCount(2, 'data.turma_disciplinas');
        $this->assertCount(3, $this->getJson('/api/v1/alunos')->assertOk()->json('data'));

        $this->postJson('/api/v1/turmas', ['nome' => '12B', 'classe' => 12, 'ano_lectivo_id' => $this->ano->id, 'turno' => 'Manhã'])
            ->assertUnprocessable()->assertJsonValidationErrors('classe');
        $this->postJson('/api/v1/turmas', ['nome' => '7A', 'classe' => 7, 'ano_lectivo_id' => $this->ano->id, 'turno' => 'Manhã'])->assertCreated();
        $this->assertFalse($dap->temPermissao('anos_lectivos.gerir'));

        // O Director Adjunto Pedagógico geral vê a escola toda.
        $this->assertSame(['11A', '7A', '8A', '8B', '9A'], $this->turmasVistas(User::factory()->comPerfil('director_adjunto_pedagogico')->create()));
    }

    public function test_the_class_coordinator_sees_the_class_and_the_class_director_the_class_group(): void
    {
        $coordenador = $this->comFuncao('coordenador_classe', ['funcao' => 'coordenador_classe', 'classe' => 8]);
        $this->assertSame(['8A', '8B'], $this->turmasVistas($coordenador));
        $this->assertCount(2, $this->getJson('/api/v1/alunos')->json('data'));
        $deFora = $this->turmas['9A']->turmaDisciplinas()->first();
        $this->getJson("/api/v1/turma-disciplinas/{$deFora->id}/dec")->assertForbidden();
        $this->getJson("/api/v1/turma-disciplinas/{$this->turmas['8B']->turmaDisciplinas()->first()->id}/dec")->assertOk();
        $this->getJson("/api/v1/relatorios/turmas/{$this->turmas['9A']->id}/lista-nominal")->assertForbidden();

        $director = $this->comFuncao('director_classe', ['funcao' => 'director_turma', 'turma_id' => $this->turmas['9A']->id]);
        $this->assertSame(['9A'], $this->turmasVistas($director));
        $this->assertCount(1, $this->getJson('/api/v1/alunos')->json('data'));
        $this->getJson("/api/v1/turmas/{$this->turmas['9A']->id}/horario")->assertOk();
        $this->getJson("/api/v1/turmas/{$this->turmas['8A']->id}/horario")->assertForbidden();
    }

    public function test_the_cycle_subject_delegate_sees_only_the_subject_in_the_cycle(): void
    {
        $professor = Professor::factory()->create();
        $this->turmas['8A']->turmaDisciplinas()->where('disciplina_id', $this->matematica->id)->update(['professor_id' => $professor->id]);
        $this->turmas['11A']->turmaDisciplinas()->where('disciplina_id', $this->matematica->id)->update(['professor_id' => Professor::factory()->create()->id]);
        $this->turmas['8A']->turmaDisciplinas()->where('disciplina_id', $this->biologia->id)->update(['professor_id' => Professor::factory()->create()->id]);

        $this->actingAs(User::factory()->adminEscola()->create())->putJson("/api/v1/professores/{$professor->id}", [
            'name' => $professor->user->name, 'email' => $professor->user->email,
            'funcoes' => [['funcao' => 'delegado_disciplina', 'disciplina_id' => $this->matematica->id, 'nivel' => 'secundario', 'ciclo' => 1]],
        ])->assertOk();
        $delegado = $professor->user->refresh();
        $this->assertTrue($delegado->temPerfil('delegado_disciplina_1ciclo'));
        $this->assertFalse($delegado->temPerfil('delegado_disciplina'));

        $this->assertSame(['8A', '8B', '9A'], $this->turmasVistas($delegado));
        $this->getJson("/api/v1/turmas/{$this->turmas['8A']->id}")->assertOk()
            ->assertJsonCount(1, 'data.turma_disciplinas')
            ->assertJsonPath('data.turma_disciplinas.0.disciplina.nome', 'Matemática');
        $this->getJson("/api/v1/turma-disciplinas/{$this->turmas['8B']->turmaDisciplinas()->where('disciplina_id', $this->matematica->id)->first()->id}/dec")->assertOk();
        $this->getJson("/api/v1/turma-disciplinas/{$this->turmas['8B']->turmaDisciplinas()->where('disciplina_id', $this->biologia->id)->first()->id}/dec")->assertForbidden();
        $this->getJson("/api/v1/turma-disciplinas/{$this->turmas['11A']->turmaDisciplinas()->where('disciplina_id', $this->matematica->id)->first()->id}/dec")->assertForbidden();
        // Os professores de Matemática das turmas do I Ciclo (e não os de Biologia nem os do II Ciclo).
        $deMatematica = TurmaDisciplina::query()->where('disciplina_id', $this->matematica->id)
            ->whereIn('turma_id', [$this->turmas['8A']->id, $this->turmas['8B']->id, $this->turmas['9A']->id])->pluck('professor_id')->sort()->values()->all();
        $this->assertSame($deMatematica, collect($this->getJson('/api/v1/professores')->assertOk()->json('data'))->pluck('id')->sort()->values()->all());
    }

    public function test_a_general_profile_keeps_the_whole_school_and_panels_show_each_scope(): void
    {
        $user = $this->comFuncao('coordenador_classe', ['funcao' => 'coordenador_classe', 'classe' => 8]);
        $user->perfis()->attach(Perfil::doSistema('director_escola'));
        $this->assertCount(4, $this->turmasVistas($user->refresh()));

        $coordenador = $this->comFuncao('coordenador_ciclo', ['funcao' => 'coordenador_ciclo', 'nivel' => 'secundario', 'ciclo' => 2]);
        $this->assertSame(['11A'], $this->turmasVistas($coordenador));
        $bloco = collect($this->getJson('/api/v1/dashboard')->assertOk()->json('data.blocos'))->firstWhere('id', 'ambito_0');
        $this->assertSame('Coordenador de Ciclo — II Ciclo (10.ª–12.ª classe)', $bloco['titulo']);
        $this->assertSame('Turmas', $bloco['indicadores'][0]['label']);
        $this->assertSame(1, $bloco['indicadores'][0]['valor']);
        $this->assertSame('11A', $bloco['tabela']['linhas'][0]['turma']);
    }

    public function test_the_functions_menu_lists_assigns_and_removes_the_functions_of_the_cycle(): void
    {
        $ana = Professor::factory()->create();
        $bruno = Professor::factory()->create();
        $dap = User::factory()->comPerfil('director_adjunto_pedagogico_1ciclo')->create();
        $this->actingAs(User::factory()->comPerfil('director_adjunto_pedagogico_2ciclo')->create())->postJson('/api/v1/funcoes-pedagogicas', [
            'professor_id' => $bruno->id, 'funcao' => 'director_turma', 'turma_id' => $this->turmas['11A']->id,
        ])->assertCreated();

        $this->actingAs($dap);
        $this->getJson('/api/v1/professores/opcoes-funcoes')->assertOk()->assertJsonPath('data.classes_do_ambito', [7, 8, 9]);

        // Fora do ciclo (ou sem ciclo), recusado.
        foreach ([
            ['funcao' => 'coordenador_classe', 'classe' => 11],
            ['funcao' => 'coordenador_ciclo', 'nivel' => 'secundario', 'ciclo' => 2],
            ['funcao' => 'delegado_disciplina', 'disciplina_id' => $this->matematica->id],
            ['funcao' => 'membro_conselho_escola'],
        ] as $funcao) {
            $this->postJson('/api/v1/funcoes-pedagogicas', ['professor_id' => $ana->id, ...$funcao])->assertUnprocessable()->assertJsonValidationErrors('funcoes.0.funcao');
        }

        $this->postJson('/api/v1/funcoes-pedagogicas', ['professor_id' => $ana->id, 'funcao' => 'director_turma', 'turma_id' => $this->turmas['8A']->id])->assertCreated();
        $this->postJson('/api/v1/funcoes-pedagogicas', ['professor_id' => $ana->id, 'funcao' => 'coordenador_ciclo', 'nivel' => 'secundario', 'ciclo' => 1])->assertCreated();
        $this->assertTrue($ana->user->refresh()->temPerfil('coordenador_ciclo'));
        $this->postJson('/api/v1/funcoes-pedagogicas', ['professor_id' => $bruno->id, 'funcao' => 'director_turma', 'turma_id' => $this->turmas['8A']->id])
            ->assertUnprocessable()->assertJsonValidationErrors('funcao');
        $this->postJson('/api/v1/funcoes-pedagogicas', ['professor_id' => $ana->id, 'funcao' => 'director_turma', 'turma_id' => $this->turmas['11A']->id])
            ->assertUnprocessable()->assertJsonValidationErrors('funcoes.0.funcao');
        $this->postJson('/api/v1/funcoes-pedagogicas', ['professor_id' => $bruno->id, 'funcao' => 'delegado_disciplina', 'disciplina_id' => $this->biologia->id, 'nivel' => 'secundario', 'ciclo' => 1])->assertCreated();
        $this->assertTrue($bruno->user->refresh()->temPerfil('delegado_disciplina_1ciclo'));

        // Quem não atribui funções (coordenador de classe, secretaria) não o faz.
        $this->actingAs($this->comFuncao('coordenador_classe', ['funcao' => 'coordenador_classe', 'classe' => 8]))->getJson('/api/v1/funcoes-pedagogicas?funcao=director_turma')->assertForbidden();
        $this->actingAs(User::factory()->comPerfil('chefe_secretaria')->create())->postJson('/api/v1/funcoes-pedagogicas', [])->assertForbidden();
        $this->actingAs($dap);

        // A lista mostra só as do ciclo: a direcção da 11A (II Ciclo) não aparece nem se retira.
        $directores = $this->getJson('/api/v1/funcoes-pedagogicas?funcao=director_turma')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.professor', $ana->user->name)->assertJsonPath('data.0.turma.nome', '8A')->json('data');
        $daOutroCiclo = Funcao::query()->where('turma_id', $this->turmas['11A']->id)->value('id');
        $this->deleteJson("/api/v1/funcoes-pedagogicas/{$daOutroCiclo}")->assertForbidden();

        $this->deleteJson("/api/v1/funcoes-pedagogicas/{$directores[0]['id']}")->assertNoContent();
        $this->assertFalse($ana->user->refresh()->temPerfil('director_classe'));
        $this->assertTrue($bruno->user->refresh()->temPerfil('director_classe'));
    }
}
