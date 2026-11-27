<?php

namespace Database\Seeders;

use App\Modules\Academic\Enums\TipoConteudo;
use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\NivelEnsino;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Assessments\Models\Submissao;
use App\Modules\Attendance\Enums\EstadoPresenca;
use App\Modules\Attendance\Models\Presenca;
use App\Modules\Grades\Enums\TipoNota;
use App\Modules\Grades\Models\Nota;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Enums\NivelOrganizacional;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Organizations\Services\EstruturaService;
use App\Modules\Schools\Models\Configuracao;
use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Students\Models\Aluno;
use App\Modules\Teachers\Models\Professor;
use App\Modules\Timetables\Enums\DiaSemana;
use App\Modules\Timetables\Enums\Turno;
use App\Modules\Timetables\Models\TempoLectivo;
use App\Modules\Timetables\Services\HorarioService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Dados de demonstração: o Administrador da plataforma, uma escola secundária (Namaacha,
 * Província de Maputo) com o ano lectivo 2026 em curso e uma rede de escolas com uma escola.
 * Todas as contas usam a palavra-passe "password".
 */
class DatabaseSeeder extends Seeder
{
    private const SENHA = 'password';

    private const NOMES_M = ['António', 'Carlos', 'Fernando', 'Hélder', 'Inácio', 'Jaime', 'Lourenço', 'Manuel', 'Nelson', 'Paulo', 'Rui', 'Samuel', 'Tomás', 'Valter', 'Zacarias', 'Edson', 'Gildo', 'Celso'];

    private const NOMES_F = ['Albertina', 'Beatriz', 'Celeste', 'Dércia', 'Esperança', 'Felismina', 'Graça', 'Hortência', 'Isabel', 'Joana', 'Luísa', 'Marta', 'Nádia', 'Olga', 'Palmira', 'Rosa', 'Sónia', 'Telma'];

    private const APELIDOS = ['Macuácua', 'Cossa', 'Mondlane', 'Nhantumbo', 'Sitoe', 'Tembe', 'Mabunda', 'Chissano', 'Langa', 'Muianga', 'Bila', 'Matsinhe', 'Machava', 'Zimba', 'Cumbe', 'Novela', 'Mucavele', 'Massinga', 'Chambal', 'Uamusse'];

    /**
     * Plano de estudos do ESG (2.º ciclo) usado nas turmas de demonstração.
     *
     * @var array<string, string>
     */
    private const DISCIPLINAS = [
        'Português' => 'PORT',
        'Inglês' => 'ING',
        'Matemática' => 'MAT',
        'Física' => 'FIS',
        'Química' => 'QUIM',
        'Biologia' => 'BIO',
        'Geografia' => 'GEO',
        'História' => 'HIST',
        'Filosofia' => 'FIL',
        'Educação Física' => 'EF',
        'Desenho e Geometria Descritiva' => 'DGD',
        'Tecnologias de Informação e Comunicação' => 'TIC',
    ];

    /**
     * Tempos lectivos semanais por disciplina nas turmas de demonstração (30: 6 tempos × 5 dias).
     *
     * @var array<string, int>
     */
    private const CARGA_HORARIA = [
        'Português' => 4,
        'Inglês' => 3,
        'Matemática' => 4,
        'Física' => 2,
        'Química' => 2,
        'Biologia' => 3,
        'Geografia' => 2,
        'História' => 2,
        'Filosofia' => 2,
        'Educação Física' => 2,
        'Desenho e Geometria Descritiva' => 2,
        'Tecnologias de Informação e Comunicação' => 2,
    ];

    /**
     * Início, número de tempos e posição do intervalo grande de cada turno (tempos de 45 min):
     * curso diurno (manhã e tarde) com 6 tempos e nocturno com 5. Para a escola em escala (500
     * alunos por classe), corra depois EscolaDemonstracaoEscalaSeeder.
     *
     * @var array<string, array{inicio: string, tempos: int, intervalo_apos: int}>
     */
    private const TURNOS = [
        'Manhã' => ['inicio' => '07:00', 'tempos' => 6, 'intervalo_apos' => 3],
        'Tarde' => ['inicio' => '12:30', 'tempos' => 6, 'intervalo_apos' => 3],
        'Noite' => ['inicio' => '17:45', 'tempos' => 5, 'intervalo_apos' => 2],
    ];

    public function run(): void
    {
        fake()->seed(2026);

        $this->call(DadosReferenciaSeeder::class);

        $escola = $this->criarEstrutura();

        app(ContextoEscola::class)->executarEm($escola, function () use ($escola) {
            $this->criarEscolaDemonstracao();
            $this->call(GestaoDemonstracaoSeeder::class, parameters: ['escola' => $escola]);
        });
    }

