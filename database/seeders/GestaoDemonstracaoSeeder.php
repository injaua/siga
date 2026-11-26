<?php

namespace Database\Seeders;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Activities\Models\Actividade;
use App\Modules\Admissions\Models\PreInscricao;
use App\Modules\Assessments\Models\Questao;
use App\Modules\Assessments\Models\Questionario;
use App\Modules\Cafeteria\Models\Ementa;
use App\Modules\Calendar\Models\Evento;
use App\Modules\Calendar\Models\PeriodoCalendario;
use App\Modules\Discipline\Models\Ocorrencia;
use App\Modules\Examinations\Services\ExameService;
use App\Modules\Finance\Models\Cobranca;
use App\Modules\Finance\Models\Rubrica;
use App\Modules\Finance\Services\FinancasService;
use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\HumanResources\Models\Vaga;
use App\Modules\Identity\Models\User;
use App\Modules\Integrations\Models\Integracao;
use App\Modules\Inventory\Models\Bem;
use App\Modules\Library\Models\Livro;
use App\Modules\Movements\Cash\Services\TesourariaService;
use App\Modules\Movements\Stock\Models\Artigo;
use App\Modules\Movements\Stock\Services\StockService;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Schools\Models\Configuracao;
use App\Modules\Students\Models\Aluno;
use App\Modules\Teachers\Models\Professor;
use App\Modules\Transport\Models\Rota;
use App\Modules\Transport\Models\Viatura;
use App\Modules\Transport\Services\TransporteService;
use Illuminate\Database\Seeder;

/**
 * Dados de demonstração dos módulos de gestão da escola (com a escola em contexto): contas dos
 * novos perfis, IA e SMS em modo de demonstração, propinas, tesouraria, stock, inventário,
 * funcionários, biblioteca, exames e agenda. Todas as contas usam a palavra-passe "password".
 */
class GestaoDemonstracaoSeeder extends Seeder
{
    public function run(Entidade $escola): void
    {
        foreach ([
            'tesoureiro' => ['Tesoureira da Escola', 'tesoureiro@siga.test'],
            'contabilista' => ['Contabilista', 'contabilista@siga.test'],
            'tecnico_rh' => ['Técnico de Recursos Humanos', 'rh@siga.test'],
            'porteiro' => ['Porteiro', 'porteiro@siga.test'],
            'bibliotecario' => ['Bibliotecária', 'biblioteca@siga.test'],
            'recepcionista' => ['Recepcionista', 'recepcao@siga.test'],
            'responsavel_transporte' => ['Gestor de Transportes', 'transporte@siga.test'],
            'motorista' => ['Motorista', 'motorista@siga.test'],
            'coordenador_actividades' => ['Coordenadora de Actividades', 'actividades@siga.test'],
            'responsavel_cantina' => ['Responsável pelo Refeitório', 'refeitorio@siga.test'],
            'responsavel_saude' => ['Enfermeira Escolar', 'saude@siga.test'],
            'responsavel_disciplinar' => ['Responsável Disciplinar', 'disciplina@siga.test'],
        ] as $perfil => [$nome, $email]) {
            User::factory()->comPerfil($perfil)->create(['name' => $nome, 'email' => $email, 'entidade_id' => $escola->id]);
        }

        // Integrações sem custos nem chamadas externas (podem ser trocadas pelo admin da escola).
        Integracao::query()->create(['entidade_id' => $escola->id, 'tipo' => Integracao::IA, 'activo' => true, 'driver' => 'simulado', 'credenciais' => [], 'opcoes' => []]);
        Integracao::query()->create(['entidade_id' => $escola->id, 'tipo' => Integracao::SMS, 'activo' => true, 'driver' => 'registo', 'credenciais' => [], 'opcoes' => []]);
        Integracao::query()->create(['entidade_id' => $escola->id, 'tipo' => Integracao::MPESA, 'activo' => true, 'driver' => 'simulado', 'credenciais' => [], 'opcoes' => []]);

        $this->financas();
        $this->armazemEInventario();
        $this->recursosHumanos($escola);
        $this->biblioteca();
        $this->exames();
        $this->agenda();
        $this->servicos();
        $this->digitalizacao($escola);
    }

