<?php

namespace Tests\Feature\Modules\Academic;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Aula;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\NivelEnsino;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Assessments\Models\Questionario;
use App\Modules\Attendance\Models\Presenca;
use App\Modules\Discipline\Models\Ocorrencia;
use App\Modules\Examinations\Models\Exame;
use App\Modules\Grades\Models\Nota;
use App\Modules\HumanResources\Models\AvaliacaoDesempenho;
use App\Modules\Identity\Models\User;
use App\Modules\Planning\Models\DocumentoPlanificacao;
use App\Modules\Planning\Models\FuncaoPedagogica as Funcao;
use App\Modules\Planning\Models\Planificacao;
use App\Modules\Students\Models\Aluno;
use App\Modules\Teachers\Models\Professor;
use App\Modules\Timetables\Models\Horario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as Rota;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Separação total dos dados por ciclo: os perfis com âmbito no I Ciclo (Director Adjunto
 * Pedagógico, Coordenador de Ciclo e de Classe, Director de Turma, Delegado de Disciplina) não
 * obtêm, em nenhuma rota de consulta da API, dados de alunos, turmas, professores, notas, faltas,
 * ocorrências, exames, testes, avaliações de desempenho ou planificação do II Ciclo.
 */
class SeparacaoCicloTest extends TestCase
{
    use RefreshDatabase;

    private const MARCA = 'SEGREDO-II';

    /** @var array<string, int> */
    private array $ids = [];

    private Turma $turmaUm;

    private Disciplina $disciplina;

    /**
     * Os perfis com âmbito no I Ciclo.
     *
     * @return array<string, array{0: string}>
     */
    public static function perfisDoPrimeiroCiclo(): array
    {
        return [
            'Director Adjunto Pedagógico do I Ciclo' => ['dap'],
            'Coordenador do I Ciclo' => ['coordenador_ciclo'],
            'Coordenador da 8.ª classe' => ['coordenador_classe'],
            'Director de Turma do I Ciclo' => ['director_turma'],
            'Delegado de Física do I Ciclo' => ['delegado'],
        ];
    }

    private function utilizador(string $perfil): User
    {
        if ($perfil === 'dap') {
            return User::factory()->comPerfil('director_adjunto_pedagogico_1ciclo')->create();
        }

        [$slug, $funcao] = match ($perfil) {
            'coordenador_ciclo' => ['coordenador_ciclo', ['funcao' => 'coordenador_ciclo', 'nivel' => 'secundario', 'ciclo' => 1]],
            'coordenador_classe' => ['coordenador_classe', ['funcao' => 'coordenador_classe', 'classe' => 8]],
            'director_turma' => ['director_classe', ['funcao' => 'director_turma', 'turma_id' => $this->turmaUm->id]],
            'delegado' => ['delegado_disciplina_1ciclo', ['funcao' => 'delegado_disciplina', 'disciplina_id' => $this->disciplina->id, 'nivel' => 'secundario', 'ciclo' => 1]],
        };
        $user = User::factory()->comPerfil($slug)->create();
        Funcao::factory()->create(['user_id' => $user->id, 'disciplina_id' => null, ...$funcao]);

        return $user;
    }