    /**
     * Escolas e redes registadas pela regra de criação automática (cada uma com o seu
     * administrador e as suas configurações). Devolve a escola de demonstração.
     */
    private function criarEstrutura(): Entidade
    {
        $estrutura = app(EstruturaService::class);

        User::factory()->admin()->create(['name' => 'Administrador', 'email' => 'admin@siga.test']);

        $escola = $estrutura->criar(
            [
                'nivel' => NivelOrganizacional::Escola->value,
                'nome' => 'Escola Secundária de Demonstração',
                'codigo' => 'ESG-NMC-001',
                'provincia' => 'Maputo',
                'distrito' => 'Namaacha',
                'zip' => 'ZIP Namaacha-Sede',
                'localizacao' => 'Vila da Namaacha',
                'contacto' => '21 000 000',
                'tipo_escola' => 'Pública',
                'nivel_ensino' => 'Ensino Secundário Geral',
            ],
            $this->conta('Administrador da Escola', 'admin.escola@siga.test'),
            $this->conta('Directora da Escola', 'director@siga.test'),
        );

        User::factory()->secretaria()->create(['name' => 'Secretaria Académica', 'email' => 'secretaria@siga.test', 'entidade_id' => $escola->id]);

        // Rede de escolas com a sua própria escola e um supervisor pedagógico.
        $rede = $estrutura->criar(
            ['nivel' => NivelOrganizacional::Rede->value, 'nome' => 'Rede de Escolas Comunitárias', 'codigo' => 'REDE-01'],
            $this->conta('Administrador da Rede', 'rede@siga.test'),
        );
        User::factory()->comPerfil('supervisor_rede')->create(['name' => 'Supervisor da Rede', 'email' => 'supervisor@siga.test', 'entidade_id' => $rede->id]);

        $estrutura->criar(
            [
                'nivel' => NivelOrganizacional::Escola->value,
                'nome' => 'Escola Secundária Comunitária de Boane',
                'codigo' => 'ESG-BOA-001',
                'rede_id' => $rede->id,
                'provincia' => 'Maputo',
                'distrito' => 'Boane',
                'tipo_escola' => 'Comunitária',
                'nivel_ensino' => 'Ensino Secundário Geral',
            ],
            $this->conta('Administrador da Escola de Boane', 'admin.boane@siga.test'),
        );

        return $escola;
    }

    /**
     * @return array{name: string, email: string, password: string}
     */
    private function conta(string $nome, string $email): array
    {
        return ['name' => $nome, 'email' => $email, 'password' => self::SENHA];
    }

    private function criarEscolaDemonstracao(): void
    {
        Configuracao::query()->updateOrCreate(['chave' => 'trimestre_actual'], ['valor' => '1']);

        AnoLectivo::factory()->create(['ano' => 2025, 'data_inicio' => '2025-02-03', 'data_fim' => '2025-12-12']);
        $ano = AnoLectivo::query()->updateOrCreate(['ano' => 2026], ['data_inicio' => '2026-02-02', 'data_fim' => '2026-12-11', 'activo' => true]);
        // Escola secundária: I Ciclo (7.ª–9.ª) e II Ciclo (10.ª–12.ª).
        NivelEnsino::factory()->comCiclosPadrao()->create();

        $disciplinas = collect(self::DISCIPLINAS)
            ->map(fn (string $codigo, string $nome) => Disciplina::query()->create(['nome' => $nome, 'codigo' => $codigo]));

        $professores = $this->criarProfessores($disciplinas->keys()->all());

        $this->criarTemposLectivos();
        $turmas = [];

        foreach ([[10, 'A'], [10, 'B'], [11, 'A'], [12, 'A']] as $indice => [$classe, $letra]) {
            $turma = Turma::query()->create([
                'ano_lectivo_id' => $ano->id,
                'nome' => "{$classe}ª {$letra}",
                'classe' => $classe,
                'turno' => $indice % 2 === 0 ? 'Manhã' : 'Tarde',
                'sala' => 'Sala '.($indice + 1),
            ]);

            $turmaDisciplinas = $disciplinas->map(fn (Disciplina $disciplina, string $nome) => TurmaDisciplina::query()->create([
                'turma_id' => $turma->id,
                'disciplina_id' => $disciplina->id,
                'professor_id' => $professores[$nome]->id,
                'carga_horaria' => self::CARGA_HORARIA[$nome],
            ]));
            $turmas[] = $turma;

            $alunos = $this->criarAlunos($turma, $indice === 0 ? 'aluno@siga.test' : null);

            $this->criarActividadePedagogica($turmaDisciplinas->only(['Biologia', 'Matemática', 'Português'])->all(), $alunos);
        }

        foreach ($turmas as $turma) {
            $this->gerarHorario($turma);
        }

        $this->criarEncarregadoDemo($turmas);
    }