    /**
     * Pré-inscrições abertas, uma candidatura, uma ocorrência e um teste online com questões.
     */
    private function digitalizacao(Entidade $escola): void
    {
        $escola->update(['codigo' => $escola->codigo ?? 'ESG-DEMO']);
        foreach (['inscricoes_abertas' => '1', 'inscricoes_classes' => '8,9,10,11,12', 'inscricoes_vagas' => '8:40', 'financas_lembretes' => '1', 'financas_lembretes_canal' => 'plataforma'] as $chave => $valor) {
            Configuracao::query()->updateOrCreate(['chave' => $chave], ['valor' => $valor]);
        }

        PreInscricao::factory()->create(['nome' => 'Joana Mucavele', 'classe' => 8, 'encarregado_nome' => 'Luísa Mucavele']);

        $aluno = Aluno::query()->first();
        $professor = Professor::query()->with('user')->first();
        if ($aluno && $professor) {
            Ocorrencia::factory()->create(['aluno_id' => $aluno->id, 'user_id' => $professor->user_id, 'descricao' => 'Chegou atrasado e sem o material.']);
        }

        $turmaDisciplina = TurmaDisciplina::query()->where('professor_id', $professor?->id)->first();
        if ($turmaDisciplina === null) {
            return;
        }

        $questoes = collect([
            ['tipo' => 'escolha_unica', 'enunciado' => 'Qual é a capital de Moçambique?', 'opcoes' => [['texto' => 'Beira', 'correcta' => false], ['texto' => 'Maputo', 'correcta' => true], ['texto' => 'Nampula', 'correcta' => false]]],
            ['tipo' => 'verdadeiro_falso', 'enunciado' => 'O rio Zambeze atravessa Moçambique.', 'resposta' => 'true'],
            ['tipo' => 'resposta_curta', 'enunciado' => 'Quanto é 7 × 8?', 'resposta' => '56|cinquenta e seis'],
            ['tipo' => 'resposta_aberta', 'enunciado' => 'Explique por palavras suas o ciclo da água.', 'cotacao' => 4],
        ])->map(fn (array $q) => Questao::query()->create([...$q, 'disciplina_id' => $turmaDisciplina->disciplina_id, 'cotacao' => $q['cotacao'] ?? 2, 'user_id' => $professor->user_id, 'partilhada' => true]));

        $teste = Questionario::query()->create([
            'turma_disciplina_id' => $turmaDisciplina->id, 'titulo' => 'Teste de diagnóstico', 'inicio' => now()->subDay(), 'fim' => now()->addWeeks(2),
            'duracao_minutos' => 30, 'baralhar' => true, 'mostrar_resultado' => true, 'publicado' => true, 'user_id' => $professor->user_id,
        ]);
        $teste->questoes()->sync($questoes->values()->mapWithKeys(fn (Questao $q, int $i) => [$q->id => ['ordem' => $i + 1]])->all());
    }

