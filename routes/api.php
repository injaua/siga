<?php

use App\Modules\Academic\Controllers\AnoLectivoController;
use App\Modules\Academic\Controllers\AulaController;
use App\Modules\Academic\Controllers\ConteudoAulaController;
use App\Modules\Academic\Controllers\DisciplinaController;
use App\Modules\Academic\Controllers\EstruturaEnsinoController;
use App\Modules\Academic\Controllers\MaterialController;
use App\Modules\Academic\Controllers\TransicaoAnoController;
use App\Modules\Academic\Controllers\TurmaController;
use App\Modules\Academic\Controllers\TurmaDisciplinaController;
use App\Modules\Accounting\Controllers\ContabilidadeController;
use App\Modules\Activities\Controllers\ActividadeController;
use App\Modules\Admissions\Controllers\MatriculaController;
use App\Modules\Admissions\Controllers\PreInscricaoController;
use App\Modules\Admissions\Controllers\TransferenciaController;
use App\Modules\AI\Controllers\IaController;
use App\Modules\Assessments\Controllers\QuestaoController;
use App\Modules\Assessments\Controllers\QuestionarioController;
use App\Modules\Assessments\Controllers\SubmissaoController;
use App\Modules\Assessments\Controllers\TarefaController;
use App\Modules\Assessments\Controllers\TesteAlunoController;
use App\Modules\Attendance\Controllers\FrequenciaController;
use App\Modules\Attendance\Controllers\PresencaController;
use App\Modules\Audit\Controllers\AuditoriaController;
use App\Modules\Boarding\Controllers\InternatoController;
use App\Modules\Boarding\Controllers\QuartoController;
use App\Modules\Boarding\Controllers\SupervisaoInternatoController;
use App\Modules\Branding\Controllers\IdentidadeVisualController;
use App\Modules\Cafeteria\Controllers\EmentaController;
use App\Modules\Cafeteria\Controllers\RefeitorioController;
use App\Modules\Calendar\Controllers\EventoController;
use App\Modules\Calendar\Controllers\PeriodoCalendarioController;
use App\Modules\Communication\Controllers\ComunicacaoController;
use App\Modules\Discipline\Controllers\OcorrenciaController;
use App\Modules\DistanceLearning\Controllers\CaaController;
use App\Modules\DistanceLearning\Controllers\ModuloCaaController;
use App\Modules\DistanceLearning\Controllers\TutoriaCaaController;
use App\Modules\Documents\Controllers\DocumentoController;
use App\Modules\Examinations\Controllers\ExameController;
use App\Modules\Finance\Controllers\FinancasController;
use App\Modules\Finance\Controllers\PagamentoOnlineController;
use App\Modules\Finance\Controllers\RubricaController;
use App\Modules\Gallery\Controllers\GaleriaController;
use App\Modules\Grades\Controllers\BoletimController;
use App\Modules\Grades\Controllers\PautaController;
use App\Modules\Health\Controllers\AtendimentoSaudeController;
use App\Modules\Health\Controllers\FichaSaudeController;
use App\Modules\Health\Controllers\VacinaAlunoController;
use App\Modules\HumanResources\Controllers\AvaliacaoDesempenhoController;
use App\Modules\HumanResources\Controllers\FaltaFuncionarioController;
use App\Modules\HumanResources\Controllers\FuncionarioController;
use App\Modules\HumanResources\Controllers\RecursosHumanosController;
use App\Modules\HumanResources\Controllers\VagaController;
use App\Modules\Identity\Controllers\AuthController;
use App\Modules\Identity\Controllers\MinhaContaController;
use App\Modules\Identity\Controllers\PerfilController;
use App\Modules\Identity\Controllers\PermissaoController;
use App\Modules\Identity\Controllers\UserController;
use App\Modules\IndividualRecords\Controllers\ProcessoIndividualController;
use App\Modules\Integrations\Controllers\IntegracaoController;
use App\Modules\Inventory\Controllers\BemController;
use App\Modules\Library\Controllers\BibliotecaController;
use App\Modules\Movements\Cash\Controllers\CaixaController;
use App\Modules\Movements\Correspondence\Controllers\CorrespondenciaController;
use App\Modules\Movements\Gatehouse\Controllers\PortariaController;
use App\Modules\Movements\Stock\Controllers\ArtigoController;
use App\Modules\Movements\Stock\Controllers\MovimentoStockController;
use App\Modules\OfficialDocuments\Controllers\DocumentoOficialController;
use App\Modules\OfficialDocuments\Controllers\PedidoDocumentoController;
use App\Modules\Organizations\Controllers\EntidadeController;
use App\Modules\Planning\Controllers\ArquivoPlanificacaoController;
use App\Modules\Planning\Controllers\FuncaoPedagogicaController;
use App\Modules\Planning\Controllers\PlanificacaoController;
use App\Modules\Reporting\Controllers\DashboardController;
use App\Modules\Reporting\Controllers\EstatisticaController;
use App\Modules\Reporting\Controllers\RelatorioController;
use App\Modules\Schools\Controllers\ConfiguracaoController;
use App\Modules\Schools\Controllers\PublicoController;
use App\Modules\Students\Controllers\AlunoController;
use App\Modules\Students\Controllers\EncarregadoController;
use App\Modules\Tasks\Controllers\TarefaInternaController;
use App\Modules\Teachers\Controllers\ProfessorController;
use App\Modules\Timetables\Controllers\CargaHorariaController;
use App\Modules\Timetables\Controllers\HorarioController;
use App\Modules\Timetables\Controllers\TempoLectivoController;
use App\Modules\Transport\Controllers\InscricaoTransporteController;
use App\Modules\Transport\Controllers\RotaController;
use App\Modules\Transport\Controllers\ViaturaController;
use App\Shared\Controllers\CarregamentoController;
use App\Shared\Controllers\ImportacaoController;
use App\Shared\Controllers\OpcoesController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/publico', PublicoController::class)->name('publico');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login');

    /*
    | Páginas públicas: verificação de documentos, pré-inscrição online e notificações dos
    | provedores de pagamento (sem sessão, com limite de pedidos).
    */
    Route::prefix('publico')->middleware('throttle:publico')->group(function () {
        Route::get('/verificar/{codigo}', [DocumentoOficialController::class, 'verificar'])->name('publico.verificar');
        Route::get('/inscricoes/{escola}', [PreInscricaoController::class, 'escola'])->name('publico.inscricoes.escola');
        Route::post('/inscricoes/{escola}', [PreInscricaoController::class, 'submeter'])->name('publico.inscricoes.submeter');
        Route::get('/pre-inscricoes/{codigo}', [PreInscricaoController::class, 'acompanhar'])->name('publico.inscricoes.acompanhar');
        Route::post('/pagamentos/{metodo}/{escola}', [PagamentoOnlineController::class, 'notificacao'])->name('publico.pagamentos.notificacao');
    });

    Route::middleware(['auth:sanctum', 'activo', 'contexto'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('/exportar', [EstatisticaController::class, 'exportar'])->middleware('throttle:30,1')->name('exportar');
        Route::get('/rede/comparativo', [EstatisticaController::class, 'comparativo'])->middleware('permissao:estatisticas.ver')->name('rede.comparativo');
        Route::get('/me', [AuthController::class, 'me'])->name('me');

        /*
        | Minha conta: dados, imagem de perfil e senha do próprio utilizador.
        */
        Route::put('/conta', [MinhaContaController::class, 'update'])->name('conta.update');
        Route::put('/conta/senha', [MinhaContaController::class, 'senha'])->name('conta.senha');
        Route::post('/conta/foto', [MinhaContaController::class, 'foto'])->name('conta.foto');
        Route::delete('/conta/foto', [MinhaContaController::class, 'removerFoto'])->name('conta.foto.destroy');
        Route::get('/opcoes', OpcoesController::class)->name('opcoes');
        // Ficheiros grandes enviados em partes de 1 MB (abaixo do limite de upload do PHP).
        Route::post('/carregamentos', [CarregamentoController::class, 'iniciar'])->middleware('throttle:60,1')->name('carregamentos.iniciar');
        Route::post('/carregamentos/{carregamento}', [CarregamentoController::class, 'parte'])->whereUuid('carregamento')->middleware('throttle:600,1')->name('carregamentos.parte');
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        /*
        | Administração de cada nível (não exige escola em contexto): escolas e redes,
        | utilizadores, tipos de utilizador (perfis) e permissões, e auditoria. O âmbito é o do
        | utilizador: a plataforma (todas), uma rede (as suas escolas) ou uma escola.
        */
        Route::get('/permissoes', [PermissaoController::class, 'index'])->middleware('permissao:perfis.gerir,perfis.atribuir,permissoes.gerir')->name('permissoes.index');
        Route::apiResource('permissoes', PermissaoController::class)
            ->only(['store', 'update', 'destroy'])
            ->parameters(['permissoes' => 'permissao'])
            ->middleware('permissao:permissoes.gerir');
        Route::get('/perfis', [PerfilController::class, 'index'])->middleware('permissao:perfis.gerir,perfis.atribuir')->name('perfis.index');
        Route::apiResource('perfis', PerfilController::class)
            ->only(['store', 'update', 'destroy'])
            ->parameters(['perfis' => 'perfil'])
            ->middleware('permissao:perfis.gerir');
        Route::post('/perfis/{perfil}/repor', [PerfilController::class, 'repor'])->middleware('permissao:perfis.sistema')->name('perfis.repor');

        Route::get('/users', [UserController::class, 'index'])->middleware('permissao:utilizadores.ver,utilizadores.gerir')->name('users.index');
        Route::apiResource('users', UserController::class)->only(['store', 'update', 'destroy'])->middleware('permissao:utilizadores.gerir');

        Route::get('/identidade-visual', [IdentidadeVisualController::class, 'show'])->middleware('permissao:plataforma.configurar,identidade.configurar')->name('identidade-visual.show');
        Route::post('/identidade-visual', [IdentidadeVisualController::class, 'update'])->middleware('permissao:plataforma.configurar,identidade.configurar')->name('identidade-visual.update');

        Route::get('/integracoes', [IntegracaoController::class, 'index'])->middleware('permissao:ia.configurar,comunicacao.configurar,financas.configurar')->name('integracoes.index');
        Route::put('/integracoes/{tipo}', [IntegracaoController::class, 'update'])->middleware('permissao:ia.configurar,comunicacao.configurar,financas.configurar')->name('integracoes.update');
        Route::post('/integracoes/{tipo}/testar', [IntegracaoController::class, 'testar'])->middleware('permissao:ia.configurar')->name('integracoes.testar');

        Route::get('/auditoria', AuditoriaController::class)->middleware('permissao:auditoria.ver')->name('auditoria.index');

        Route::get('/entidades', [EntidadeController::class, 'index'])
            ->middleware('permissao:estrutura.ver,estrutura.gerir,utilizadores.gerir')
            ->name('entidades.index');
        Route::get('/entidades/{entidade}', [EntidadeController::class, 'show'])->middleware('permissao:estrutura.ver,estrutura.gerir')->name('entidades.show');
        Route::apiResource('entidades', EntidadeController::class)->only(['store', 'update'])->middleware('permissao:estrutura.gerir');
        Route::post('/entidades/{entidade}/estado', [EntidadeController::class, 'alternarEstado'])->middleware('permissao:estrutura.suspender')->name('entidades.estado');
        Route::delete('/entidades/{entidade}', [EntidadeController::class, 'destroy'])->middleware('permissao:estrutura.suspender')->name('entidades.destroy');

        /*
        | Dados operacionais e configurações: pertencem sempre a uma escola (a do utilizador,
        | ou a escola seleccionada pela plataforma ou por uma rede).
        */
        Route::middleware('escola')->group(function () {
            /*
            | Horários: cada um consulta o seu; o da turma é verificado pela TurmaPolicy.
            */
            Route::get('/horario', [HorarioController::class, 'meu'])->middleware('permissao:aulas.leccionar,portal.aluno,portal.encarregado')->name('horario');
            Route::get('/educandos', [EncarregadoController::class, 'educandos'])->middleware('permissao:portal.encarregado')->name('educandos');
            Route::get('/turmas/{turma}/horario', [HorarioController::class, 'turma'])->name('turmas.horario');
            Route::get('/tempos-lectivos', [TempoLectivoController::class, 'index'])->name('tempos-lectivos.index');

            /*
            | Configurações próprias da escola em contexto.
            */
            Route::get('/configuracoes', [ConfiguracaoController::class, 'show'])->middleware('permissao:escola.configurar,relatorios.pedagogicos,alunos.ver')->name('configuracoes.show');
            Route::put('/configuracoes', [ConfiguracaoController::class, 'update'])->middleware('permissao:escola.configurar')->name('configuracoes.update');
            /*
            | Planificação pedagógica: programas de ensino, planos analíticos, quinzenais e de aula.
            | O âmbito de cada utilizador (o que vê e elabora) é aplicado pelo AmbitoPlanificacao.
            */
            Route::middleware('permissao:planificacoes.ver,planificacoes.supervisionar,aulas.leccionar')->group(function () {
                Route::get('/planificacao/ambito', [PlanificacaoController::class, 'ambito'])->name('planificacao.ambito');
                // Arquivo: programas de ensino e planos analíticos e quinzenais (ficheiros em pastas).
                Route::prefix('planificacao/arquivo')->name('planificacao.arquivo.')->group(function () {
                    Route::get('/documentos/{documento}/ficheiro', [ArquivoPlanificacaoController::class, 'download'])->name('ficheiro');
                    Route::get('/documentos/{documento}/pre-visualizacao', [ArquivoPlanificacaoController::class, 'preVisualizacao'])->middleware('throttle:60,1')->name('pre-visualizacao');
                    Route::post('/documentos/{documento}/enviar', [ArquivoPlanificacaoController::class, 'enviar'])->name('enviar');
                    Route::put('/documentos/{documento}', [ArquivoPlanificacaoController::class, 'update'])->name('update');
                    Route::delete('/documentos/{documento}', [ArquivoPlanificacaoController::class, 'destroy'])->name('destroy');
                    Route::get('/{tipo}', [ArquivoPlanificacaoController::class, 'index'])->name('index');
                    Route::post('/{tipo}', [ArquivoPlanificacaoController::class, 'store'])->name('store');
                    Route::get('/{tipo}/pastas', [ArquivoPlanificacaoController::class, 'pastas'])->name('pastas.index');
                    Route::get('/{tipo}/documentos', [ArquivoPlanificacaoController::class, 'lista'])->name('lista');
                    Route::post('/{tipo}/pastas', [ArquivoPlanificacaoController::class, 'guardarPasta'])->name('pastas.store');
                    Route::put('/{tipo}/pastas/{pasta}', [ArquivoPlanificacaoController::class, 'guardarPasta'])->whereNumber('pasta')->name('pastas.update');
                    Route::delete('/{tipo}/pastas/{pasta}', [ArquivoPlanificacaoController::class, 'eliminarPasta'])->whereNumber('pasta')->name('pastas.destroy');
                    Route::post('/{tipo}/recebidos/{envio}', [ArquivoPlanificacaoController::class, 'guardarRecebido'])->name('recebidos.store');
                });
                Route::post('/planificacoes/extrair', [PlanificacaoController::class, 'extrair'])->middleware('throttle:30,1')->name('planificacoes.extrair');
                Route::get('/planificacoes/{planificacao}/ficheiro', [PlanificacaoController::class, 'ficheiro'])->name('planificacoes.ficheiro');
                Route::post('/planificacoes/{planificacao}', [PlanificacaoController::class, 'update'])->name('planificacoes.update');
                Route::apiResource('planificacoes', PlanificacaoController::class)->except('update')->parameters(['planificacoes' => 'planificacao']);
            });

            // Níveis de ensino, ciclos e classes: todos os perfis da escola os consultam; a administração regista-os.
            Route::get('/ensino', [EstruturaEnsinoController::class, 'show'])->name('ensino.show');
            Route::put('/ensino', [EstruturaEnsinoController::class, 'update'])->middleware('permissao:escola.configurar')->name('ensino.update');
            Route::apiResource('anos-lectivos', AnoLectivoController::class)
                ->except(['index', 'show'])
                ->parameters(['anos-lectivos' => 'ano_lectivo'])
                ->middleware('permissao:anos_lectivos.gerir');
            Route::get('/anos-lectivos', [AnoLectivoController::class, 'index'])->middleware('permissao:anos_lectivos.gerir,turmas.ver')->name('anos-lectivos.index');
            Route::apiResource('tempos-lectivos', TempoLectivoController::class)
                ->only(['store', 'update', 'destroy'])
                ->parameters(['tempos-lectivos' => 'tempo_lectivo'])
                ->middleware('permissao:tempos_lectivos.gerir');

            /*
            | Secretaria: alunos, encarregados e matrículas.
            */
            Route::apiResource('alunos', AlunoController::class)->only(['index', 'show'])->middleware('permissao:alunos.ver');
            Route::apiResource('alunos', AlunoController::class)->only(['store', 'update', 'destroy'])->middleware('permissao:alunos.gerir');
            Route::get('/alunos/{aluno}/encarregados', [EncarregadoController::class, 'index'])->middleware('permissao:alunos.ver')->name('alunos.encarregados.index');
            Route::apiResource('alunos.encarregados', EncarregadoController::class)->only(['store', 'update', 'destroy'])->middleware('permissao:encarregados.gerir');
            Route::get('/alunos/{aluno}/boletim', [BoletimController::class, 'show'])->middleware('permissao:pautas.ver,alunos.ver')->name('alunos.boletim');
            Route::apiResource('matriculas', MatriculaController::class)->only(['store', 'update', 'destroy'])->middleware('permissao:matriculas.gerir');

            /*
            | Professores, turmas, disciplinas e atribuições.
            */
            Route::get('/professores/opcoes-funcoes', [ProfessorController::class, 'opcoesFuncoes'])->middleware('permissao:professores.gerir,atribuicoes.gerir')->name('professores.opcoes-funcoes');
            // Menu Funções (coordenadores, delegados e directores de turma do ciclo).
            Route::get('/funcoes-pedagogicas', [FuncaoPedagogicaController::class, 'index'])->middleware('permissao:atribuicoes.gerir')->name('funcoes-pedagogicas.index');
            Route::post('/funcoes-pedagogicas', [FuncaoPedagogicaController::class, 'store'])->middleware('permissao:atribuicoes.gerir')->name('funcoes-pedagogicas.store');
            Route::delete('/funcoes-pedagogicas/{funcao}', [FuncaoPedagogicaController::class, 'destroy'])->middleware('permissao:atribuicoes.gerir')->name('funcoes-pedagogicas.destroy');
            Route::apiResource('professores', ProfessorController::class)->only(['index', 'show'])->parameters(['professores' => 'professor'])->middleware('permissao:professores.ver');
            Route::apiResource('professores', ProfessorController::class)->only(['store', 'update', 'destroy'])->parameters(['professores' => 'professor'])->middleware('permissao:professores.gerir');
            Route::apiResource('turmas', TurmaController::class)->only(['index', 'show'])->middleware('permissao:turmas.ver');
            Route::apiResource('turmas', TurmaController::class)->only(['store', 'update', 'destroy'])->middleware('permissao:turmas.gerir');
            Route::get('/disciplinas', [DisciplinaController::class, 'index'])->middleware('permissao:turmas.ver,disciplinas.gerir')->name('disciplinas.index');
            Route::apiResource('disciplinas', DisciplinaController::class)->only(['store', 'update', 'destroy'])->middleware('permissao:disciplinas.gerir');
            Route::apiResource('turma-disciplinas', TurmaDisciplinaController::class)
                ->only(['store', 'update', 'destroy'])
                ->parameters(['turma-disciplinas' => 'turma_disciplina'])
                ->middleware('permissao:atribuicoes.gerir');

            /*
            | Horários e relatórios.
            */
            Route::apiResource('horarios', HorarioController::class)->only(['store', 'update', 'destroy'])->middleware('permissao:horarios.gerir');
            Route::get('/professores/{professor}/horario', [HorarioController::class, 'professor'])->middleware('permissao:horarios.ver')->name('professores.horario');
            Route::get('/relatorios/carga-horaria', CargaHorariaController::class)->middleware('permissao:horarios.ver')->name('relatorios.carga-horaria');

            Route::prefix('relatorios/turmas/{turma}')->name('relatorios.')->middleware('permissao:relatorios.pedagogicos')->group(function () {
                Route::get('/lista-nominal', [RelatorioController::class, 'listaNominal'])->name('lista-nominal');
                Route::get('/desempenho', [RelatorioController::class, 'desempenho'])->name('desempenho');
                Route::get('/frequencia', [RelatorioController::class, 'frequencia'])->name('frequencia');
            });

            /*
            | Área pedagógica: o acesso a cada recurso é verificado pela TurmaDisciplinaPolicy.
            */
            Route::get('/turma-disciplinas', [TurmaDisciplinaController::class, 'index'])->name('turma-disciplinas.index');
            Route::get('/turma-disciplinas/{turma_disciplina}', [TurmaDisciplinaController::class, 'show'])->name('turma-disciplinas.show');

            Route::get('/turma-disciplinas/{turma_disciplina}/aulas', [AulaController::class, 'index'])->name('aulas.index');
            Route::post('/turma-disciplinas/{turma_disciplina}/aulas', [AulaController::class, 'store'])->name('aulas.store');
            Route::get('/turma-disciplinas/{turma_disciplina}/pauta', [PautaController::class, 'show'])->name('pauta.show');
            Route::put('/turma-disciplinas/{turma_disciplina}/pauta', [PautaController::class, 'update'])->name('pauta.update');
            Route::get('/turma-disciplinas/{turma_disciplina}/dec', [PautaController::class, 'dec'])->name('dec.show');
            Route::put('/turma-disciplinas/{turma_disciplina}/dec', [PautaController::class, 'guardarDec'])->name('dec.update');
            Route::post('/turma-disciplinas/{turma_disciplina}/dec/importar', [PautaController::class, 'importarDec'])->middleware('throttle:30,1')->name('dec.importar');
            Route::get('/turma-disciplinas/{turma_disciplina}/frequencia', [FrequenciaController::class, 'show'])->name('frequencia.show');

            Route::apiResource('aulas', AulaController::class)->only(['show', 'update', 'destroy']);
            Route::post('/aulas/{aula}/conteudos', [ConteudoAulaController::class, 'store'])->name('conteudos.store');
            Route::apiResource('conteudos', ConteudoAulaController::class)->only(['update', 'destroy']);
            Route::post('/aulas/{aula}/materiais', [MaterialController::class, 'store'])->name('materiais.store');
            Route::delete('/materiais/{material}', [MaterialController::class, 'destroy'])->name('materiais.destroy');
            Route::get('/materiais/{material}/download', [MaterialController::class, 'download'])->name('materiais.download');
            Route::get('/aulas/{aula}/presencas', [PresencaController::class, 'show'])->name('presencas.show');
            Route::put('/aulas/{aula}/presencas', [PresencaController::class, 'update'])->name('presencas.update');

            Route::get('/tarefas', [TarefaController::class, 'index'])->name('tarefas.index');
            Route::post('/aulas/{aula}/tarefas', [TarefaController::class, 'store'])->name('tarefas.store');
            Route::apiResource('tarefas', TarefaController::class)->only(['show', 'update', 'destroy']);

            Route::get('/tarefas/{tarefa}/submissoes', [SubmissaoController::class, 'index'])->name('submissoes.index');
            Route::post('/tarefas/{tarefa}/submissoes', [SubmissaoController::class, 'store'])->name('submissoes.store');
            Route::put('/submissoes/{submissao}', [SubmissaoController::class, 'update'])->name('submissoes.update');
            Route::get('/submissoes/{submissao}/download', [SubmissaoController::class, 'download'])->name('submissoes.download');

            /*
            | Gestão escolar: inventário, entradas e saídas, finanças, contabilidade, recursos
            | humanos, biblioteca, exames, documentos, comunicação e agenda.
            */
            Route::get('/inventario/bens', [BemController::class, 'index'])->middleware('permissao:inventario.gerir')->name('bens.index');
            Route::apiResource('inventario/bens', BemController::class)->only(['store', 'update', 'destroy'])->parameters(['bens' => 'bem'])->middleware('permissao:inventario.gerir');
            Route::get('/stock/artigos', [ArtigoController::class, 'index'])->middleware('permissao:stock.gerir')->name('artigos.index');
            Route::apiResource('stock/artigos', ArtigoController::class)->only(['store', 'update', 'destroy'])->parameters(['artigos' => 'artigo'])->middleware('permissao:stock.gerir');
            Route::get('/financas/rubricas', [RubricaController::class, 'index'])->middleware('permissao:financas.ver,financas.gerir')->name('rubricas.index');
            Route::apiResource('financas/rubricas', RubricaController::class)->only(['store', 'update', 'destroy'])->parameters(['rubricas' => 'rubrica'])->middleware('permissao:financas.gerir');
            Route::get('/rh/funcionarios/perfis', [FuncionarioController::class, 'perfis'])->middleware('permissao:funcionarios.gerir')->name('funcionarios.perfis');
            Route::get('/rh/funcionarios', [FuncionarioController::class, 'index'])->middleware('permissao:funcionarios.ver,funcionarios.gerir')->name('funcionarios.index');
            Route::apiResource('rh/funcionarios', FuncionarioController::class)->only(['store', 'update', 'destroy'])->parameters(['funcionarios' => 'funcionario'])->middleware('permissao:funcionarios.gerir');
            Route::get('/rh/vagas', [VagaController::class, 'index'])->middleware('permissao:rh.recrutamento')->name('vagas.index');
            Route::apiResource('rh/vagas', VagaController::class)->only(['store', 'update', 'destroy'])->parameters(['vagas' => 'vaga'])->middleware('permissao:rh.recrutamento');
            Route::get('/rh/faltas', [FaltaFuncionarioController::class, 'index'])->middleware('permissao:rh.assiduidade')->name('faltas-funcionarios.index');
            Route::apiResource('rh/faltas', FaltaFuncionarioController::class)->only(['store', 'update', 'destroy'])->parameters(['faltas' => 'falta'])->middleware('permissao:rh.assiduidade');
            Route::get('/inventario/resumo', [BemController::class, 'resumo'])->middleware('permissao:inventario.gerir')->name('bens.resumo');
            Route::get('/inventario/bens/{bem}/ocorrencias', [BemController::class, 'ocorrencias'])->middleware('permissao:inventario.gerir')->name('bens.ocorrencias');
            Route::post('/inventario/bens/{bem}/ocorrencias', [BemController::class, 'registarOcorrencia'])->middleware('permissao:inventario.gerir')->name('bens.ocorrencias.store');

            Route::prefix('stock')->name('stock.')->middleware('permissao:stock.gerir')->group(function () {
                Route::get('/movimentos', [MovimentoStockController::class, 'index'])->name('movimentos.index');
                Route::post('/movimentos', [MovimentoStockController::class, 'store'])->name('movimentos.store');
                Route::get('/alertas', [MovimentoStockController::class, 'alertas'])->name('alertas');
            });

            Route::prefix('tesouraria')->name('tesouraria.')->group(function () {
                Route::get('/movimentos', [CaixaController::class, 'index'])->middleware('permissao:tesouraria.gerir,financas.ver,contabilidade.ver')->name('movimentos.index');
                Route::get('/saldos', [CaixaController::class, 'saldos'])->middleware('permissao:tesouraria.gerir,financas.ver,contabilidade.ver')->name('saldos');
                Route::post('/movimentos', [CaixaController::class, 'store'])->middleware('permissao:tesouraria.gerir')->name('movimentos.store');
            });

            Route::get('/correspondencias', [CorrespondenciaController::class, 'index'])->middleware('permissao:correspondencia.gerir,correspondencia.despachar')->name('correspondencias.index');
            Route::post('/correspondencias', [CorrespondenciaController::class, 'store'])->middleware('permissao:correspondencia.gerir')->name('correspondencias.store');
            Route::post('/correspondencias/{correspondencia}', [CorrespondenciaController::class, 'update'])->middleware('permissao:correspondencia.gerir')->name('correspondencias.update');
            Route::delete('/correspondencias/{correspondencia}', [CorrespondenciaController::class, 'destroy'])->middleware('permissao:correspondencia.gerir')->name('correspondencias.destroy');
            Route::post('/correspondencias/{correspondencia}/despacho', [CorrespondenciaController::class, 'despachar'])->middleware('permissao:correspondencia.despachar')->name('correspondencias.despachar');
            Route::get('/correspondencias/{correspondencia}/ficheiro', [CorrespondenciaController::class, 'download'])->middleware('permissao:correspondencia.gerir,correspondencia.despachar')->name('correspondencias.ficheiro');

            Route::get('/portaria', [PortariaController::class, 'index'])->middleware('permissao:portaria.gerir')->name('portaria.index');
            Route::post('/portaria', [PortariaController::class, 'store'])->middleware('permissao:portaria.gerir')->name('portaria.store');
            Route::put('/portaria/{registo}', [PortariaController::class, 'update'])->middleware('permissao:portaria.gerir')->name('portaria.update');
            Route::post('/portaria/{registo}/saida', [PortariaController::class, 'saida'])->middleware('permissao:portaria.gerir')->name('portaria.saida');
            Route::delete('/portaria/{registo}', [PortariaController::class, 'destroy'])->middleware('permissao:portaria.gerir')->name('portaria.destroy');

            Route::prefix('contabilidade')->name('contabilidade.')->group(function () {
                Route::get('/contas', [ContabilidadeController::class, 'contas'])->middleware('permissao:contabilidade.ver,contabilidade.gerir')->name('contas.index');
                Route::post('/contas', [ContabilidadeController::class, 'criarConta'])->middleware('permissao:contabilidade.gerir')->name('contas.store');
                Route::put('/contas/{conta}', [ContabilidadeController::class, 'actualizarConta'])->middleware('permissao:contabilidade.gerir')->name('contas.update');
                Route::delete('/contas/{conta}', [ContabilidadeController::class, 'eliminarConta'])->middleware('permissao:contabilidade.gerir')->name('contas.destroy');
                Route::get('/lancamentos', [ContabilidadeController::class, 'lancamentos'])->middleware('permissao:contabilidade.ver,contabilidade.gerir')->name('lancamentos.index');
                Route::post('/lancamentos', [ContabilidadeController::class, 'lancar'])->middleware('permissao:contabilidade.gerir')->name('lancamentos.store');
                Route::get('/balancete', [ContabilidadeController::class, 'balancete'])->middleware('permissao:contabilidade.ver,contabilidade.gerir')->name('balancete');
                Route::get('/resultados', [ContabilidadeController::class, 'resultados'])->middleware('permissao:contabilidade.ver,contabilidade.gerir')->name('resultados');
            });

            Route::prefix('financas')->group(function () {
                Route::get('/cobrancas', [FinancasController::class, 'cobrancas'])->middleware('permissao:financas.ver,financas.gerir,financas.receber')->name('cobrancas.index');
                Route::get('/resumo', [FinancasController::class, 'resumo'])->middleware('permissao:financas.ver,financas.gerir,financas.receber')->name('financas.resumo');
                Route::post('/cobrancas/gerar', [FinancasController::class, 'gerar'])->middleware('permissao:financas.gerir')->name('cobrancas.gerar');
                Route::post('/cobrancas', [FinancasController::class, 'store'])->middleware('permissao:financas.gerir')->name('cobrancas.store');
                Route::post('/cobrancas/{cobranca}/anular', [FinancasController::class, 'anular'])->middleware('permissao:financas.gerir')->name('cobrancas.anular');
                Route::post('/cobrancas/{cobranca}/pagamentos', [FinancasController::class, 'pagar'])->middleware('permissao:financas.receber')->name('pagamentos.store');
                Route::get('/pagamentos', [FinancasController::class, 'pagamentos'])->middleware('permissao:financas.ver,financas.receber')->name('pagamentos.index');
                Route::get('/minhas-cobrancas', [FinancasController::class, 'minhas'])->middleware('permissao:portal.aluno,portal.encarregado')->name('cobrancas.minhas');
            });

            Route::prefix('rh')->group(function () {
                Route::get('/candidaturas', [RecursosHumanosController::class, 'candidaturas'])->middleware('permissao:rh.recrutamento')->name('candidaturas.index');
                Route::post('/candidaturas', [RecursosHumanosController::class, 'candidatar'])->middleware('permissao:rh.recrutamento')->name('candidaturas.store');
                Route::put('/candidaturas/{candidatura}', [RecursosHumanosController::class, 'actualizarCandidatura'])->middleware('permissao:rh.recrutamento')->name('candidaturas.update');
                Route::get('/candidaturas/{candidatura}/cv', [RecursosHumanosController::class, 'curriculo'])->middleware('permissao:rh.recrutamento')->name('candidaturas.cv');
                Route::post('/candidaturas/{candidatura}/contratar', [RecursosHumanosController::class, 'contratar'])->middleware('permissao:rh.recrutamento')->name('candidaturas.contratar');
                Route::get('/ausencias', [RecursosHumanosController::class, 'listaAusencias'])->middleware('permissao:rh.assiduidade')->name('ausencias.index');
                Route::post('/ausencias', [RecursosHumanosController::class, 'registarAusencia'])->middleware('permissao:rh.assiduidade')->name('ausencias.store');
                Route::post('/ausencias/{ausencia}/decisao', [RecursosHumanosController::class, 'decidir'])->middleware('permissao:rh.assiduidade')->name('ausencias.decidir');
                Route::get('/salarios', [RecursosHumanosController::class, 'processamentos'])->middleware('permissao:rh.salarios')->name('salarios.index');
                Route::post('/salarios', [RecursosHumanosController::class, 'processar'])->middleware('permissao:rh.salarios')->name('salarios.processar');
                Route::get('/salarios/{processamento}', [RecursosHumanosController::class, 'processamento'])->middleware('permissao:rh.salarios')->name('salarios.show');
                Route::post('/salarios/{processamento}/fechar', [RecursosHumanosController::class, 'fechar'])->middleware('permissao:rh.salarios')->name('salarios.fechar');
                Route::get('/eu', [RecursosHumanosController::class, 'eu'])->middleware('permissao:rh.pedidos')->name('rh.eu');
                Route::post('/eu/ausencias', [RecursosHumanosController::class, 'pedirAusencia'])->middleware('permissao:rh.pedidos')->name('rh.eu.ausencias.store');
                Route::delete('/eu/ausencias/{ausencia}', [RecursosHumanosController::class, 'cancelarAusencia'])->middleware('permissao:rh.pedidos')->name('rh.eu.ausencias.destroy');
            });

            Route::prefix('biblioteca')->group(function () {
                Route::get('/livros', [BibliotecaController::class, 'livros'])->middleware('permissao:biblioteca.gerir,biblioteca.consultar')->name('livros.index');
                Route::post('/livros', [BibliotecaController::class, 'criarLivro'])->middleware('permissao:biblioteca.gerir')->name('livros.store');
                Route::put('/livros/{livro}', [BibliotecaController::class, 'actualizarLivro'])->middleware('permissao:biblioteca.gerir')->name('livros.update');
                Route::delete('/livros/{livro}', [BibliotecaController::class, 'eliminarLivro'])->middleware('permissao:biblioteca.gerir')->name('livros.destroy');
                Route::post('/livros/{livro}/reservas', [BibliotecaController::class, 'reservar'])->middleware('permissao:biblioteca.consultar,biblioteca.gerir')->name('livros.reservar');
                Route::get('/emprestimos', [BibliotecaController::class, 'emprestimos'])->middleware('permissao:biblioteca.gerir')->name('emprestimos.index');
                Route::post('/emprestimos', [BibliotecaController::class, 'emprestar'])->middleware('permissao:biblioteca.gerir')->name('emprestimos.store');
                Route::post('/emprestimos/{emprestimo}/devolucao', [BibliotecaController::class, 'devolver'])->middleware('permissao:biblioteca.gerir')->name('emprestimos.devolver');
                Route::get('/reservas', [BibliotecaController::class, 'reservas'])->middleware('permissao:biblioteca.gerir')->name('reservas.index');
                Route::delete('/reservas/{reserva}', [BibliotecaController::class, 'cancelarReserva'])->middleware('permissao:biblioteca.consultar,biblioteca.gerir')->name('reservas.destroy');
                Route::get('/meus', [BibliotecaController::class, 'meus'])->middleware('permissao:biblioteca.consultar,biblioteca.gerir')->name('biblioteca.meus');
            });

            Route::get('/exames', [ExameController::class, 'index'])->middleware('permissao:exames.ver,exames.gerir,exames.vigiar,aulas.leccionar')->name('exames.index');
            Route::get('/exames/meus', [ExameController::class, 'meus'])->middleware('permissao:portal.aluno,portal.encarregado')->name('exames.meus');
            Route::apiResource('exames', ExameController::class)->only(['store', 'update', 'destroy'])->middleware('permissao:exames.gerir');
            Route::post('/exames/{exame}/inscricoes', [ExameController::class, 'inscrever'])->middleware('permissao:exames.gerir')->name('exames.inscrever');
            // Quem gere os exames ou os vigilantes escalados (verificado no ExameController).
            Route::get('/exames/{exame}/inscricoes', [ExameController::class, 'inscricoes'])->name('exames.inscricoes');
            Route::put('/exames/{exame}/resultados', [ExameController::class, 'resultados'])->name('exames.resultados');

            // Processos individuais: pastas dos alunos, professores e funcionários e a subpasta de cada pessoa.
            Route::prefix('processos-individuais')->group(function () {
                Route::get('/documentos/{documento}/ficheiro', [ProcessoIndividualController::class, 'download'])->middleware('permissao:processos_individuais.ver,processos_individuais.gerir')->name('processos-individuais.ficheiro');
                Route::delete('/documentos/{documento}', [ProcessoIndividualController::class, 'destroy'])->middleware('permissao:processos_individuais.gerir')->name('processos-individuais.documentos.destroy');
                Route::get('/{tipo}', [ProcessoIndividualController::class, 'index'])->middleware('permissao:processos_individuais.ver,processos_individuais.gerir')->name('processos-individuais.index');
                Route::get('/{tipo}/{pessoa}', [ProcessoIndividualController::class, 'show'])->whereNumber('pessoa')->middleware('permissao:processos_individuais.ver,processos_individuais.gerir')->name('processos-individuais.show');
                Route::post('/{tipo}/{pessoa}/documentos', [ProcessoIndividualController::class, 'store'])->whereNumber('pessoa')->middleware('permissao:processos_individuais.gerir')->name('processos-individuais.documentos.store');
            });

            Route::prefix('documentos')->middleware('permissao:documentos_partilhados.usar,documentos_partilhados.gerir')->group(function () {
                Route::get('/', [DocumentoController::class, 'index'])->name('documentos.index');
                Route::get('/destinatarios', [DocumentoController::class, 'destinatarios'])->name('documentos.destinatarios');
                Route::post('/', [DocumentoController::class, 'store'])->name('documentos.store');
                Route::get('/caixa/{caixa}', [DocumentoController::class, 'envios'])->whereIn('caixa', ['recebidos', 'enviados'])->name('documentos.caixa');
                Route::post('/recebidos/{envio}/lido', [DocumentoController::class, 'marcarLido'])->name('documentos.recebidos.lido');
                Route::get('/pastas', [DocumentoController::class, 'pastas'])->name('documentos.pastas.index');
                Route::post('/pastas', [DocumentoController::class, 'guardarPasta'])->name('documentos.pastas.store');
                Route::put('/pastas/{pasta}', [DocumentoController::class, 'guardarPasta'])->name('documentos.pastas.update');
                Route::delete('/pastas/{pasta}', [DocumentoController::class, 'eliminarPasta'])->name('documentos.pastas.destroy');
                Route::post('/{documento}/enviar', [DocumentoController::class, 'enviar'])->name('documentos.enviar');
                Route::post('/{documento}/mover', [DocumentoController::class, 'mover'])->name('documentos.mover');
                Route::post('/{documento}', [DocumentoController::class, 'update'])->name('documentos.update');
                Route::get('/{documento}/ficheiro', [DocumentoController::class, 'download'])->name('documentos.ficheiro');
                Route::delete('/{documento}', [DocumentoController::class, 'destroy'])->name('documentos.destroy');
            });

            Route::get('/mensagens', [ComunicacaoController::class, 'recebidas'])->name('mensagens.index');
            Route::post('/mensagens/{destinatario}/lida', [ComunicacaoController::class, 'marcarLida'])->name('mensagens.lida');
            Route::prefix('comunicacoes')->middleware('permissao:comunicados.enviar,comunicacao.sms,comunicacao.whatsapp')->group(function () {
                Route::get('/', [ComunicacaoController::class, 'index'])->name('comunicacoes.index');
                Route::get('/canais', [ComunicacaoController::class, 'canais'])->name('comunicacoes.canais');
                Route::post('/previsao', [ComunicacaoController::class, 'previsao'])->name('comunicacoes.previsao');
                Route::post('/', [ComunicacaoController::class, 'store'])->name('comunicacoes.store');
                Route::get('/{comunicacao}', [ComunicacaoController::class, 'show'])->name('comunicacoes.show');
            });

            Route::get('/agenda', [EventoController::class, 'index'])->middleware('permissao:agenda.ver,agenda.gerir')->name('agenda.index');
            Route::post('/agenda', [EventoController::class, 'store'])->middleware('permissao:agenda.gerir')->name('agenda.store');
            Route::put('/agenda/{evento}', [EventoController::class, 'update'])->middleware('permissao:agenda.gerir')->name('agenda.update');
            Route::delete('/agenda/{evento}', [EventoController::class, 'destroy'])->middleware('permissao:agenda.gerir')->name('agenda.destroy');

            /*
            | Transporte, calendário escolar, galeria, tarefas da equipa, actividades e refeitório.
            */
            Route::get('/transporte/viaturas', [ViaturaController::class, 'index'])->middleware('permissao:transporte.ver,transporte.gerir')->name('viaturas.index');
            Route::apiResource('transporte/viaturas', ViaturaController::class)->only(['store', 'update', 'destroy'])->parameters(['viaturas' => 'viatura'])->middleware('permissao:transporte.gerir');
            Route::get('/transporte/rotas', [RotaController::class, 'index'])->middleware('permissao:transporte.ver,transporte.gerir')->name('rotas.index');
            Route::apiResource('transporte/rotas', RotaController::class)->only(['store', 'update', 'destroy'])->parameters(['rotas' => 'rota'])->middleware('permissao:transporte.gerir');
            Route::get('/calendario', [PeriodoCalendarioController::class, 'index'])->middleware('permissao:calendario.ver,calendario.gerir')->name('calendario.index');
            Route::apiResource('calendario', PeriodoCalendarioController::class)->only(['store', 'update', 'destroy'])->parameters(['calendario' => 'periodo'])->middleware('permissao:calendario.gerir');
            Route::get('/refeitorio/ementas', [EmentaController::class, 'index'])->middleware('permissao:refeitorio.ver,refeitorio.gerir')->name('ementas.index');
            Route::apiResource('refeitorio/ementas', EmentaController::class)->only(['store', 'update', 'destroy'])->parameters(['ementas' => 'ementa'])->middleware('permissao:refeitorio.gerir');
            Route::prefix('transporte')->group(function () {
                Route::get('/inscricoes', [InscricaoTransporteController::class, 'index'])->middleware('permissao:transporte.ver,transporte.gerir')->name('transporte.inscricoes.index');
                Route::post('/inscricoes', [InscricaoTransporteController::class, 'store'])->middleware('permissao:transporte.gerir')->name('transporte.inscricoes.store');
                Route::put('/inscricoes/{inscricao}', [InscricaoTransporteController::class, 'update'])->middleware('permissao:transporte.gerir')->name('transporte.inscricoes.update');
                Route::delete('/inscricoes/{inscricao}', [InscricaoTransporteController::class, 'destroy'])->middleware('permissao:transporte.gerir')->name('transporte.inscricoes.destroy');
                Route::get('/alertas', [InscricaoTransporteController::class, 'alertas'])->middleware('permissao:transporte.ver,transporte.gerir')->name('transporte.alertas');
                Route::get('/meu', [InscricaoTransporteController::class, 'meu'])->middleware('permissao:portal.aluno,portal.encarregado')->name('transporte.meu');
            });

            Route::prefix('galeria')->group(function () {
                Route::get('/', [GaleriaController::class, 'index'])->middleware('permissao:galeria.ver,galeria.gerir')->name('galeria.index');
                Route::get('/albuns/{album}', [GaleriaController::class, 'show'])->middleware('permissao:galeria.ver,galeria.gerir')->name('galeria.show');
                Route::get('/fotos/{foto}', [GaleriaController::class, 'foto'])->middleware('permissao:galeria.ver,galeria.gerir')->name('galeria.foto');
                Route::middleware('permissao:galeria.gerir')->group(function () {
                    Route::post('/albuns', [GaleriaController::class, 'store'])->name('galeria.store');
                    Route::put('/albuns/{album}', [GaleriaController::class, 'update'])->name('galeria.update');
                    Route::delete('/albuns/{album}', [GaleriaController::class, 'destroy'])->name('galeria.destroy');
                    Route::post('/albuns/{album}/fotos', [GaleriaController::class, 'carregar'])->name('galeria.carregar');
                    Route::put('/fotos/{foto}', [GaleriaController::class, 'actualizarFoto'])->name('galeria.foto.update');
                    Route::delete('/fotos/{foto}', [GaleriaController::class, 'eliminarFoto'])->name('galeria.foto.destroy');
                });
            });

            Route::prefix('tarefas-equipa')->middleware('permissao:tarefas_internas.usar,tarefas_internas.gerir')->group(function () {
                Route::get('/', [TarefaInternaController::class, 'index'])->name('tarefas-equipa.index');
                Route::get('/equipa', [TarefaInternaController::class, 'equipa'])->name('tarefas-equipa.equipa');
                Route::post('/', [TarefaInternaController::class, 'store'])->name('tarefas-equipa.store');
                Route::put('/{tarefa}', [TarefaInternaController::class, 'update'])->name('tarefas-equipa.update');
                Route::delete('/{tarefa}', [TarefaInternaController::class, 'destroy'])->name('tarefas-equipa.destroy');
            });

            Route::get('/actividades', [ActividadeController::class, 'index'])->middleware('permissao:actividades.ver,actividades.gerir')->name('actividades.index');
            Route::get('/actividades/{actividade}', [ActividadeController::class, 'show'])->middleware('permissao:actividades.ver,actividades.gerir')->name('actividades.show');
            Route::post('/actividades', [ActividadeController::class, 'store'])->middleware('permissao:actividades.gerir')->name('actividades.store');
            Route::put('/actividades/{actividade}', [ActividadeController::class, 'update'])->middleware('permissao:actividades.gerir')->name('actividades.update');
            Route::delete('/actividades/{actividade}', [ActividadeController::class, 'destroy'])->middleware('permissao:actividades.gerir')->name('actividades.destroy');
            Route::put('/actividades/{actividade}/participantes', [ActividadeController::class, 'participantes'])->middleware('permissao:actividades.gerir')->name('actividades.participantes');

            Route::prefix('refeitorio')->group(function () {
                Route::get('/semana', [RefeitorioController::class, 'semana'])->middleware('permissao:refeitorio.ver,refeitorio.gerir')->name('refeitorio.semana');
                Route::get('/resumo', [RefeitorioController::class, 'resumo'])->middleware('permissao:refeitorio.gerir')->name('refeitorio.resumo');
                Route::get('/ementas/{ementa}/servidas', [RefeitorioController::class, 'servidas'])->middleware('permissao:refeitorio.gerir')->name('refeitorio.servidas');
                Route::post('/ementas/{ementa}/servidas', [RefeitorioController::class, 'servir'])->middleware('permissao:refeitorio.gerir')->name('refeitorio.servir');
                Route::delete('/servidas/{refeicao}', [RefeitorioController::class, 'anular'])->middleware('permissao:refeitorio.gerir')->name('refeitorio.anular');
            });

            /*
            | Inteligência artificial (provedor configurado e activado pela escola).
            */
            Route::prefix('ia')->name('ia.')->group(function () {
                Route::get('/estado', [IaController::class, 'estado'])->name('estado');
                Route::post('/redigir', [IaController::class, 'redigir'])->middleware('permissao:ia.redigir')->name('redigir');
                Route::post('/planificar', [IaController::class, 'planificar'])->middleware('permissao:ia.planificar')->name('planificar');
                Route::post('/turmas/{turma}/analisar', [IaController::class, 'analisarTurma'])->middleware('permissao:ia.analisar')->name('analisar');
                Route::get('/alertas', [IaController::class, 'alertas'])->middleware('permissao:ia.analisar')->name('alertas');
                Route::post('/insights', [IaController::class, 'insights'])->middleware('permissao:ia.analisar')->name('insights');
                Route::post('/acompanhamento', [IaController::class, 'acompanhamento'])->middleware('permissao:ia.aprender,ia.analisar')->name('acompanhamento');
                Route::post('/perguntar', [IaController::class, 'perguntar'])->middleware('permissao:ia.perguntar,ia.aprender')->name('perguntar');
                Route::get('/conversas', [IaController::class, 'conversas'])->name('conversas');
                Route::get('/conversas/{conversa}', [IaController::class, 'conversa'])->name('conversas.show');
                Route::delete('/conversas/{conversa}', [IaController::class, 'eliminar'])->name('conversas.destroy');
            });

            /*
            | Secretaria: documentos oficiais, pedidos, pré-inscrições e transição de ano.
            */
            Route::prefix('documentos-oficiais')->group(function () {
                Route::get('/', [DocumentoOficialController::class, 'index'])->middleware('permissao:documentos.emitir,documentos.aprovar')->name('documentos-oficiais.index');
                Route::post('/', [DocumentoOficialController::class, 'store'])->middleware('permissao:documentos.emitir')->name('documentos-oficiais.store');
                Route::get('/modelos', [DocumentoOficialController::class, 'modelos'])->middleware('permissao:documentos.emitir,documentos.aprovar')->name('documentos-oficiais.modelos');
                Route::put('/modelos/{tipo}', [DocumentoOficialController::class, 'guardarModelo'])->middleware('permissao:documentos.aprovar')->name('documentos-oficiais.modelos.update');
                Route::delete('/modelos/{tipo}', [DocumentoOficialController::class, 'reporModelo'])->middleware('permissao:documentos.aprovar')->name('documentos-oficiais.modelos.destroy');
                Route::post('/{documento}/aprovar', [DocumentoOficialController::class, 'aprovar'])->middleware('permissao:documentos.aprovar')->name('documentos-oficiais.aprovar');
                Route::post('/{documento}/anular', [DocumentoOficialController::class, 'anular'])->middleware('permissao:documentos.aprovar')->name('documentos-oficiais.anular');
                Route::get('/{documento}/imprimir', [DocumentoOficialController::class, 'imprimir'])->name('documentos-oficiais.imprimir');
            });
            Route::get('/pedidos-documentos', [PedidoDocumentoController::class, 'index'])->middleware('permissao:documentos.solicitar,documentos.emitir,documentos.aprovar')->name('pedidos-documentos.index');
            Route::post('/pedidos-documentos', [PedidoDocumentoController::class, 'store'])->middleware('permissao:documentos.solicitar')->name('pedidos-documentos.store');
            Route::put('/pedidos-documentos/{pedido}', [PedidoDocumentoController::class, 'update'])->middleware('permissao:documentos.emitir')->name('pedidos-documentos.update');
            Route::post('/pedidos-documentos/{pedido}/emitir', [PedidoDocumentoController::class, 'emitir'])->middleware('permissao:documentos.emitir')->name('pedidos-documentos.emitir');

            Route::prefix('pre-inscricoes')->middleware('permissao:admissoes.gerir')->group(function () {
                Route::get('/', [PreInscricaoController::class, 'index'])->name('pre-inscricoes.index');
                Route::get('/{preInscricao}', [PreInscricaoController::class, 'show'])->name('pre-inscricoes.show');
                Route::put('/{preInscricao}', [PreInscricaoController::class, 'update'])->name('pre-inscricoes.update');
                Route::post('/{preInscricao}/matricular', [PreInscricaoController::class, 'matricular'])->middleware('permissao:matriculas.gerir')->name('pre-inscricoes.matricular');
                Route::get('/{preInscricao}/documentos/{documento}', [PreInscricaoController::class, 'documento'])->name('pre-inscricoes.documento');
            });

            /*
            | Internato, Centro de Apoio à Aprendizagem e avaliação de desempenho.
            */
            Route::prefix('internato')->middleware('permissao:internato.gerir')->group(function () {
                Route::get('/resumo', [InternatoController::class, 'resumo'])->name('internato.resumo');
                Route::get('/alojamentos', [InternatoController::class, 'alojamentos'])->name('internato.alojamentos');
                Route::post('/alojamentos', [InternatoController::class, 'alojar'])->name('internato.alojar');
                Route::post('/alojamentos/{alojamento}/terminar', [InternatoController::class, 'terminar'])->name('internato.terminar');
                Route::get('/saidas', [InternatoController::class, 'saidas'])->name('internato.saidas');
                Route::post('/saidas', [InternatoController::class, 'registarSaida'])->name('internato.saidas.store');
                Route::post('/saidas/{saida}/regresso', [InternatoController::class, 'registarRegresso'])->name('internato.regresso');
            });
            Route::get('/internato/quartos', [QuartoController::class, 'index'])->middleware('permissao:internato.gerir')->name('quartos.index');
            Route::apiResource('internato/quartos', QuartoController::class)->only(['store', 'update', 'destroy'])->parameters(['quartos' => 'quarto'])->middleware('permissao:internato.gerir');
            Route::get('/internato/supervisoes', [SupervisaoInternatoController::class, 'index'])->middleware('permissao:internato.gerir')->name('supervisoes.index');
            Route::apiResource('internato/supervisoes', SupervisaoInternatoController::class)->only(['store', 'update', 'destroy'])->parameters(['supervisoes' => 'supervisao'])->middleware('permissao:internato.gerir');
            Route::get('/caa/modulos', [ModuloCaaController::class, 'index'])->middleware('permissao:caa.gerir')->name('modulos-caa.index');
            Route::apiResource('caa/modulos', ModuloCaaController::class)->only(['store', 'update', 'destroy'])->parameters(['modulos' => 'modulo'])->middleware('permissao:caa.gerir');
            Route::get('/caa/tutorias', [TutoriaCaaController::class, 'index'])->middleware('permissao:caa.gerir')->name('tutorias-caa.index');
            Route::apiResource('caa/tutorias', TutoriaCaaController::class)->only(['store', 'update', 'destroy'])->parameters(['tutorias' => 'tutoria'])->middleware('permissao:caa.gerir');
            Route::prefix('caa')->group(function () {
                Route::get('/aluno', [CaaController::class, 'doAluno'])->middleware('permissao:portal.aluno,portal.encarregado')->name('caa.aluno');
                Route::middleware('permissao:caa.gerir')->group(function () {
                    Route::get('/resumo', [CaaController::class, 'resumo'])->name('caa.resumo');
                    Route::get('/modulos/{modulo}/entregas', [CaaController::class, 'entregas'])->name('caa.entregas');
                    Route::post('/modulos/{modulo}/entregas', [CaaController::class, 'entregar'])->name('caa.entregar');
                    Route::get('/modulos/{modulo}/avaliacoes', [CaaController::class, 'avaliacoes'])->name('caa.avaliacoes');
                    Route::put('/modulos/{modulo}/avaliacoes', [CaaController::class, 'lancarAvaliacoes'])->name('caa.avaliacoes.lancar');
                    Route::post('/modulos/{modulo}/avaliacoes/entregar', [CaaController::class, 'entregarResultados'])->name('caa.resultados');
                });
            });
            Route::prefix('desempenho')->group(function () {
                Route::get('/minhas', [AvaliacaoDesempenhoController::class, 'minhas'])->name('desempenho.minhas');
                Route::post('/{avaliacao}/comentar', [AvaliacaoDesempenhoController::class, 'comentar'])->name('desempenho.comentar');
                Route::middleware('permissao:desempenho.avaliar,desempenho.homologar')->group(function () {
                    Route::get('/', [AvaliacaoDesempenhoController::class, 'index'])->name('desempenho.index');
                    Route::get('/criterios', [AvaliacaoDesempenhoController::class, 'criterios'])->name('desempenho.criterios');
                    Route::get('/quadro-honra', [AvaliacaoDesempenhoController::class, 'quadroHonra'])->name('desempenho.quadro-honra');
                    Route::post('/', [AvaliacaoDesempenhoController::class, 'store'])->middleware('permissao:desempenho.avaliar')->name('desempenho.store');
                    Route::put('/{avaliacao}', [AvaliacaoDesempenhoController::class, 'update'])->middleware('permissao:desempenho.avaliar')->name('desempenho.update');
                    Route::post('/{avaliacao}/homologar', [AvaliacaoDesempenhoController::class, 'homologar'])->middleware('permissao:desempenho.homologar')->name('desempenho.homologar');
                });
            });

            Route::prefix('transferencias')->group(function () {
                Route::get('/', [TransferenciaController::class, 'index'])->middleware('permissao:transferencias.gerir,transferencias.aprovar')->name('transferencias.index');
                Route::get('/escolas', [TransferenciaController::class, 'escolas'])->middleware('permissao:transferencias.gerir')->name('transferencias.escolas');
                Route::post('/', [TransferenciaController::class, 'store'])->middleware('permissao:transferencias.gerir')->name('transferencias.store');
                Route::post('/{transferencia}/aceitar', [TransferenciaController::class, 'aceitar'])->middleware('permissao:transferencias.aprovar')->name('transferencias.aceitar');
                Route::post('/{transferencia}/recusar', [TransferenciaController::class, 'recusar'])->middleware('permissao:transferencias.aprovar')->name('transferencias.recusar');
                Route::post('/{transferencia}/cancelar', [TransferenciaController::class, 'cancelar'])->middleware('permissao:transferencias.gerir')->name('transferencias.cancelar');
                Route::get('/{transferencia}/guia', [TransferenciaController::class, 'guia'])->middleware('permissao:transferencias.gerir,transferencias.aprovar')->name('transferencias.guia');
            });

            Route::prefix('anos-lectivos/{anoLectivo}/transicao')->middleware('permissao:anos_lectivos.gerir,matriculas.aprovar')->group(function () {
                Route::post('/abrir', [TransicaoAnoController::class, 'abrir'])->name('transicao.abrir');
                Route::get('/previa', [TransicaoAnoController::class, 'previa'])->name('transicao.previa');
                Route::post('/executar', [TransicaoAnoController::class, 'executar'])->name('transicao.executar');
            });

            /*
            | Pagamentos electrónicos (M-Pesa, e-Mola).
            */
            Route::get('/financas/pagamentos-online/metodos', [PagamentoOnlineController::class, 'metodos'])->name('pagamentos-online.metodos');
            Route::get('/financas/pagamentos-online', [PagamentoOnlineController::class, 'index'])->middleware('permissao:financas.ver,financas.receber')->name('pagamentos-online.index');
            Route::post('/financas/minhas-cobrancas/{cobranca}/pagar', [PagamentoOnlineController::class, 'pagar'])->middleware('permissao:portal.aluno,portal.encarregado')->name('pagamentos-online.pagar');

            /*
            | Disciplina e saúde escolar.
            */
            Route::get('/ocorrencias/aluno', [OcorrenciaController::class, 'doAluno'])->middleware('permissao:portal.aluno,portal.encarregado')->name('ocorrencias.aluno');
            Route::middleware('permissao:comportamento.registar,disciplina.gerir')->group(function () {
                Route::apiResource('ocorrencias', OcorrenciaController::class)->except(['show'])->parameters(['ocorrencias' => 'ocorrencia']);
                Route::post('/ocorrencias/{ocorrencia}/notificar', [OcorrenciaController::class, 'notificar'])->name('ocorrencias.notificar');
            });
            Route::get('/saude/aluno', [FichaSaudeController::class, 'doAluno'])->middleware('permissao:portal.encarregado,portal.aluno')->name('saude.aluno');
            Route::get('/saude/fichas/{aluno}', [FichaSaudeController::class, 'show'])->middleware('permissao:saude.gerir')->name('saude.fichas.show');
            Route::put('/saude/fichas/{aluno}', [FichaSaudeController::class, 'update'])->middleware('permissao:saude.gerir')->name('saude.fichas.update');
            Route::get('/saude/vacinas', [VacinaAlunoController::class, 'index'])->middleware('permissao:saude.gerir')->name('vacinas.index');
            Route::apiResource('saude/vacinas', VacinaAlunoController::class)->only(['store', 'update', 'destroy'])->parameters(['vacinas' => 'vacina'])->middleware('permissao:saude.gerir');
            Route::get('/saude/atendimentos', [AtendimentoSaudeController::class, 'index'])->middleware('permissao:saude.gerir')->name('atendimentos.index');
            Route::apiResource('saude/atendimentos', AtendimentoSaudeController::class)->only(['store', 'update', 'destroy'])->parameters(['atendimentos' => 'atendimento'])->middleware('permissao:saude.gerir');

            /*
            | Avaliação online: banco de questões, testes e realização pelo aluno.
            */
            Route::middleware('permissao:avaliacoes.criar,pedagogico.supervisionar')->group(function () {
                Route::post('/questoes/gerar', [QuestaoController::class, 'gerar'])->middleware('permissao:ia.planificar')->name('questoes.gerar');
                Route::apiResource('questoes', QuestaoController::class)->except(['show'])->parameters(['questoes' => 'questao']);
                Route::apiResource('questionarios', QuestionarioController::class)->parameters(['questionarios' => 'questionario']);
                Route::put('/questionarios/{questionario}/questoes', [QuestionarioController::class, 'questoes'])->name('questionarios.questoes');
                Route::get('/questionarios/{questionario}/resultados', [QuestionarioController::class, 'resultados'])->name('questionarios.resultados');
                Route::post('/questionarios/{questionario}/lancar-pauta', [QuestionarioController::class, 'lancarNaPauta'])->name('questionarios.lancar-pauta');
                Route::put('/tentativas/{tentativa}/correccao', [QuestionarioController::class, 'corrigir'])->name('tentativas.corrigir');
            });
            Route::get('/testes', [TesteAlunoController::class, 'index'])->middleware('permissao:portal.aluno,portal.encarregado')->name('testes.index');
            Route::post('/testes/{questionario}/iniciar', [TesteAlunoController::class, 'iniciar'])->middleware('permissao:portal.aluno')->name('testes.iniciar');
            Route::post('/testes/tentativas/{tentativa}/submeter', [TesteAlunoController::class, 'submeter'])->middleware('permissao:portal.aluno')->name('testes.submeter');

            /*
            | Estatística oficial e importação de dados.
            */
            Route::get('/relatorios/estatistica-oficial/{tipo}', [EstatisticaController::class, 'oficial'])->middleware('permissao:relatorios.administrativos,relatorios.pedagogicos,estatisticas.ver')->name('estatistica.oficial');
            Route::prefix('importacoes')->group(function () {
                Route::get('/', [ImportacaoController::class, 'index'])->name('importacoes.index');
                Route::get('/{tipo}/modelo', [ImportacaoController::class, 'modelo'])->name('importacoes.modelo');
                Route::post('/{tipo}/validar', [ImportacaoController::class, 'validar'])->name('importacoes.validar');
                Route::post('/{tipo}', [ImportacaoController::class, 'importar'])->name('importacoes.importar');
            });

            Route::get('/boletim', [BoletimController::class, 'meu'])->middleware('permissao:portal.aluno,portal.encarregado')->name('boletim');
        });
    });
});