    /**
     * Encarregado de demonstração com dois educandos em turmas diferentes
     * (o aluno de demonstração e um aluno da 11.ª classe).
     *
     * @param  list<Turma>  $turmas
     */
    private function criarEncarregadoDemo(array $turmas): void
    {
        $user = User::factory()->comPerfil('encarregado')->create([
            'name' => 'Ernesto Macuácua',
            'email' => 'encarregado@siga.test',
        ]);

        $encarregado = $user->encarregado()->create(['contacto' => '841234567', 'profissao' => 'Enfermeiro']);

        $alunoDemo = User::query()->where('email', 'aluno@siga.test')->firstOrFail()->aluno;
        $outroEducando = $turmas[2]->matriculasActivas()->with('aluno')->first()->aluno;

        $encarregado->educandos()->attach([
            $alunoDemo->id => ['parentesco' => 'Pai'],
            $outroEducando->id => ['parentesco' => 'Pai'],
        ]);
    }

    private function criarTemposLectivos(): void
    {
        foreach (self::TURNOS as $turno => $definicao) {
            $minutos = (int) substr($definicao['inicio'], 0, 2) * 60 + (int) substr($definicao['inicio'], 3, 2);

            for ($numero = 1; $numero <= $definicao['tempos']; $numero++) {
                TempoLectivo::query()->create([
                    'turno' => Turno::from($turno)->value,
                    'numero' => $numero,
                    'hora_inicio' => sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60),
                    'hora_fim' => sprintf('%02d:%02d', intdiv($minutos + 45, 60), ($minutos + 45) % 60),
                ]);

                $minutos += 45 + ($numero === $definicao['intervalo_apos'] ? 20 : 5);
            }
        }
    }

    /**
     * Preenche a grelha da turma respeitando as regras do HorarioService (sem conflitos de
     * professor nem de sala), espalhando cada disciplina pelos dias da semana.
     */
    private function gerarHorario(Turma $turma): void
    {
        $servico = app(HorarioService::class);
        $tempos = TempoLectivo::query()->where('turno', $turma->turno)->orderBy('numero')->get();
        $dias = array_slice(DiaSemana::cases(), 0, 5);
        $ocupados = [];

        $turmaDisciplinas = $turma->turmaDisciplinas()->with(['disciplina', 'turma', 'professor.user'])->get()
            ->sortByDesc('carga_horaria');

        foreach ($turmaDisciplinas as $turmaDisciplina) {
            $porDia = [];

            for ($i = 0; $i < $turmaDisciplina->carga_horaria; $i++) {
                $candidatos = [];
                foreach ($dias as $dia) {
                    foreach ($tempos as $tempo) {
                        if (! isset($ocupados[$dia->value][$tempo->id])) {
                            $candidatos[] = [$dia, $tempo, ($porDia[$dia->value] ?? 0) * 100 + fake()->numberBetween(0, 99)];
                        }
                    }
                }

                usort($candidatos, fn (array $a, array $b) => $a[2] <=> $b[2]);

                foreach ($candidatos as [$dia, $tempo]) {
                    try {
                        $servico->alocar($turmaDisciplina, $dia, $tempo);
                    } catch (ValidationException) {
                        continue;
                    }

                    $ocupados[$dia->value][$tempo->id] = true;
                    $porDia[$dia->value] = ($porDia[$dia->value] ?? 0) + 1;
                    break;
                }
            }
        }
    }

    /**
     * @param  list<string>  $disciplinas
     * @return array<string, Professor>
     */
    private function criarProfessores(array $disciplinas): array
    {
        $professores = [];

        foreach ($disciplinas as $indice => $disciplina) {
            $feminino = $indice % 2 === 1;
            $nome = fake()->randomElement($feminino ? self::NOMES_F : self::NOMES_M).' '.fake()->randomElement(self::APELIDOS);
            $email = $disciplina === 'Biologia' ? 'professor@siga.test' : 'prof.'.($indice + 1).'@siga.test';

            $user = User::factory()->comPerfil('professor')->create(['name' => $nome, 'email' => $email]);

            $professores[$disciplina] = $user->professor()->create([
                'especialidade' => $disciplina,
                'contacto' => fake()->numerify('84#######'),
            ]);
            $professores[$disciplina]->disciplinas()->attach(Disciplina::query()->where('nome', $disciplina)->value('id'));
        }

        return $professores;
    }

    /**
     * @return list<Aluno>
     */
    private function criarAlunos(Turma $turma, ?string $emailDemo): array
    {
        $alunos = [];

        for ($i = 0; $i < 20; $i++) {
            $sexo = $i % 2 === 0 ? 'F' : 'M';
            $nome = fake()->randomElement($sexo === 'F' ? self::NOMES_F : self::NOMES_M).' '
                .fake()->randomElement(self::APELIDOS).' '.fake()->randomElement(self::APELIDOS);
            $numero = Aluno::gerarNumeroMatricula(2026);

            $user = User::factory()->comPerfil('aluno')->create([
                'name' => $nome,
                'email' => $i === 0 && $emailDemo ? $emailDemo : 'aluno.'.$numero.'@siga.test',
            ]);

            $aluno = $user->aluno()->create([
                'numero_matricula' => $numero,
                'sexo' => $sexo,
                'data_nascimento' => Carbon::create(2026 - $turma->classe - 6, fake()->numberBetween(1, 12), fake()->numberBetween(1, 28)),
                'naturalidade' => fake()->randomElement(['Maputo', 'Matola', 'Namaacha', 'Boane', 'Xai-Xai']),
                'morada' => 'Bairro '.fake()->randomElement(['Central', 'Marracuene', 'Mahlampsene', 'Djuba', 'Mafuiane']),
                'encarregado_nome' => fake()->randomElement(self::NOMES_M).' '.fake()->randomElement(self::APELIDOS),
                'encarregado_contacto' => fake()->numerify('8########'),
            ]);

            Matricula::query()->create([
                'aluno_id' => $aluno->id,
                'turma_id' => $turma->id,
                'ano_lectivo_id' => $turma->ano_lectivo_id,
                'data_matricula' => '2026-01-20',
            ]);

            $alunos[] = $aluno;
        }

        return $alunos;
    }

    /**
     * Aulas com conteúdos, tarefas, presenças e notas do 1.º trimestre para algumas disciplinas.
     *
     * @param  array<string, TurmaDisciplina>  $turmaDisciplinas
     * @param  list<Aluno>  $alunos
     */
    private function criarActividadePedagogica(array $turmaDisciplinas, array $alunos): void
    {
        foreach ($turmaDisciplinas as $nome => $turmaDisciplina) {
            foreach ([-21, -14, -7, 2] as $numero => $dias) {
                $aula = $turmaDisciplina->aulas()->create([
                    'titulo' => "{$nome}: Unidade ".($numero + 1),
                    'descricao' => 'Introdução aos conteúdos da unidade temática '.($numero + 1).' do programa.',
                    'data' => today()->addDays($dias),
                ]);

                $aula->conteudos()->create([
                    'tipo' => TipoConteudo::Texto,
                    'titulo' => 'Resumo da aula',
                    'conteudo' => fake()->paragraphs(3, true),
                ]);
                $aula->conteudos()->create([
                    'tipo' => TipoConteudo::Link,
                    'titulo' => 'Leitura complementar',
                    'conteudo' => 'https://pt.wikipedia.org/wiki/'.rawurlencode($nome),
                ]);

                if ($dias < 0) {
                    foreach ($alunos as $aluno) {
                        Presenca::query()->create([
                            'aluno_id' => $aluno->id,
                            'aula_id' => $aula->id,
                            'status' => fake()->randomElement([
                                EstadoPresenca::Presente, EstadoPresenca::Presente, EstadoPresenca::Presente,
                                EstadoPresenca::Presente, EstadoPresenca::Atraso, EstadoPresenca::Falta,
                            ]),
                        ]);
                    }
                }

                if ($numero % 2 === 1) {
                    $tarefa = $aula->tarefas()->create([
                        'titulo' => "Trabalho para casa — {$nome} ".($numero + 1),
                        'descricao' => 'Resolva os exercícios propostos e submeta a sua resposta.',
                        'data_limite' => today()->addDays($dias + 7)->setTime(23, 59),
                    ]);

                    // Na tarefa ainda aberta, o primeiro aluno (conta de demonstração) fica com ela pendente.
                    foreach (array_slice($alunos, $dias < 0 ? 0 : 1, $dias < 0 ? 12 : 4) as $indice => $aluno) {
                        $avaliada = $dias < 0 && $indice < 8;

                        Submissao::query()->create([
                            'tarefa_id' => $tarefa->id,
                            'aluno_id' => $aluno->id,
                            'resposta' => fake()->paragraph(),
                            'nota' => $avaliada ? fake()->numberBetween(8, 19) : null,
                            'feedback' => $avaliada ? 'Bom trabalho. Reveja os pontos assinalados.' : null,
                            'avaliado_em' => $avaliada ? now() : null,
                        ]);
                    }
                }
            }

            foreach ($alunos as $aluno) {
                $base = fake()->numberBetween(7, 17);

                foreach ([[TipoNota::Acs, 1], [TipoNota::Acs, 2], [TipoNota::At, 1]] as [$tipo, $numero]) {
                    Nota::query()->create([
                        'aluno_id' => $aluno->id,
                        'turma_disciplina_id' => $turmaDisciplina->id,
                        'trimestre' => 1,
                        'tipo' => $tipo,
                        'numero' => $numero,
                        'valor' => max(0, min(20, $base + fake()->numberBetween(-3, 3))),
                    ]);
                }
            }
        }
    }
}
