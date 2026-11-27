<?php

namespace App\Providers;

use App\Modules\Academic\Models\AnoLectivo;
use App\Modules\Academic\Models\Aula;
use App\Modules\Academic\Models\CicloEnsino;
use App\Modules\Academic\Models\ConteudoAula;
use App\Modules\Academic\Models\Disciplina;
use App\Modules\Academic\Models\Material;
use App\Modules\Academic\Models\NivelEnsino;
use App\Modules\Academic\Models\Turma;
use App\Modules\Academic\Models\TurmaDisciplina;
use App\Modules\Academic\Services\EstruturaEnsinoService;
use App\Modules\Accounting\Models\ContaContabilistica;
use App\Modules\Accounting\Models\Lancamento;
use App\Modules\Accounting\Models\LancamentoLinha;
use App\Modules\Activities\Models\Actividade;
use App\Modules\Admissions\Models\DocumentoPreInscricao;
use App\Modules\Admissions\Models\Matricula;
use App\Modules\Admissions\Models\PreInscricao;
use App\Modules\Admissions\Models\Transferencia;
use App\Modules\AI\Models\ConversaIa;
use App\Modules\AI\Models\MensagemIa;
use App\Modules\Assessments\Models\Questao;
use App\Modules\Assessments\Models\Questionario;
use App\Modules\Assessments\Models\Submissao;
use App\Modules\Assessments\Models\Tarefa;
use App\Modules\Assessments\Models\TentativaQuestionario;
use App\Modules\Attendance\Models\Presenca;
use App\Modules\Audit\Models\RegistoAuditoria;
use App\Modules\Boarding\Models\Alojamento;
use App\Modules\Boarding\Models\Quarto;
use App\Modules\Boarding\Models\SaidaInternato;
use App\Modules\Boarding\Models\SupervisaoInternato;
use App\Modules\Branding\Models\IdentidadeVisual;
use App\Modules\Cafeteria\Models\Ementa;
use App\Modules\Cafeteria\Models\RefeicaoServida;
use App\Modules\Calendar\Models\Evento;
use App\Modules\Calendar\Models\PeriodoCalendario;
use App\Modules\Communication\Models\Comunicacao;
use App\Modules\Communication\Models\DestinatarioComunicacao;
use App\Modules\Discipline\Models\Ocorrencia;
use App\Modules\DistanceLearning\Models\AvaliacaoCaa;
use App\Modules\DistanceLearning\Models\EntregaModuloCaa;
use App\Modules\DistanceLearning\Models\ModuloCaa;
use App\Modules\DistanceLearning\Models\TutoriaCaa;
use App\Modules\Documents\Models\Documento;
use App\Modules\Documents\Models\EnvioDocumento;
use App\Modules\Documents\Models\PastaDocumento;
use App\Modules\Examinations\Models\Exame;
use App\Modules\Examinations\Models\InscricaoExame;
use App\Modules\Finance\Models\Cobranca;
use App\Modules\Finance\Models\Pagamento;
use App\Modules\Finance\Models\PagamentoOnline;
use App\Modules\Finance\Models\Rubrica;
use App\Modules\Gallery\Models\Album;
use App\Modules\Gallery\Models\Foto;
use App\Modules\Grades\Models\Nota;
use App\Modules\Health\Models\AtendimentoSaude;
use App\Modules\Health\Models\FichaSaude;
use App\Modules\Health\Models\VacinaAluno;
use App\Modules\HumanResources\Models\Ausencia;
use App\Modules\HumanResources\Models\AvaliacaoDesempenho;
use App\Modules\HumanResources\Models\Candidatura;
use App\Modules\HumanResources\Models\FaltaFuncionario;
use App\Modules\HumanResources\Models\Funcionario;
use App\Modules\HumanResources\Models\ProcessamentoSalarial;
use App\Modules\HumanResources\Models\ReciboSalario;
use App\Modules\HumanResources\Models\Vaga;
use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;
use App\Modules\Identity\Models\User;
use App\Modules\IndividualRecords\Models\DocumentoProcessoIndividual;
use App\Modules\Integrations\Models\Integracao;
use App\Modules\Inventory\Models\Bem;
use App\Modules\Inventory\Models\OcorrenciaBem;
use App\Modules\Library\Models\Emprestimo;
use App\Modules\Library\Models\Livro;
use App\Modules\Library\Models\ReservaLivro;
use App\Modules\Movements\Cash\Models\MovimentoCaixa;
use App\Modules\Movements\Correspondence\Models\Correspondencia;
use App\Modules\Movements\Gatehouse\Models\RegistoPortaria;
use App\Modules\Movements\Stock\Models\Artigo;
use App\Modules\Movements\Stock\Models\MovimentoStock;
use App\Modules\OfficialDocuments\Models\DocumentoOficial;
use App\Modules\OfficialDocuments\Models\ModeloDocumento;
use App\Modules\OfficialDocuments\Models\PedidoDocumento;
use App\Modules\Organizations\Models\Entidade;
use App\Modules\Planning\Models\DocumentoPlanificacao;
use App\Modules\Planning\Models\FuncaoPedagogica;
use App\Modules\Planning\Models\PastaPlanificacao;
use App\Modules\Planning\Models\Planificacao;
use App\Modules\Planning\Services\AmbitoPlanificacao;
use App\Modules\Schools\Models\Configuracao;
use App\Modules\Schools\Support\ContextoEscola;
use App\Modules\Students\Models\Aluno;
use App\Modules\Students\Models\Encarregado;
use App\Modules\Tasks\Models\TarefaInterna;
use App\Modules\Teachers\Models\Professor;
use App\Modules\Timetables\Models\Horario;
use App\Modules\Timetables\Models\TempoLectivo;
use App\Modules\Transport\Models\InscricaoTransporte;
use App\Modules\Transport\Models\Rota;
use App\Modules\Transport\Models\Viatura;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Aliases guardados nas relações polimórficas (auditoria, tokens), independentes da
     * localização das classes nos módulos.
     *
     * @var array<string, class-string<Model>>
     */
    public const MAPA_POLIMORFICO = [
        'quarto' => Quarto::class,
        'alojamento' => Alojamento::class,
        'saida_internato' => SaidaInternato::class,
        'supervisao_internato' => SupervisaoInternato::class,
        'modulo_caa' => ModuloCaa::class,
        'entrega_modulo_caa' => EntregaModuloCaa::class,
        'tutoria_caa' => TutoriaCaa::class,
        'avaliacao_caa' => AvaliacaoCaa::class,
        'avaliacao_desempenho' => AvaliacaoDesempenho::class,
        'transferencia' => Transferencia::class,
        'modelo_documento' => ModeloDocumento::class,
        'pedido_documento' => PedidoDocumento::class,
        'documento_oficial' => DocumentoOficial::class,
        'pagamento_online' => PagamentoOnline::class,
        'pre_inscricao' => PreInscricao::class,
        'documento_processo_individual' => DocumentoProcessoIndividual::class,
        'documento_planificacao' => DocumentoPlanificacao::class,
        'pasta_planificacao' => PastaPlanificacao::class,
        'documento_pre_inscricao' => DocumentoPreInscricao::class,
        'ocorrencia' => Ocorrencia::class,
        'ficha_saude' => FichaSaude::class,
        'vacina_aluno' => VacinaAluno::class,
        'atendimento_saude' => AtendimentoSaude::class,
        'questao' => Questao::class,
        'questionario' => Questionario::class,
        'tentativa_questionario' => TentativaQuestionario::class,
        'ano_lectivo' => AnoLectivo::class,
        'aula' => Aula::class,
        'conteudo_aula' => ConteudoAula::class,
        'disciplina' => Disciplina::class,
        'material' => Material::class,
        'turma' => Turma::class,
        'nivel_ensino' => NivelEnsino::class,
        'ciclo_ensino' => CicloEnsino::class,
        'planificacao' => Planificacao::class,
        'funcao_pedagogica' => FuncaoPedagogica::class,
        'turma_disciplina' => TurmaDisciplina::class,
        'matricula' => Matricula::class,
        'submissao' => Submissao::class,
        'tarefa' => Tarefa::class,
        'presenca' => Presenca::class,
        'registo_auditoria' => RegistoAuditoria::class,
        'nota' => Nota::class,
        'perfil' => Perfil::class,
        'permissao' => Permissao::class,
        'user' => User::class,
        'entidade' => Entidade::class,
        'configuracao' => Configuracao::class,
        'aluno' => Aluno::class,
        'conversa_ia' => ConversaIa::class,
        'actividade' => Actividade::class,
        'album' => Album::class,
        'ementa' => Ementa::class,
        'foto' => Foto::class,
        'inscricao_transporte' => InscricaoTransporte::class,
        'periodo_calendario' => PeriodoCalendario::class,
        'refeicao_servida' => RefeicaoServida::class,
        'rota' => Rota::class,
        'tarefa_interna' => TarefaInterna::class,
        'viatura' => Viatura::class,
        'artigo' => Artigo::class,
        'ausencia' => Ausencia::class,
        'bem' => Bem::class,
        'candidatura' => Candidatura::class,
        'cobranca' => Cobranca::class,
        'comunicacao' => Comunicacao::class,
        'conta_contabilistica' => ContaContabilistica::class,
        'correspondencia' => Correspondencia::class,
        'destinatario_comunicacao' => DestinatarioComunicacao::class,
        'documento' => Documento::class,
        'pasta_documento' => PastaDocumento::class,
        'envio_documento' => EnvioDocumento::class,
        'emprestimo' => Emprestimo::class,
        'evento' => Evento::class,
        'exame' => Exame::class,
        'falta_funcionario' => FaltaFuncionario::class,
        'funcionario' => Funcionario::class,
        'inscricao_exame' => InscricaoExame::class,
        'lancamento' => Lancamento::class,
        'lancamento_linha' => LancamentoLinha::class,
        'livro' => Livro::class,
        'movimento_caixa' => MovimentoCaixa::class,
        'movimento_stock' => MovimentoStock::class,
        'ocorrencia_bem' => OcorrenciaBem::class,
        'pagamento' => Pagamento::class,
        'processamento_salarial' => ProcessamentoSalarial::class,
        'recibo_salario' => ReciboSalario::class,
        'registo_portaria' => RegistoPortaria::class,
        'reserva_livro' => ReservaLivro::class,
        'rubrica' => Rubrica::class,
        'vaga' => Vaga::class,
        'mensagem_ia' => MensagemIa::class,
        'integracao' => Integracao::class,
        'identidade_visual' => IdentidadeVisual::class,
        'encarregado' => Encarregado::class,
        'professor' => Professor::class,
        'horario' => Horario::class,
        'tempo_lectivo' => TempoLectivo::class,
    ];

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(ContextoEscola::class);
        $this->app->scoped(EstruturaEnsinoService::class);
        $this->app->scoped(AmbitoPlanificacao::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Relation::enforceMorphMap(self::MAPA_POLIMORFICO);

        RateLimiter::for('publico', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by(
            Str::transliterate(Str::lower($request->string('email')).'|'.$request->ip())
        ));
    }
}