    protected function setUp(): void
    {
        parent::setUp();
        NivelEnsino::factory()->comCiclosPadrao()->create();
        $ano = AnoLectivo::factory()->activo()->create(['ano' => 2026]);
        $disciplina = Disciplina::factory()->create(['nome' => 'Física']);

        foreach (['UM' => 8, 'DOIS' => 11] as $sufixo => $classe) {
            $marca = $sufixo === 'DOIS' ? self::MARCA : 'CICLO-I';
            $turma = Turma::factory()->create(['ano_lectivo_id' => $ano->id, 'classe' => $classe, 'nome' => "TURMA-{$marca}"]);
            $professor = Professor::factory()->create(['user_id' => User::factory()->comPerfil('professor')->create(['name' => "PROF-{$marca}"])->id]);
            $td = TurmaDisciplina::factory()->create(['turma_id' => $turma->id, 'disciplina_id' => $disciplina->id, 'professor_id' => $professor->id]);
            $aluno = Aluno::factory()->create(['user_id' => User::factory()->comPerfil('aluno')->create(['name' => "ALUNO-{$marca}"])->id, 'numero_matricula' => "MAT-{$marca}"]);
            Matricula::factory()->create(['aluno_id' => $aluno->id, 'turma_id' => $turma->id, 'ano_lectivo_id' => $ano->id]);
            $aula = Aula::factory()->create(['turma_disciplina_id' => $td->id, 'titulo' => "AULA-{$marca}"]);
            Presenca::factory()->create(['aluno_id' => $aluno->id, 'aula_id' => $aula->id, 'status' => 'falta']);
            Nota::factory()->create(['aluno_id' => $aluno->id, 'turma_disciplina_id' => $td->id, 'tipo' => 'ACS', 'numero' => 1, 'valor' => 13]);
            Ocorrencia::factory()->create(['aluno_id' => $aluno->id, 'descricao' => "OCORRENCIA-{$marca}"]);
            (new Exame)->forceFill(['escola_id' => $turma->escola_id, 'disciplina_id' => $disciplina->id, 'classe' => $classe, 'ano_lectivo_id' => $ano->id, 'epoca' => 'normal',
                'data' => now()->addDays(10)->toDateString(), 'hora_inicio' => '08:00', 'duracao' => 120, 'sala' => "SALA-{$marca}", 'estado' => 'agendado'])->save();
            Horario::factory()->create(['turma_id' => $turma->id, 'turma_disciplina_id' => $td->id, 'sala' => "SALA-{$marca}"]);
            (new Questionario)->forceFill(['escola_id' => $turma->escola_id, 'turma_disciplina_id' => $td->id, 'titulo' => "TESTE-{$marca}", 'inicio' => now(), 'fim' => now()->addDay(),
                'duracao_minutos' => 30, 'publicado' => true])->save();
            (new AvaliacaoDesempenho)->forceFill(['escola_id' => $turma->escola_id, 'professor_id' => $professor->id, 'ano' => 2026, 'criterios' => ['planificacao' => 4],
                'classificacao' => 14, 'mencao' => 'Bom', 'estado' => 'rascunho', 'pontos_fortes' => "AVALIACAO-{$marca}"])->save();
            (new DocumentoPlanificacao)->forceFill(['escola_id' => $turma->escola_id, 'tipo' => 'programa', 'classe' => $classe, 'titulo' => "PROGRAMA-{$marca}",
                'ficheiro_path' => 'x.pdf', 'nome_original' => 'x.pdf'])->save();
            Planificacao::factory()->create(['tipo' => 'aula', 'classe' => $classe, 'disciplina_id' => $disciplina->id, 'professor_id' => $professor->id, 'titulo' => "PLANO-{$marca}"]);

            if ($sufixo === 'DOIS') {
                $this->ids = ['turma' => $turma->id, 'aluno' => $aluno->id, 'professor' => $professor->id, 'turma_disciplina' => $td->id, 'aula' => $aula->id];
            } else {
                $this->turmaUm = $turma;
                $this->disciplina = $disciplina;
            }
        }
    }

    #[DataProvider('perfisDoPrimeiroCiclo')]
    public function test_profiles_of_the_first_cycle_get_no_data_of_the_second_cycle(string $perfil): void
    {
        $fugas = $this->rotasComDadosDoSegundoCiclo($this->utilizador($perfil));

        $this->assertSame([], $fugas, 'Rotas que mostram dados do II Ciclo: '.implode(', ', $fugas));
    }

    /**
     * Controlo: quem vê a escola inteira (Director Adjunto Pedagógico geral) encontra o II Ciclo,
     * o que prova que a verificação percorre as rotas com os dados.
     */
    public function test_whole_school_profiles_do_see_the_second_cycle(): void
    {
        $fugas = $this->rotasComDadosDoSegundoCiclo(User::factory()->comPerfil('director_adjunto_pedagogico')->create());

        $this->assertContains('api/v1/turmas', $fugas);
        $this->assertContains('api/v1/alunos', $fugas);
        $this->assertGreaterThan(10, count($fugas));
    }

    /**
     * Rotas GET da API cuja resposta contém dados do II Ciclo (com os parâmetros das rotas
     * preenchidos com registos do II Ciclo).
     *
     * @return list<string>
     */
    private function rotasComDadosDoSegundoCiclo(User $user): array
    {
        $this->actingAs($user);
        $fugas = [];

        foreach (Route::getRoutes()->getRoutes() as $rota) {
            /** @var Rota $rota */
            if (! in_array('GET', $rota->methods(), true) || ! str_starts_with($rota->uri(), 'api/v1/') || str_contains($rota->uri(), 'publico')) {
                continue;
            }

            $uri = preg_replace_callback('/\{(\w+)\??\}/', fn (array $m) => (string) ($this->ids[$m[1]] ?? $this->ids[str_replace('_id', '', $m[1])] ?? 'x'), $rota->uri());

            if (str_contains($uri, '/x')) {
                continue;
            }

            $resposta = $this->getJson('/'.$uri);

            if ($resposta->status() === 200 && str_contains((string) $resposta->getContent(), self::MARCA)) {
                $fugas[] = $rota->uri();
            }
        }

        return $fugas;
    }
}