    /**
     * Calendário escolar, transporte, refeitório e uma actividade.
     */
    private function servicos(): void
    {
        $ano = AnoLectivo::corrente();

        if ($ano !== null) {
            foreach ([['trimestre', '1.º trimestre', '02-02', '05-08'], ['interrupcao', 'Férias do 1.º trimestre', '05-11', '05-22'], ['trimestre', '2.º trimestre', '05-25', '08-07'],
                ['interrupcao', 'Férias do 2.º trimestre', '08-10', '08-21'], ['trimestre', '3.º trimestre', '08-24', '11-06'], ['exames', 'Exames finais', '11-09', '11-27'],
                ['feriado', 'Dia dos Heróis Moçambicanos', '02-03', '02-03'], ['feriado', 'Dia da Independência', '06-25', '06-25']] as [$tipo, $nome, $inicio, $fim]) {
                PeriodoCalendario::query()->create(['ano_lectivo_id' => $ano->id, 'tipo' => $tipo, 'nome' => $nome, 'inicio' => "{$ano->ano}-{$inicio}", 'fim' => "{$ano->ano}-{$fim}"]);
            }
        }

        $viatura = Viatura::query()->create(['matricula' => 'AAB-123-MP', 'marca' => 'Toyota', 'modelo' => 'Coaster', 'lotacao' => 28,
            'seguro_valido_ate' => now()->addDays(20)->toDateString(), 'inspeccao_valida_ate' => now()->addMonths(5)->toDateString()]);
        $motorista = Funcionario::query()->create(['nome' => 'Motorista', 'cargo' => 'Motorista', 'tipo_vinculo' => 'contratado', 'data_admissao' => '2023-01-09', 'salario_base' => 12000,
            'user_id' => User::query()->where('email', 'motorista@siga.test')->value('id')]);
        $rota = Rota::query()->create(['nome' => 'Rota Mafuiane – Escola', 'viatura_id' => $viatura->id, 'motorista_id' => $motorista->id,
            'turno' => 'Manhã', 'hora_partida' => '06:15', 'hora_regresso' => '12:45', 'paragens' => "Mafuiane\nMercado da Vila\nHospital", 'valor_mensal' => 900]);
        $servico = app(TransporteService::class);
        foreach (Aluno::query()->limit(8)->get() as $aluno) {
            $servico->inscrever($rota, $aluno, 'Mercado da Vila');
        }

        foreach (range(0, 4) as $dia) {
            Ementa::query()->create(['data' => now()->startOfWeek()->addDays($dia)->toDateString(), 'refeicao' => 'almoco',
                'prato' => ['Xima com caril de amendoim', 'Arroz com feijão', 'Massa com frango', 'Matapa com arroz', 'Peixe grelhado com batata'][$dia], 'preco' => 60]);
        }

        Actividade::query()->create(['titulo' => 'Torneio inter-turmas de futebol', 'tipo' => 'desportiva', 'inicio' => now()->addDays(12)->setTime(14, 0),
            'local' => 'Campo da escola', 'estado' => 'aprovada', 'orcamento' => 5000, 'responsavel_id' => User::query()->where('email', 'actividades@siga.test')->value('id')]);
    }

    private function financas(): void
    {
        $financas = app(FinancasService::class);
        $propina = Rubrica::query()->create(['nome' => 'Propina mensal', 'tipo' => 'propina', 'valor' => 1500, 'periodicidade' => 'mensal']);
        Rubrica::query()->create(['nome' => 'Taxa de exame', 'tipo' => 'exame', 'valor' => 500, 'periodicidade' => 'unica', 'classe' => 12]);

        app(TesourariaService::class)->registar([
            'tipo' => 'entrada', 'categoria' => 'subsidios', 'descricao' => 'Apoio directo às escolas (ADE)', 'valor' => 250000,
            'data' => now()->startOfMonth()->toDateString(), 'metodo' => 'transferencia', 'conta' => 'banco',
        ]);

        foreach ([now()->subMonth(), now()] as $mes) {
            $financas->gerarCobrancas($propina, $mes->format('Y-m'), $mes->copy()->day(10)->toDateString());
        }

        // Cerca de dois terços das propinas do mês anterior estão pagas.
        Cobranca::query()->where('referencia', now()->subMonth()->format('Y-m'))->orderBy('id')->get()
            ->each(function (Cobranca $cobranca, int $indice) use ($financas) {
                if ($indice % 3 !== 2) {
                    $financas->registarPagamento($cobranca, [
                        'valor' => $indice % 5 === 0 ? 1000 : 1500,
                        'data' => now()->subDays(20)->toDateString(),
                        'metodo' => $indice % 2 ? 'mpesa' : 'numerario',
                    ]);
                }
            });
    }

    private function armazemEInventario(): void
    {
        $stock = app(StockService::class);

        foreach ([['Resma de papel A4', 'resma', 10, 40, 12], ['Giz branco (caixa)', 'caixa', 20, 30, 26], ['Detergente', 'litro', 5, 12, 9], ['Marcador para quadro', 'un', 15, 24, 12]] as [$nome, $unidade, $minimo, $entrada, $saida]) {
            $artigo = Artigo::query()->create(['nome' => $nome, 'unidade' => $unidade, 'stock_minimo' => $minimo, 'categoria' => 'Material de consumo']);
            $stock->registar(['artigo_id' => $artigo->id, 'tipo' => 'entrada', 'motivo' => 'compra', 'quantidade' => $entrada, 'data' => now()->subDays(30)->toDateString(), 'terceiro' => 'Papelaria Central']);
            $stock->registar(['artigo_id' => $artigo->id, 'tipo' => 'saida', 'motivo' => 'requisicao', 'quantidade' => $saida, 'data' => now()->subDays(5)->toDateString(), 'terceiro' => 'Secretaria']);
        }

        foreach ([['Carteira dupla', 'Mobiliário', 'Sala 1', 'bom', 2500], ['Computador portátil', 'Equipamento informático', 'Secretaria', 'bom', 35000],
            ['Projector multimédia', 'Equipamento informático', 'Sala de reuniões', 'avariado', 28000], ['Microscópio', 'Equipamento de laboratório', 'Laboratório', 'bom', 15000]] as $indice => [$nome, $categoria, $local, $estado, $valor]) {
            Bem::query()->create(['codigo' => sprintf('INV-%04d', $indice + 1), 'nome' => $nome, 'categoria' => $categoria, 'localizacao' => $local, 'estado' => $estado,
                'valor_aquisicao' => $valor, 'data_aquisicao' => now()->subYears(2)->toDateString()]);
        }
    }

    private function recursosHumanos(Entidade $escola): void
    {
        foreach (Professor::query()->with('user')->get() as $professor) {
            Funcionario::query()->create([
                'user_id' => $professor->user_id, 'professor_id' => $professor->id, 'nome' => $professor->user->name, 'email' => $professor->user->email,
                'cargo' => 'Professor', 'departamento' => 'Pedagógico', 'tipo_vinculo' => 'efectivo', 'data_admissao' => '2020-02-03', 'salario_base' => 22000, 'subsidios' => 1500,
            ]);
        }

        foreach (User::query()->where('entidade_id', $escola->id)->whereIn('email', ['secretaria@siga.test', 'tesoureiro@siga.test', 'porteiro@siga.test', 'biblioteca@siga.test', 'rh@siga.test'])->get() as $user) {
            Funcionario::query()->create(['user_id' => $user->id, 'nome' => $user->name, 'email' => $user->email, 'cargo' => $user->name, 'departamento' => 'Administrativo',
                'tipo_vinculo' => 'contratado', 'data_admissao' => '2022-01-10', 'salario_base' => 14000]);
        }

        Vaga::query()->create(['titulo' => 'Professor de Física (contratado)', 'cargo' => 'Professor', 'quantidade' => 1, 'estado' => 'aberta', 'data_limite' => now()->addDays(20)->toDateString()]);
    }

    private function biblioteca(): void
    {
        foreach ([['Os Lusíadas', 'Luís de Camões', 'Literatura', 3], ['Terra Sonâmbula', 'Mia Couto', 'Literatura', 2], ['Biologia 11.ª Classe', 'Plural Editores', 'Manuais', 5],
            ['Matemática 12.ª Classe', 'Texto Editores', 'Manuais', 4], ['Ualalapi', 'Ungulani Ba Ka Khosa', 'Literatura', 2]] as [$titulo, $autor, $categoria, $exemplares]) {
            Livro::query()->create(['titulo' => $titulo, 'autor' => $autor, 'categoria' => $categoria, 'exemplares' => $exemplares, 'localizacao' => 'Estante '.$categoria[0]]);
        }
    }

    private function exames(): void
    {
        $ano = AnoLectivo::corrente();
        $disciplina = Disciplina::query()->where('nome', 'Matemática')->first();

        if ($ano === null || $disciplina === null) {
            return;
        }

        $servico = app(ExameService::class);
        $exame = $servico->guardar([
            'ano_lectivo_id' => $ano->id, 'disciplina_id' => $disciplina->id, 'classe' => 12, 'epoca' => 'normal',
            'data' => now()->addDays(15)->toDateString(), 'hora_inicio' => '08:00', 'duracao' => 120, 'sala' => 'Sala 4',
        ], Professor::query()->limit(2)->pluck('id')->all());
        $servico->inscreverAlunos($exame);
    }

    private function agenda(): void
    {
        foreach ([['Reunião de pais e encarregados', 'reuniao', 7, 'encarregados'], ['Conselho de notas do trimestre', 'reuniao', 10, 'professores'],
            ['Feira de Ciências', 'actividade', 14, 'todos'], ['Dia da Família', 'feriado', 25, 'todos']] as [$titulo, $tipo, $dias, $publico]) {
            Evento::query()->create(['titulo' => $titulo, 'tipo' => $tipo, 'inicio' => now()->addDays($dias)->setTime(9, 0), 'publico' => $publico, 'local' => 'Escola']);
        }
    }
}
