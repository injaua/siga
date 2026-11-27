<?php

namespace App\Modules\Identity\Support;

use App\Modules\Identity\Models\Perfil;
use App\Modules\Identity\Models\Permissao;

/**
 * Catálogo de permissões e de perfis do sistema (modelos), conforme o "Catálogo de
 * utilizadores do sistema". É sincronizado para a base de dados pelo AcessosSeeder; a partir
 * daí a administração ajusta os perfis (nome, descrição, permissões), cria novos perfis e
 * novas permissões, e cada rede ou escola pode criar os seus próprios perfis.
 *
 * Níveis: plataforma (Administrador, sem entidade), rede (rede de escolas) e escola. As contas
 * da plataforma podem receber qualquer permissão; "niveis" indica a que redes/escolas se aplica.
 */
final class CatalogoAcessos
{
    private const PLATAFORMA = ['plataforma'];

    private const ESCOLA = ['escola'];

    private const REDE = ['rede'];

    private const REDE_E_ESCOLA = ['rede', 'escola'];

    /**
     * Permissões de administração geral: só quem as tem (Administrador) as pode atribuir.
     *
     * @var list<string>
     */
    public const RESERVADAS = ['perfis.sistema', 'permissoes.gerir', 'plataforma.configurar', 'plataforma.modulos', 'plataforma.monitorar'];

    /**
     * @var array<string, string>
     */
    public const MODULOS = [
        'plataforma' => 'Administração da plataforma',
        'estrutura' => 'Escolas e redes de escolas',
        'acessos' => 'Utilizadores e permissões',
        'configuracao' => 'Configuração escolar',
        'secretaria' => 'Secretaria e matrículas',
        'pessoal' => 'Professores e funcionários',
        'pedagogico' => 'Organização pedagógica',
        'avaliacao' => 'Leccionação e avaliação',
        'exames' => 'Exames',
        'assiduidade' => 'Assiduidade e disciplina',
        'relatorios' => 'Relatórios e supervisão',
        'comunicacao' => 'Comunicação e órgãos da escola',
        'administrativo' => 'Administração e serviços escolares',
        'portal' => 'Portal do aluno e do encarregado',
        'ia' => 'Inteligência artificial',
        'documentos_partilhados' => 'Documentos partilhados',
        'financas' => 'Finanças e propinas',
        'contabilidade' => 'Contabilidade',
        'rh' => 'Recursos humanos',
        'inventario' => 'Inventário e património',
        'biblioteca' => 'Biblioteca',
        'entradas_saidas' => 'Entradas e saídas',
        'agenda' => 'Agenda e calendário escolar',
        'transporte' => 'Transporte escolar',
        'galeria' => 'Galeria',
        'tarefas_internas' => 'Tarefas da equipa',
        'actividades' => 'Actividades escolares',
        'refeitorio' => 'Refeitório',
        'internato' => 'Internato',
        'caa' => 'Centro de Apoio à Aprendizagem',
        'personalizadas' => 'Permissões personalizadas',
    ];

    /**
     * Grupos em que os perfis são apresentados.
     *
     * @var list<string>
     */
    public const GRUPOS = [
        'Administração e segurança do sistema',
        'Administração de escolas e redes',
        'Direcção da Escola',
        'Secretaria',
        'Área Pedagógica',
        'Avaliação e Exames',
        'Alunos e Representação da Turma',
        'Pais e Encarregados de Educação',
        'Conselho da Escola e Órgãos Consultivos',
        'Serviços Escolares',
        'Supervisão da Rede',
        'Finanças e Recursos Humanos',
    ];

    /**
     * @return array<string, array{nome: string, modulo: string, niveis: list<string>}>
     */
    public static function permissoes(): array
    {
        $definicoes = [
            'plataforma' => [
                'plataforma.configurar' => ['Gerir configurações globais e parâmetros do sistema', self::PLATAFORMA],
                'plataforma.modulos' => ['Gerir módulos e activar/desactivar funcionalidades', self::PLATAFORMA],
                'plataforma.monitorar' => ['Monitorar utilização, erros e estatísticas globais', self::PLATAFORMA],
                'plataforma.backups' => ['Gerir backups e recuperação', self::ESCOLA],
                'plataforma.integracoes' => ['Gerir integrações e configurações técnicas', self::ESCOLA],
                'plataforma.notificacoes' => ['Gerir configurações de email e notificações', self::ESCOLA],
            ],
            'estrutura' => [
                'estrutura.ver' => ['Consultar as escolas e redes de escolas', self::REDE],
                'estrutura.gerir' => ['Registar e editar escolas e redes, e os respectivos administradores', self::REDE],
                'estrutura.suspender' => ['Suspender, reactivar e eliminar escolas e redes', self::REDE],
            ],
            'acessos' => [
                'utilizadores.ver' => ['Consultar utilizadores', self::REDE_E_ESCOLA],
                'utilizadores.gerir' => ['Criar, editar, desactivar e reactivar utilizadores', self::REDE_E_ESCOLA],
                'utilizadores.redefinir_senha' => ['Redefinir senhas e forçar a redefinição de credenciais', self::REDE_E_ESCOLA],
                'perfis.gerir' => ['Criar tipos de utilizador (perfis) e gerir as permissões autorizadas', self::REDE_E_ESCOLA],
                'perfis.atribuir' => ['Atribuir perfis e permissões aos utilizadores', self::REDE_E_ESCOLA],
                'perfis.sistema' => ['Editar os tipos de utilizador do sistema e criar perfis globais', self::PLATAFORMA],
                'permissoes.gerir' => ['Criar e editar permissões do catálogo', self::PLATAFORMA],
                'auditoria.ver' => ['Consultar logs de auditoria', self::REDE_E_ESCOLA],
                'sessoes.gerir' => ['Monitorar e bloquear sessões activas', self::ESCOLA],
            ],
            'configuracao' => [
                'identidade.configurar' => ['Personalizar a identidade visual: nome, logótipo, favicon, cores e contactos', self::REDE_E_ESCOLA],
                'escola.configurar' => ['Configurar dados institucionais e parâmetros da escola', self::REDE_E_ESCOLA],
                'anos_lectivos.gerir' => ['Configurar anos e períodos lectivos', self::REDE_E_ESCOLA],
                'disciplinas.gerir' => ['Configurar disciplinas', self::REDE_E_ESCOLA],
                'salas.gerir' => ['Configurar salas', self::REDE_E_ESCOLA],
                'tempos_lectivos.gerir' => ['Configurar os tempos lectivos (horários do sistema)', self::REDE_E_ESCOLA],
                'dados.importar_exportar' => ['Importar e exportar dados', self::REDE_E_ESCOLA],
            ],
            'secretaria' => [
                'alunos.ver' => ['Consultar alunos e processos individuais', self::REDE_E_ESCOLA],
                'alunos.gerir' => ['Registar novos alunos e editar os seus dados', self::ESCOLA],
                'encarregados.gerir' => ['Registar encarregados e associá-los aos alunos', self::ESCOLA],
                'matriculas.ver' => ['Consultar matrículas', self::REDE_E_ESCOLA],
                'matriculas.gerir' => ['Criar e editar matrículas', self::ESCOLA],
                'matriculas.aprovar' => ['Aprovar matrículas e anulações de matrícula', self::ESCOLA],
                'admissoes.gerir' => ['Gerir candidatos e processos de admissão', self::ESCOLA],
                'transferencias.gerir' => ['Registar e gerir transferências', self::ESCOLA],
                'transferencias.aprovar' => ['Aprovar transferências', self::ESCOLA],
                'documentos.emitir' => ['Preparar e emitir declarações, certificados, guias e comprovativos', self::ESCOLA],
                'documentos.aprovar' => ['Aprovar e autorizar a emissão de documentos', self::ESCOLA],
                'arquivo.gerir' => ['Gerir o arquivo corrente e histórico', self::ESCOLA],
                'processos_individuais.ver' => ['Consultar os processos individuais dos alunos, professores e funcionários', self::ESCOLA],
                'processos_individuais.gerir' => ['Carregar e eliminar documentos dos processos individuais', self::ESCOLA],
            ],
            'pessoal' => [
                'professores.ver' => ['Consultar professores', self::REDE_E_ESCOLA],
                'professores.gerir' => ['Registar e editar professores', self::ESCOLA],
                'funcionarios.ver' => ['Consultar funcionários', self::ESCOLA],
                'funcionarios.gerir' => ['Gerir funcionários e atribuir tarefas', self::ESCOLA],
                'desempenho.avaliar' => ['Avaliar o desempenho dos professores e funcionários', self::ESCOLA],
                'desempenho.homologar' => ['Homologar as avaliações de desempenho e atribuir prémios', self::ESCOLA],
            ],
            'pedagogico' => [
                'turmas.ver' => ['Consultar ciclos, classes, turmas e disciplinas', self::REDE_E_ESCOLA],
                'turmas.gerir' => ['Gerir ciclos, classes e turmas', self::ESCOLA],
                'atribuicoes.gerir' => ['Associar professores às turmas e disciplinas; gerir directores de classe e delegados', self::ESCOLA],
                'horarios.ver' => ['Consultar horários', self::REDE_E_ESCOLA],
                'horarios.gerir' => ['Criar e editar horários', self::ESCOLA],
                'horarios.aprovar' => ['Aprovar horários', self::ESCOLA],
                'planificacoes.ver' => ['Consultar programas de ensino e planificações (das classes e disciplinas que lecciona ou coordena)', self::REDE_E_ESCOLA],
                'planificacoes.supervisionar' => ['Consultar as planificações de todas as classes e disciplinas', self::REDE_E_ESCOLA],
                'planificacoes.gerir' => ['Carregar e organizar os programas de ensino, planos analíticos e planos quinzenais', self::ESCOLA],
                'pedagogico.supervisionar' => ['Acompanhar todas as turmas: aulas, lançamentos e avaliações', self::ESCOLA],
                'pedagogico.orientar' => ['Registar observações, orientações e medidas de recuperação', self::REDE_E_ESCOLA],
            ],
            'avaliacao' => [
                'aulas.leccionar' => ['Registar aulas, conteúdos, materiais e faltas nas turmas atribuídas', self::ESCOLA],
                'avaliacoes.criar' => ['Criar avaliações, testes e trabalhos nas turmas atribuídas', self::ESCOLA],
                'notas.lancar' => ['Registar notas nas disciplinas que lecciona', self::ESCOLA],
                'pautas.ver' => ['Consultar notas, pautas e resultados', self::REDE_E_ESCOLA],
                'pautas.validar' => ['Verificar, validar, devolver e bloquear resultados', self::ESCOLA],
                'pautas.aprovar' => ['Aprovar pautas', self::ESCOLA],
                'avaliacoes.calendario' => ['Gerir o calendário, períodos e tipos de avaliação', self::ESCOLA],
                'avaliacoes.monitorar' => ['Monitorar avaliações e pendências de notas', self::ESCOLA],
            ],
            'exames' => [
                'exames.ver' => ['Consultar exames', self::REDE_E_ESCOLA],
                'exames.gerir' => ['Gerir calendário, salas e listas de exame', self::ESCOLA],
                'exames.vigiar' => ['Registar presenças e ocorrências nos exames atribuídos', self::ESCOLA],
            ],
            'assiduidade' => [
                'faltas.ver' => ['Consultar faltas e assiduidade', self::REDE_E_ESCOLA],
                'comportamento.registar' => ['Registar observações, comportamento e ocorrências', self::ESCOLA],
                'disciplina.gerir' => ['Gerir processos disciplinares e medidas educativas', self::ESCOLA],
                'saude.gerir' => ['Registar e consultar ocorrências de saúde (confidencial)', self::ESCOLA],
            ],
            'relatorios' => [
                'estatisticas.ver' => ['Consultar o painel e as estatísticas do seu âmbito', self::REDE_E_ESCOLA],
                'relatorios.pedagogicos' => ['Consultar relatórios pedagógicos e de aproveitamento', self::REDE_E_ESCOLA],
                'relatorios.administrativos' => ['Consultar relatórios administrativos', self::REDE_E_ESCOLA],
                'relatorios.financeiros' => ['Consultar relatórios financeiros', self::REDE_E_ESCOLA],
                'relatorios.exportar' => ['Exportar relatórios e dados autorizados', self::REDE_E_ESCOLA],
                'supervisao.registar' => ['Registar visitas de supervisão, observações e recomendações', self::REDE],
            ],
            'comunicacao' => [
                'comunicados.enviar' => ['Criar avisos e enviar comunicados por email e na plataforma', self::REDE_E_ESCOLA],
                'comunicacao.sms' => ['Enviar comunicados por SMS', self::ESCOLA],
                'comunicacao.whatsapp' => ['Enviar comunicados por WhatsApp', self::ESCOLA],
                'comunicacao.configurar' => ['Configurar os provedores de SMS e WhatsApp', self::REDE_E_ESCOLA],
                'reunioes.gerir' => ['Convocar reuniões e registar actas', self::ESCOLA],
                'reunioes.participar' => ['Participar em reuniões, consultar actas e registar propostas', self::ESCOLA],
                'decisoes.registar' => ['Registar e acompanhar decisões', self::ESCOLA],
                'planos.aprovar' => ['Aprovar planos escolares e calendários', self::ESCOLA],
            ],
            'administrativo' => [
                'instalacoes.gerir' => ['Gerir instalações e a sua conservação', self::ESCOLA],
                'materiais.pedidos' => ['Gerir e aprovar pedidos de materiais', self::ESCOLA],
                'laboratorio.gerir' => ['Gerir o laboratório: equipamentos e utilização', self::ESCOLA],
                'cantina.gerir' => ['Gerir a cantina: produtos e stock', self::ESCOLA],
            ],
            'ia' => [
                'ia.configurar' => ['Configurar o provedor de IA e activar as funcionalidades na escola', self::REDE_E_ESCOLA],
                'ia.redigir' => ['Usar a IA para redigir comunicados, ofícios, actas e mensagens', self::ESCOLA],
                'ia.planificar' => ['Usar a IA para planificar aulas', self::ESCOLA],
                'ia.analisar' => ['Usar a IA para analisar o aproveitamento e consultar alertas de risco', self::REDE_E_ESCOLA],
                'ia.perguntar' => ['Conversar com o assistente de IA sobre os dados a que tem acesso', self::ESCOLA],
                'ia.aprender' => ['Acompanhamento da aprendizagem pela IA (aluno e encarregado)', self::ESCOLA],
            ],
            'documentos_partilhados' => [
                'documentos_partilhados.usar' => ['Consultar, carregar e partilhar documentos', self::ESCOLA],
                'documentos_partilhados.gerir' => ['Gerir todos os documentos partilhados da escola', self::ESCOLA],
            ],
            'financas' => [
                'financas.ver' => ['Consultar propinas, pagamentos, despesas e orçamento', self::REDE_E_ESCOLA],
                'financas.gerir' => ['Gerir rubricas e emitir cobranças (propinas, taxas)', self::ESCOLA],
                'financas.receber' => ['Registar pagamentos e emitir recibos', self::ESCOLA],
                'financas.configurar' => ['Configurar os pagamentos electrónicos (M-Pesa, e-Mola) e os lembretes de dívida', self::REDE_E_ESCOLA],
            ],
            'contabilidade' => [
                'contabilidade.ver' => ['Consultar o plano de contas, lançamentos, balancete e resultados', self::REDE_E_ESCOLA],
                'contabilidade.gerir' => ['Gerir o plano de contas e registar lançamentos', self::ESCOLA],
            ],
            'rh' => [
                'rh.recrutamento' => ['Gerir vagas, candidaturas e contratações', self::ESCOLA],
                'rh.assiduidade' => ['Registar faltas e aprovar férias, dispensas e licenças dos funcionários', self::ESCOLA],
                'rh.salarios' => ['Processar salários e emitir recibos de vencimento', self::ESCOLA],
                'rh.pedidos' => ['Pedir férias e dispensas e consultar os próprios recibos', self::ESCOLA],
            ],
            'inventario' => [
                'inventario.gerir' => ['Gerir bens, património e inventário', self::ESCOLA],
            ],
            'biblioteca' => [
                'biblioteca.gerir' => ['Gerir a biblioteca: livros, empréstimos e reservas', self::ESCOLA],
                'biblioteca.consultar' => ['Consultar o catálogo, reservar livros e ver os próprios empréstimos', self::ESCOLA],
            ],
            'entradas_saidas' => [
                'correspondencia.gerir' => ['Registar a entrada e a saída de correspondência e expediente', self::ESCOLA],
                'correspondencia.despachar' => ['Despachar e encaminhar a correspondência recebida', self::ESCOLA],
                'portaria.gerir' => ['Registar entradas e saídas de pessoas na portaria', self::ESCOLA],
                'stock.gerir' => ['Registar entradas e saídas de materiais do armazém', self::ESCOLA],
                'tesouraria.gerir' => ['Registar entradas e saídas de dinheiro (caixa e banco)', self::ESCOLA],
            ],
            'agenda' => [
                'agenda.ver' => ['Consultar a agenda escolar (eventos, reuniões, actividades)', self::ESCOLA],
                'agenda.gerir' => ['Gerir eventos, reuniões e actas da agenda escolar', self::ESCOLA],
                'calendario.ver' => ['Consultar o calendário escolar (trimestres, interrupções, feriados, épocas de exames)', self::REDE_E_ESCOLA],
                'calendario.gerir' => ['Definir o calendário escolar do ano lectivo', self::ESCOLA],
            ],
            'transporte' => [
                'transporte.ver' => ['Consultar viaturas, rotas e alunos transportados', self::ESCOLA],
                'transporte.gerir' => ['Gerir viaturas, rotas, motoristas e inscrições no transporte', self::ESCOLA],
            ],
            'galeria' => [
                'galeria.ver' => ['Ver os álbuns de fotografias publicados', self::ESCOLA],
                'galeria.gerir' => ['Criar álbuns, carregar e publicar fotografias', self::ESCOLA],
            ],
            'tarefas_internas' => [
                'tarefas_internas.usar' => ['Consultar e actualizar as tarefas atribuídas a si', self::ESCOLA],
                'tarefas_internas.gerir' => ['Atribuir tarefas à equipa e acompanhar todas as tarefas', self::ESCOLA],
            ],
            'actividades' => [
                'actividades.ver' => ['Consultar as actividades escolares', self::ESCOLA],
                'actividades.gerir' => ['Planear e gerir actividades escolares, participantes e relatórios', self::ESCOLA],
            ],
            'refeitorio' => [
                'refeitorio.ver' => ['Consultar a ementa do refeitório', self::ESCOLA],
                'refeitorio.gerir' => ['Gerir a ementa e registar as refeições servidas', self::ESCOLA],
            ],
            'internato' => [
                'internato.gerir' => ['Dirigir o internato: alunos internos, horário de actividades, entradas e saídas e tarefas dos funcionários do internato', self::ESCOLA],
            ],
            'caa' => [
                'caa.gerir' => ['Gerir o Centro de Apoio à Aprendizagem: módulos, tutorias, calendários de estudo e avaliações do ensino à distância', self::ESCOLA],
            ],
            'portal' => [
                'portal.aluno' => ['Consultar os próprios dados escolares (notas, faltas, horário, tarefas)', self::ESCOLA],
                'portal.encarregado' => ['Consultar os dados dos educandos sob sua responsabilidade', self::ESCOLA],
                'tarefas.submeter' => ['Submeter trabalhos', self::ESCOLA],
                'documentos.solicitar' => ['Solicitar documentos e enviar pedidos à secretaria', self::ESCOLA],
                'turma.representar' => ['Representar a turma ou o grupo e registar questões colectivas', self::ESCOLA],
            ],
        ];

        $permissoes = [];

        foreach ($definicoes as $modulo => $lista) {
            foreach ($lista as $chave => [$nome, $niveis]) {
                $permissoes[$chave] = ['nome' => $nome, 'modulo' => $modulo, 'niveis' => $niveis];
            }
        }

        return $permissoes;
    }

    /**
     * Perfis do sistema (modelos iniciais). "*" atribui todas as permissões aplicáveis ao nível
     * do perfil, e "-chave" exclui uma permissão.
     *
     * @return array<string, array{nome: string, grupo: string, nivel: string, permissoes: list<string>, descricao?: string, restricoes?: string}>
     */
    public static function perfis(): array
    {
        $supervisaoComum = ['estrutura.ver', 'estatisticas.ver', 'alunos.ver', 'matriculas.ver', 'professores.ver', 'turmas.ver', 'pautas.ver',
            'faltas.ver', 'exames.ver', 'horarios.ver', 'relatorios.pedagogicos', 'relatorios.administrativos', 'relatorios.exportar',
            'supervisao.registar', 'pedagogico.orientar'];
        // Distribuição transversal dos novos módulos.
        $equipa = ['documentos_partilhados.usar', 'agenda.ver', 'rh.pedidos', 'biblioteca.consultar', 'calendario.ver', 'galeria.ver',
            'tarefas_internas.usar', 'actividades.ver', 'refeitorio.ver'];
        // Consulta do dia-a-dia da escola por alunos, encarregados e órgãos com representação.
        $comunidade = ['calendario.ver', 'galeria.ver', 'actividades.ver', 'refeitorio.ver'];
        $comIa = ['ia.redigir', 'ia.perguntar'];
        $configuracaoEscolar = ['ia.configurar', 'comunicacao.configurar', 'identidade.configurar', 'escola.configurar', 'anos_lectivos.gerir', 'disciplinas.gerir', 'salas.gerir', 'tempos_lectivos.gerir', 'dados.importar_exportar'];
        $gestaoDeAcessos = ['utilizadores.ver', 'utilizadores.gerir', 'utilizadores.redefinir_senha', 'perfis.gerir', 'perfis.atribuir', 'auditoria.ver'];
        // Funções pessoais (leccionar, portal do aluno, saúde) não são concedidas aos administradores.
        $funcoesPessoais = ['-ia.aprender', '-saude.gerir', '-aulas.leccionar', '-avaliacoes.criar', '-notas.lancar', '-exames.vigiar', '-portal.aluno',
            '-portal.encarregado', '-tarefas.submeter', '-turma.representar'];
        $grupo = self::GRUPOS;
        $adjuntoPedagogico = ['calendario.gerir', 'tarefas_internas.gerir', 'actividades.gerir', ...$equipa, ...$comIa, 'ia.analisar', 'ia.planificar', 'agenda.gerir', 'comunicacao.sms', 'comunicacao.whatsapp', 'correspondencia.despachar',
            'estatisticas.ver', 'turmas.ver', 'turmas.gerir', 'disciplinas.gerir', 'atribuicoes.gerir', 'alunos.ver', 'matriculas.ver',
            'professores.ver', 'horarios.ver', 'horarios.gerir', 'pautas.ver', 'pautas.validar', 'faltas.ver', 'avaliacoes.calendario',
            'avaliacoes.monitorar', 'exames.ver', 'exames.gerir', 'pedagogico.supervisionar', 'pedagogico.orientar', 'planificacoes.ver', 'planificacoes.supervisionar', 'planificacoes.gerir',
            'relatorios.pedagogicos', 'relatorios.exportar', 'reunioes.gerir', 'comunicados.enviar', 'disciplina.gerir', 'anos_lectivos.gerir', 'desempenho.avaliar'];
        // Directores Adjuntos Pedagógicos de um ciclo: o mesmo trabalho, limitado às classes do ciclo
        // (AmbitoPedagogico); sem a configuração e as estatísticas da escola inteira (anos lectivos, disciplinas, mapas oficiais).
        $adjuntoCiclo = [...array_values(array_diff($adjuntoPedagogico, ['anos_lectivos.gerir', 'disciplinas.gerir', 'estatisticas.ver'])), 'actividades.ver', 'biblioteca.consultar'];
        // Delegado de Disciplina (geral ou de um ciclo): professores, horários, provas e resultados da disciplina.
        $delegado = [...$equipa, ...$comIa, 'ia.planificar', 'ia.analisar',
            'professores.ver', 'turmas.ver', 'horarios.ver', 'planificacoes.ver', 'planificacoes.gerir', 'pautas.ver', 'faltas.ver', 'avaliacoes.monitorar',
            'exames.ver', 'pedagogico.orientar', 'reunioes.gerir', 'relatorios.pedagogicos', 'relatorios.exportar', 'desempenho.avaliar', 'avaliacoes.calendario'];
        $descricaoDelegado = 'Professor que dirige o Grupo de Disciplina: dirige os professores da disciplina, coordena os planos analíticos e a planificação das aulas, assiste e garante a assistência mútua às aulas, coordena a elaboração e a realização das avaliações e provas, acompanha os horários e as estatísticas da disciplina e avalia trimestralmente o desempenho dos professores do grupo.';
        $descricaoAdjuntoPedagogico = 'Coadjuva o Director na direcção das actividades pedagógicas: garante a implementação dos currículos, orienta e controla a formação de turmas e os horários, distribui professores e tutores, monitora o processo de ensino-aprendizagem, avalia o desempenho dos professores e promove jornadas pedagógicas e olimpíadas internas.';

        return [
            // A. Administração e segurança do sistema
            Perfil::ADMINISTRADOR => ['nome' => 'Administrador', 'grupo' => $grupo[0], 'nivel' => 'plataforma', 'permissoes' => ['*', ...$funcoesPessoais],
                'descricao' => 'Administração geral: regista e configura as escolas e as redes de escolas, gere os tipos de utilizador, as permissões e as contas de administração.',
                'restricoes' => 'Não altera notas, faltas ou processos académicos de uma escola sem autorização excepcional e auditada.'],
            'admin_ti' => ['nome' => 'Administrador de TI da Escola', 'descricao' => 'Gere as contas, os perfis, as configurações técnicas, as integrações e as cópias de segurança da escola.', 'grupo' => $grupo[0], 'nivel' => 'escola', 'permissoes' => [...$equipa, 'documentos_partilhados.gerir',
                ...$gestaoDeAcessos, ...$configuracaoEscolar, 'turmas.ver', 'turmas.gerir', 'plataforma.notificacoes', 'plataforma.backups',
                'plataforma.integracoes', 'sessoes.gerir', 'relatorios.administrativos', 'estatisticas.ver'],
                'restricoes' => 'Não aprova resultados académicos, não altera classificações nem toma decisões pedagógicas.'],

            // Administradores de cada rede e escola (criados automaticamente com a entidade).
            'rede_admin' => ['nome' => 'Administrador da Rede de Escolas', 'grupo' => $grupo[1], 'nivel' => 'rede', 'permissoes' => ['ia.analisar', 'financas.ver', 'financas.configurar', 'contabilidade.ver',
                ...$gestaoDeAcessos, ...$supervisaoComum, ...$configuracaoEscolar, 'estrutura.gerir', 'comunicados.enviar'],
                'descricao' => 'Regista e configura as escolas da rede e gere os respectivos utilizadores.'],
            'escola_admin' => ['nome' => 'Administrador da Escola', 'grupo' => $grupo[1], 'nivel' => 'escola', 'permissoes' => ['*', ...$funcoesPessoais],
                'descricao' => 'Gestão completa da escola: configurações próprias, utilizadores, perfis e dados escolares.'],

            // B. Direcção da Escola
            'director_escola' => ['nome' => 'Director da Escola', 'descricao' => 'Assegura a implementação dos programas de ensino; zela pela organização, direcção e controlo da escola; dirige o Colectivo de Direcção e o Conselho Pedagógico; representa a escola e estabelece parcerias; garante a gestão racional dos recursos humanos, materiais e financeiros; promove um ambiente democrático, participativo e seguro e a premiação dos melhores alunos e funcionários.', 'grupo' => $grupo[2], 'nivel' => 'escola', 'permissoes' => ['planificacoes.ver', 'planificacoes.supervisionar', 'calendario.gerir', 'galeria.gerir', 'tarefas_internas.gerir', 'transporte.ver', 'actividades.gerir', ...$equipa, ...$comIa, 'ia.analisar', 'documentos_partilhados.gerir', 'contabilidade.ver', 'correspondencia.despachar', 'agenda.gerir', 'comunicacao.sms', 'comunicacao.whatsapp', 'rh.assiduidade', 'exames.ver',
                'estatisticas.ver', 'alunos.ver', 'professores.ver', 'funcionarios.ver', 'turmas.ver', 'matriculas.ver', 'matriculas.aprovar',
                'transferencias.aprovar', 'documentos.aprovar', 'pautas.ver', 'pautas.aprovar', 'faltas.ver', 'horarios.ver', 'horarios.aprovar',
                'planos.aprovar', 'relatorios.pedagogicos', 'relatorios.administrativos', 'relatorios.financeiros', 'relatorios.exportar',
                'reunioes.gerir', 'decisoes.registar', 'comunicados.enviar', 'actividades.gerir', 'pedagogico.supervisionar', 'auditoria.ver', 'financas.ver',
                'disciplina.gerir', 'admissoes.gerir', 'desempenho.avaliar', 'desempenho.homologar', 'reunioes.participar', 'funcionarios.ver', 'processos_individuais.ver']],
            'director_adjunto_pedagogico' => ['nome' => 'Director Adjunto Pedagógico', 'descricao' => $descricaoAdjuntoPedagogico, 'grupo' => $grupo[2], 'nivel' => 'escola', 'permissoes' => $adjuntoPedagogico],
            'director_adjunto_pedagogico_1ciclo' => ['nome' => 'Director Adjunto Pedagógico do I Ciclo', 'descricao' => $descricaoAdjuntoPedagogico.' Responde pelas classes do I Ciclo: vê tudo do ciclo (classes, turmas, alunos, professores, horários, planificação, provas, actividades e resultados).', 'grupo' => $grupo[2], 'nivel' => 'escola', 'permissoes' => $adjuntoCiclo,
                'restricoes' => 'Limitado às classes do I Ciclo.'],
            'director_adjunto_pedagogico_2ciclo' => ['nome' => 'Director Adjunto Pedagógico do II Ciclo', 'descricao' => $descricaoAdjuntoPedagogico.' Responde pelas classes do II Ciclo: vê tudo do ciclo (classes, turmas, alunos, professores, horários, planificação, provas, actividades e resultados).', 'grupo' => $grupo[2], 'nivel' => 'escola', 'permissoes' => $adjuntoCiclo,
                'restricoes' => 'Limitado às classes do II Ciclo.'],
            'director_adjunto_internato' => ['nome' => 'Director Adjunto de Internato', 'grupo' => $grupo[2], 'nivel' => 'escola', 'permissoes' => [
                ...$equipa, ...$comIa, 'internato.gerir', 'portaria.gerir', 'stock.gerir', 'instalacoes.gerir', 'tarefas_internas.gerir', 'agenda.gerir',
                'refeitorio.ver', 'alunos.ver', 'turmas.ver', 'horarios.ver', 'faltas.ver', 'funcionarios.ver', 'comportamento.registar', 'saude.gerir', 'reunioes.participar', 'decisoes.registar'],
                'descricao' => 'Dirige e controla o funcionamento do internato: assegura o cumprimento do horário de actividades e da produção escolar, garante os kits de primeiros socorros e de higiene, controla as entradas e saídas dos alunos, supervisiona diariamente as instalações e planifica e controla as tarefas dos funcionários do internato.',
                'restricoes' => 'Acede à saúde dos alunos internos para os primeiros socorros; não altera notas nem processos académicos.'],
            'membro_colectivo_direccao' => ['nome' => 'Membro do Colectivo de Direcção', 'grupo' => $grupo[2], 'nivel' => 'escola', 'permissoes' => [
                ...$comunidade, 'documentos_partilhados.usar', 'agenda.ver', 'reunioes.participar', 'decisoes.registar', 'planos.aprovar', 'estatisticas.ver',
                'financas.ver', 'relatorios.pedagogicos', 'relatorios.administrativos', 'relatorios.financeiros', 'funcionarios.ver', 'rh.recrutamento'],
                'descricao' => 'Órgão que analisa e aprova as matérias da direcção da escola (Director, Directores Adjuntos Pedagógicos, Director Adjunto de Internato e Chefe da Secretaria): promove a melhoria das condições de aprendizagem e de trabalho, aprecia e aprova o plano anual de actividades e o orçamento, propõe a admissão de pessoal e assegura o cumprimento das tarefas de cada órgão.',
                'restricoes' => 'Atribuído em acumulação com o perfil próprio de cada membro.'],
            'director_adjunto_administrativo' => ['nome' => 'Director Adjunto Administrativo', 'descricao' => 'Gere os recursos materiais e financeiros: instalações, património, armazém, tesouraria, transporte e refeitório.', 'grupo' => $grupo[2], 'nivel' => 'escola', 'permissoes' => ['transporte.gerir', 'refeitorio.gerir', 'tarefas_internas.gerir', ...$equipa, ...$comIa, 'financas.gerir', 'tesouraria.gerir', 'stock.gerir', 'contabilidade.ver', 'rh.assiduidade', 'correspondencia.despachar', 'portaria.gerir',
                'estatisticas.ver', 'funcionarios.ver', 'professores.ver', 'instalacoes.gerir', 'salas.gerir', 'inventario.gerir',
                'materiais.pedidos', 'financas.ver', 'relatorios.administrativos', 'relatorios.exportar']],
            'director_adjunto' => ['nome' => 'Director Adjunto (cargo adicional de Direcção)', 'descricao' => 'Apoia a direcção nas áreas que lhe forem delegadas, com acesso de consulta às informações académicas e administrativas.', 'grupo' => $grupo[2], 'nivel' => 'escola', 'permissoes' => ['planificacoes.ver', 'planificacoes.supervisionar', ...$equipa, ...$comIa,
                'estatisticas.ver', 'alunos.ver', 'turmas.ver', 'pautas.ver', 'relatorios.pedagogicos', 'relatorios.administrativos',
                'decisoes.registar', 'reunioes.participar', 'comunicados.enviar']],

            // C. Secretaria
            'chefe_secretaria' => ['nome' => 'Chefe da Secretaria', 'descricao' => 'Assegura a organização dos processos dos alunos e dos funcionários; gere a conta bancária da escola; prepara e executa o projecto de orçamento; orienta o funcionamento da cantina; zela pela manutenção das instalações; tem à sua guarda o carimbo e o selo da escola; garante a aquisição de materiais para os alunos com Necessidades Educativas Especiais.', 'grupo' => $grupo[3], 'nivel' => 'escola', 'permissoes' => ['tarefas_internas.gerir', 'galeria.gerir', 'transporte.ver', ...$equipa, ...$comIa, 'documentos_partilhados.gerir', 'portaria.gerir', 'financas.receber', 'financas.ver', 'comunicacao.sms', 'comunicacao.whatsapp', 'funcionarios.ver',
                'estatisticas.ver', 'alunos.ver', 'alunos.gerir', 'encarregados.gerir', 'matriculas.ver', 'matriculas.gerir', 'transferencias.gerir',
                'documentos.emitir', 'documentos.aprovar', 'arquivo.gerir', 'correspondencia.gerir', 'professores.ver', 'professores.gerir',
                'admissoes.gerir', 'dados.importar_exportar', 'tesouraria.gerir', 'contabilidade.ver', 'instalacoes.gerir', 'materiais.pedidos',
                'refeitorio.gerir', 'cantina.gerir', 'rh.assiduidade', 'reunioes.participar', 'decisoes.registar',
                'turmas.ver', 'horarios.ver', 'horarios.gerir', 'pautas.ver',
                'faltas.ver', 'funcionarios.gerir', 'relatorios.pedagogicos', 'relatorios.administrativos', 'relatorios.exportar', 'pedagogico.supervisionar',
                'processos_individuais.ver', 'processos_individuais.gerir']],
            'funcionario_secretaria' => ['nome' => 'Funcionário da Secretaria', 'descricao' => 'Apoio técnico-administrativo da Secretaria da Escola: organiza e conserva os registos e arquivos, atende a comunidade escolar, recebe e envia a correspondência, regista a assiduidade dos funcionários e zela pela segurança e limpeza das instalações.', 'grupo' => $grupo[3], 'nivel' => 'escola', 'permissoes' => [...$equipa, 'ia.redigir', 'portaria.gerir', 'financas.receber',
                'alunos.ver', 'alunos.gerir', 'encarregados.gerir', 'matriculas.ver', 'matriculas.gerir', 'transferencias.gerir',
                'documentos.emitir', 'correspondencia.gerir', 'turmas.ver', 'arquivo.gerir', 'funcionarios.ver', 'rh.assiduidade', 'instalacoes.gerir',
                'processos_individuais.ver', 'processos_individuais.gerir'],
                'restricoes' => 'A aprovação final de documentos fica reservada ao Chefe da Secretaria ou à Direcção.'],
            'responsavel_matriculas' => ['nome' => 'Responsável pelas Matrículas e Admissões', 'descricao' => 'Conduz os processos de admissão e de matrícula dos alunos.', 'grupo' => $grupo[3], 'nivel' => 'escola', 'permissoes' => [...$equipa,
                'admissoes.gerir', 'alunos.ver', 'alunos.gerir', 'matriculas.ver', 'matriculas.gerir', 'turmas.ver', 'relatorios.administrativos']],
            'responsavel_arquivo' => ['nome' => 'Responsável pelo Arquivo', 'descricao' => 'Organiza o arquivo corrente e histórico e os documentos da escola.', 'grupo' => $grupo[3], 'nivel' => 'escola', 'permissoes' => [...$equipa, 'documentos_partilhados.gerir', 'correspondencia.gerir',
                'processos_individuais.ver', 'processos_individuais.gerir',
                'alunos.ver', 'arquivo.gerir', 'documentos.emitir']],

            // D. Área Pedagógica
            'coordenador_pedagogico' => ['nome' => 'Coordenador Pedagógico', 'descricao' => 'Acompanha o trabalho pedagógico das turmas e dos professores, as planificações e as medidas de recuperação.', 'grupo' => $grupo[4], 'nivel' => 'escola', 'permissoes' => ['planificacoes.supervisionar', 'planificacoes.gerir', 'actividades.gerir', ...$equipa, ...$comIa, 'ia.analisar', 'ia.planificar', 'agenda.gerir',
                'professores.ver', 'turmas.ver', 'planificacoes.ver', 'pedagogico.supervisionar', 'pedagogico.orientar', 'pautas.ver',
                'avaliacoes.monitorar', 'actividades.gerir', 'relatorios.pedagogicos']],
            'delegado_disciplina' => ['nome' => 'Delegado de Disciplina', 'descricao' => $descricaoDelegado, 'grupo' => $grupo[4], 'nivel' => 'escola', 'permissoes' => $delegado,
                'restricoes' => 'Limitado à sua disciplina (e ao nível de ensino indicado na função).'],
            'delegado_disciplina_1ciclo' => ['nome' => 'Delegado de Disciplina do I Ciclo', 'descricao' => $descricaoDelegado.' Responde pela disciplina nas classes do I Ciclo.', 'grupo' => $grupo[4], 'nivel' => 'escola', 'permissoes' => $delegado,
                'restricoes' => 'Limitado à sua disciplina nas classes do I Ciclo.'],
            'delegado_disciplina_2ciclo' => ['nome' => 'Delegado de Disciplina do II Ciclo', 'descricao' => $descricaoDelegado.' Responde pela disciplina nas classes do II Ciclo.', 'grupo' => $grupo[4], 'nivel' => 'escola', 'permissoes' => $delegado,
                'restricoes' => 'Limitado à sua disciplina nas classes do II Ciclo.'],
            'director_classe' => ['nome' => 'Director de Turma', 'descricao' => 'Professor designado pelo Director da Escola, sob proposta do Director Adjunto Pedagógico: transmite e faz aplicar as orientações superiores, estrutura a turma, realiza reuniões de turma semanais, acompanha o comportamento e o desempenho dos alunos, comunica os casos disciplinares, promove actividades co-curriculares e distingue os alunos com aproveitamento exemplar.', 'grupo' => $grupo[4], 'nivel' => 'escola', 'permissoes' => ['planificacoes.ver', ...$equipa, ...$comIa, 'ia.analisar', 'comunicacao.sms', 'comunicacao.whatsapp',
                'alunos.ver', 'professores.ver', 'turmas.ver', 'horarios.ver', 'pautas.ver', 'faltas.ver', 'comportamento.registar',
                'pedagogico.orientar', 'reunioes.gerir', 'comunicados.enviar', 'relatorios.pedagogicos', 'actividades.gerir',
                'matriculas.ver', 'exames.ver', 'biblioteca.consultar'],
                'restricoes' => 'Limitado à sua turma: alunos, disciplinas, professores, horários, notas, faltas e comportamento.'],
            'professor' => ['nome' => 'Professor', 'descricao' => 'Docente que lecciona uma disciplina por turma: prepara e planifica as aulas, realiza e avalia rigorosamente as actividades lectivas (aulas, tarefas, testes, presenças e notas) e contribui para a formação integral do aluno, com apoio da IA na planificação.', 'grupo' => $grupo[4], 'nivel' => 'escola', 'permissoes' => [...$equipa, ...$comIa, 'ia.planificar', 'ia.analisar',
                'aulas.leccionar', 'avaliacoes.criar', 'notas.lancar', 'planificacoes.ver', 'comportamento.registar'],
                'restricoes' => 'Não lança notas em disciplinas que não lecciona, não vê turmas não atribuídas e não aprova os seus próprios resultados. Consulta (não carrega) os programas de ensino e os planos analíticos e quinzenais.'],
            'professor_substituto' => ['nome' => 'Professor Substituto', 'descricao' => 'Lecciona durante o período da substituição, com acesso às aulas e às planificações.', 'grupo' => $grupo[4], 'nivel' => 'escola', 'permissoes' => [...$equipa, 'ia.planificar', 'ia.redigir',
                'aulas.leccionar', 'planificacoes.ver'],
                'restricoes' => 'Acesso limitado ao período da substituição.'],
            'membro_conselho_pedagogico' => ['nome' => 'Membro do Conselho Pedagógico', 'descricao' => 'Órgão de apoio técnico, científico e metodológico da Direcção (Director, Director Adjunto Pedagógico, Delegados de Disciplina, Coordenadores de Classe e Gestor do CAA): organiza os conselhos de avaliação trimestrais, garante e controla a aplicação dos programas de ensino, promove estudos pedagógicos, coordena a produção e o uso de materiais didácticos e garante a formação em exercício dos professores.', 'grupo' => $grupo[4], 'nivel' => 'escola', 'permissoes' => ['planificacoes.supervisionar', ...$comunidade, 'documentos_partilhados.usar', 'agenda.ver',
                'pautas.ver', 'planificacoes.ver', 'reunioes.participar', 'relatorios.pedagogicos', 'turmas.ver', 'pedagogico.orientar', 'avaliacoes.monitorar',
                'documentos_partilhados.usar', 'decisoes.registar'],
                'restricoes' => 'Atribuído em acumulação com o perfil próprio de cada membro.'],
            'membro_grupo_disciplina' => ['nome' => 'Membro do Grupo de Disciplina', 'descricao' => 'Participa no grupo de disciplina e consulta as planificações e os resultados.', 'grupo' => $grupo[4], 'nivel' => 'escola', 'permissoes' => [...$comunidade, 'documentos_partilhados.usar', 'agenda.ver',
                'planificacoes.ver', 'pautas.ver', 'reunioes.participar']],
            'coordenador_ciclo' => ['nome' => 'Coordenador de Ciclo', 'descricao' => 'Coadjuva o Director Adjunto Pedagógico do respectivo ciclo: acompanha as turmas do ciclo, o aproveitamento, a assiduidade, os horários, a planificação e as medidas pedagógicas.', 'grupo' => $grupo[4], 'nivel' => 'escola', 'permissoes' => ['planificacoes.ver', 'planificacoes.gerir', ...$equipa, ...$comIa, 'ia.analisar',
                'turmas.ver', 'professores.ver', 'pautas.ver', 'faltas.ver', 'avaliacoes.monitorar', 'pedagogico.orientar',
                'relatorios.pedagogicos', 'relatorios.exportar', 'alunos.ver', 'matriculas.ver', 'horarios.ver', 'exames.ver',
                'actividades.ver', 'reunioes.gerir', 'comunicados.enviar', 'agenda.gerir'],
                'restricoes' => 'Limitado às classes do seu ciclo.'],

            'coordenador_classe' => ['nome' => 'Coordenador de Classe', 'grupo' => $grupo[4], 'nivel' => 'escola', 'permissoes' => ['planificacoes.gerir', ...$equipa, ...$comIa, 'ia.analisar',
                'turmas.ver', 'alunos.ver', 'professores.ver', 'horarios.ver', 'pautas.ver', 'faltas.ver', 'planificacoes.ver', 'avaliacoes.monitorar',
                'pedagogico.orientar', 'reunioes.gerir', 'actividades.gerir', 'agenda.gerir', 'comunicados.enviar', 'relatorios.pedagogicos', 'relatorios.exportar',
                'matriculas.ver', 'exames.ver', 'biblioteca.consultar'],
                'restricoes' => 'Limitado à sua classe: professores, turmas, alunos, horários, notas e restantes dados da classe.',
                'descricao' => 'Professor que apoia o Director Adjunto Pedagógico na organização de uma classe: planifica as actividades da classe, coordena os Directores de Turma (com quem reúne mensalmente), assiste às aulas das turmas da classe, toma medidas para elevar a qualidade do ensino e elabora relatórios trimestrais e anuais.'],
            'gestor_caa' => ['nome' => 'Gestor do Centro de Apoio à Aprendizagem (CAA)', 'grupo' => $grupo[4], 'nivel' => 'escola', 'permissoes' => [...$equipa, ...$comIa, 'caa.gerir',
                'documentos_partilhados.gerir', 'agenda.gerir', 'calendario.ver', 'alunos.ver', 'turmas.ver', 'pautas.ver', 'avaliacoes.monitorar', 'exames.ver',
                'comunicados.enviar', 'comunicacao.sms', 'relatorios.pedagogicos'],
                'descricao' => 'Gere o espaço de apoio ao Ensino à Distância: realiza encontros de orientação e distribui os módulos, coordena as acções de superação das dificuldades dos alunos, divulga os calendários de estudo e as tutorias, controla a realização das avaliações e entrega os resultados aos alunos.'],

            // E. Avaliação e Exames
            'responsavel_avaliacoes' => ['nome' => 'Responsável pelas Avaliações', 'descricao' => 'Gere o calendário e o acompanhamento das avaliações e dos exames.', 'grupo' => $grupo[5], 'nivel' => 'escola', 'permissoes' => [...$equipa, ...$comIa, 'ia.analisar', 'agenda.gerir',
                'avaliacoes.calendario', 'avaliacoes.monitorar', 'exames.ver', 'exames.gerir', 'pautas.ver', 'turmas.ver', 'relatorios.pedagogicos', 'relatorios.exportar']],
            'coordenador_exames' => ['nome' => 'Coordenador de Exames', 'descricao' => 'Organiza os exames: calendário, salas, vigilantes, inscrições e lançamento das notas.', 'grupo' => $grupo[5], 'nivel' => 'escola', 'permissoes' => [...$equipa, 'ia.redigir',
                'exames.ver', 'exames.gerir', 'turmas.ver', 'alunos.ver', 'pautas.ver', 'relatorios.exportar']],
            'vigilante_exames' => ['nome' => 'Vigilante de Exames', 'descricao' => 'Vigia os exames que lhe são atribuídos e regista as presenças e as ocorrências.', 'grupo' => $grupo[5], 'nivel' => 'escola', 'permissoes' => [...$comunidade, 'exames.ver', 'agenda.ver', 'rh.pedidos', 'exames.vigiar'],
                'restricoes' => 'Não pode alterar notas.'],
            'validador_resultados' => ['nome' => 'Validador de Resultados', 'descricao' => 'Verifica, valida e aprova os resultados e as pautas.', 'grupo' => $grupo[5], 'nivel' => 'escola', 'permissoes' => [...$equipa, 'ia.analisar',
                'pautas.ver', 'pautas.validar', 'pautas.aprovar', 'turmas.ver', 'auditoria.ver', 'relatorios.pedagogicos']],

            // F. Alunos e Representação da Turma
            'aluno' => ['nome' => 'Aluno', 'descricao' => 'Matriculado na escola: dedica-se ao estudo e acompanha as suas aulas, tarefas, testes, notas, faltas, horário, exames e propinas, com apoio da IA ao estudo; respeita os símbolos nacionais, conserva o mobiliário e as infra-estruturas, mantém boa conduta, usa correctamente o uniforme e apresenta-se pontualmente.', 'grupo' => $grupo[6], 'nivel' => 'escola', 'permissoes' => [...$comunidade, 'ia.aprender', 'biblioteca.consultar', 'documentos_partilhados.usar', 'agenda.ver', 'portal.aluno', 'tarefas.submeter', 'documentos.solicitar'],
                'restricoes' => 'Apenas pode consultar os seus próprios dados.'],
            'chefe_turma' => ['nome' => 'Chefe de Turma', 'descricao' => 'Aluno eleito por voto secreto pelos colegas, com mandato de um ano lectivo: representa a turma, transmite o Regulamento Interno e as orientações superiores, leva as preocupações da turma à direcção, coordena actividades nos círculos de interesse e organiza a turma na ocupação dos tempos livres.', 'grupo' => $grupo[6], 'nivel' => 'escola', 'permissoes' => [...$comunidade, 'agenda.ver', 'documentos_partilhados.usar', 'turma.representar', 'reunioes.participar'],
                'restricoes' => 'Não consulta notas privadas dos colegas, não edita faltas nem altera dados académicos.'],
            'chefe_grupo' => ['nome' => 'Chefe de Grupo', 'descricao' => 'Coordena o grupo de trabalho de alunos.', 'grupo' => $grupo[6], 'nivel' => 'escola', 'permissoes' => [...$comunidade, 'agenda.ver', 'documentos_partilhados.usar', 'turma.representar']],

            // G. Pais e Encarregados de Educação
            'encarregado' => ['nome' => 'Encarregado de Educação', 'descricao' => 'Pai, parente ou tutor responsável pela formação sócio-cultural do aluno: acompanha a vida escolar do educando (notas, faltas, tarefas, horário, exames, propinas e comunicações), participa nas reuniões da escola, encoraja a participação do educando, responde pelos seus actos e incentiva o uso da biblioteca escolar.', 'grupo' => $grupo[7], 'nivel' => 'escola', 'permissoes' => [...$comunidade, 'ia.aprender', 'agenda.ver', 'documentos_partilhados.usar', 'portal.encarregado', 'documentos.solicitar', 'reunioes.participar', 'biblioteca.consultar'],
                'restricoes' => 'Apenas pode consultar os educandos sob sua responsabilidade.'],
            'representante_pais' => ['nome' => 'Representante dos Pais/Encarregados', 'descricao' => 'Representa os pais e encarregados nas reuniões e órgãos da escola.', 'grupo' => $grupo[7], 'nivel' => 'escola', 'permissoes' => [...$comunidade, 'agenda.ver', 'documentos_partilhados.usar', 'reunioes.participar'],
                'restricoes' => 'Não consulta notas, faltas ou processos individuais de outros alunos.'],
            'membro_comissao_pais' => ['nome' => 'Membro da Comissão de Pais', 'descricao' => 'Participa na comissão de pais e encarregados.', 'grupo' => $grupo[7], 'nivel' => 'escola', 'permissoes' => [...$comunidade, 'agenda.ver', 'documentos_partilhados.usar', 'reunioes.participar']],

            // H. Conselho da Escola e Órgãos Consultivos
            'presidente_conselho_escola' => ['nome' => 'Presidente do Conselho da Escola', 'descricao' => 'Preside ao conselho da escola, convoca as reuniões e acompanha os resultados e as contas.', 'grupo' => $grupo[8], 'nivel' => 'escola', 'permissoes' => [...$comunidade, 'agenda.ver', 'documentos_partilhados.usar', 'financas.ver', 'ia.redigir',
                'reunioes.gerir', 'reunioes.participar', 'decisoes.registar', 'estatisticas.ver', 'relatorios.pedagogicos', 'relatorios.administrativos', 'relatorios.exportar']],
            'membro_conselho_escola' => ['nome' => 'Membro do Conselho da Escola', 'descricao' => 'Participa nas reuniões e decisões do conselho da escola.', 'grupo' => $grupo[8], 'nivel' => 'escola', 'permissoes' => [...$comunidade, 'agenda.ver', 'documentos_partilhados.usar', 'reunioes.participar']],
            'membro_assembleia_geral' => ['nome' => 'Membro da Assembleia Geral', 'descricao' => 'Participa na assembleia geral da escola.', 'grupo' => $grupo[8], 'nivel' => 'escola', 'permissoes' => [...$comunidade, 'agenda.ver', 'documentos_partilhados.usar', 'reunioes.participar']],
            'membro_assembleia_professores' => ['nome' => 'Membro da Assembleia de Professores', 'descricao' => 'Participa na assembleia de professores.', 'grupo' => $grupo[8], 'nivel' => 'escola', 'permissoes' => [...$comunidade, 'agenda.ver', 'documentos_partilhados.usar', 'reunioes.participar', 'relatorios.pedagogicos']],

            // I. Serviços Escolares
            'bibliotecario' => ['nome' => 'Bibliotecário / Responsável pela Biblioteca', 'descricao' => 'Gere a biblioteca: catálogo, empréstimos, devoluções e reservas.', 'grupo' => $grupo[9], 'nivel' => 'escola', 'permissoes' => ['biblioteca.consultar', 'actividades.ver', 'comunicados.enviar', ...$equipa, 'ia.redigir', 'biblioteca.gerir', 'alunos.ver', 'funcionarios.ver']],
            'responsavel_laboratorio' => ['nome' => 'Responsável pelo Laboratório', 'descricao' => 'Gere o laboratório, os equipamentos e os materiais de consumo.', 'grupo' => $grupo[9], 'nivel' => 'escola', 'permissoes' => [...$equipa, 'stock.gerir', 'laboratorio.gerir', 'professores.ver', 'horarios.ver']],
            'responsavel_patrimonio' => ['nome' => 'Responsável pelo Património', 'descricao' => 'Gere o inventário e o património da escola e o armazém de materiais.', 'grupo' => $grupo[9], 'nivel' => 'escola', 'permissoes' => [...$equipa, 'stock.gerir', 'ia.redigir', 'inventario.gerir', 'relatorios.administrativos']],
            'responsavel_cantina' => ['nome' => 'Responsável pela Cantina', 'descricao' => 'Gere o refeitório: ementas, refeições servidas e produtos em armazém.', 'grupo' => $grupo[9], 'nivel' => 'escola', 'permissoes' => ['refeitorio.gerir', ...$equipa, 'stock.gerir', 'cantina.gerir']],
            'responsavel_saude' => ['nome' => 'Responsável pela Saúde Escolar', 'descricao' => 'Regista e acompanha as ocorrências de saúde dos alunos (informação confidencial).', 'grupo' => $grupo[9], 'nivel' => 'escola', 'permissoes' => [...$equipa, 'saude.gerir'],
                'restricoes' => 'As informações de saúde são confidenciais e nunca acessíveis de forma generalizada.'],
            'responsavel_disciplinar' => ['nome' => 'Responsável Disciplinar', 'descricao' => 'Acompanha o comportamento dos alunos e os processos disciplinares.', 'grupo' => $grupo[9], 'nivel' => 'escola', 'permissoes' => [...$equipa, 'ia.redigir', 'disciplina.gerir', 'comportamento.registar', 'alunos.ver']],

            // K. Finanças e Recursos Humanos
            'tesoureiro' => ['nome' => 'Tesoureiro / Responsável Financeiro', 'descricao' => 'Gere as propinas, os pagamentos e os recibos, a caixa e o banco da escola.', 'grupo' => $grupo[11], 'nivel' => 'escola', 'permissoes' => [
                ...$equipa, 'financas.ver', 'financas.gerir', 'financas.receber', 'financas.configurar', 'tesouraria.gerir', 'contabilidade.ver', 'relatorios.financeiros',
                'alunos.ver', 'ia.redigir', 'comunicacao.sms']],
            'contabilista' => ['nome' => 'Contabilista', 'descricao' => 'Mantém a contabilidade da escola: plano de contas, lançamentos, balancete e resultados.', 'grupo' => $grupo[11], 'nivel' => 'escola', 'permissoes' => ['relatorios.administrativos', 'relatorios.exportar', 'inventario.gerir', 'ia.redigir',
                ...$equipa, 'contabilidade.ver', 'contabilidade.gerir', 'financas.ver', 'tesouraria.gerir', 'relatorios.financeiros']],
            'tecnico_rh' => ['nome' => 'Técnico de Recursos Humanos', 'descricao' => 'Gere os funcionários: contratação, faltas, férias, dispensas, licenças e processamento dos salários.', 'grupo' => $grupo[11], 'nivel' => 'escola', 'permissoes' => [
                ...$equipa, 'funcionarios.ver', 'funcionarios.gerir', 'rh.recrutamento', 'rh.assiduidade', 'rh.salarios', 'ia.redigir', 'comunicacao.sms']],
            'recepcionista' => ['nome' => 'Recepcionista', 'grupo' => $grupo[3], 'nivel' => 'escola', 'permissoes' => [
                ...$equipa, 'portaria.gerir', 'correspondencia.gerir', 'alunos.ver', 'professores.ver', 'funcionarios.ver', 'turmas.ver', 'horarios.ver',
                'comunicados.enviar', 'ia.redigir'],
                'descricao' => 'Atende o público e os encarregados, regista visitas e correspondência e encaminha os pedidos.',
                'restricoes' => 'Não altera dados académicos nem processos individuais dos alunos.'],
            'responsavel_transporte' => ['nome' => 'Gestor de Transportes', 'descricao' => 'Gere as viaturas, as rotas, os motoristas e os alunos inscritos no transporte escolar.', 'grupo' => $grupo[9], 'nivel' => 'escola', 'permissoes' => [
                ...$equipa, 'transporte.ver', 'transporte.gerir', 'alunos.ver', 'turmas.ver', 'comunicados.enviar', 'comunicacao.sms']],
            'motorista' => ['nome' => 'Motorista', 'descricao' => 'Conduz a viatura da rota atribuída e consulta as rotas e os alunos transportados.', 'grupo' => $grupo[9], 'nivel' => 'escola', 'permissoes' => ['transporte.ver', 'agenda.ver', 'calendario.ver', 'rh.pedidos', 'tarefas_internas.usar', 'refeitorio.ver']],
            'coordenador_actividades' => ['nome' => 'Coordenador de Actividades Extracurriculares', 'descricao' => 'Planeia e acompanha as actividades extracurriculares, os participantes e a galeria de fotografias.', 'grupo' => $grupo[4], 'nivel' => 'escola', 'permissoes' => [
                ...$equipa, 'actividades.gerir', 'galeria.gerir', 'agenda.gerir', 'alunos.ver', 'turmas.ver', 'comunicados.enviar', 'ia.redigir']],
            'porteiro' => ['nome' => 'Porteiro / Segurança', 'descricao' => 'Controla as entradas e saídas de pessoas na escola e regista os visitantes.', 'grupo' => $grupo[9], 'nivel' => 'escola', 'permissoes' => [...$comunidade, 'transporte.ver', 'portaria.gerir', 'agenda.ver', 'rh.pedidos']],

            // J. Supervisão da Rede
            'supervisor_rede' => ['nome' => 'Supervisor Pedagógico da Rede', 'descricao' => 'Acompanha o funcionamento pedagógico das escolas da rede e regista as visitas de supervisão.', 'grupo' => $grupo[10], 'nivel' => 'rede', 'permissoes' => $supervisaoComum,
                'restricoes' => 'Consulta e orienta: não altera dados das escolas.'],
        ];
    }

    /**
     * Permissões por omissão de um perfil do sistema (usadas ao criá-lo e ao repor os valores
     * iniciais). O Administrador recebe também as permissões criadas pela administração.
     *
     * @return list<string>
     */
    public static function permissoesPadrao(string $slug): array
    {
        $definicao = self::perfis()[$slug] ?? null;

        if ($definicao === null) {
            return [];
        }

        $chaves = self::resolverPermissoes($definicao['permissoes'], $definicao['nivel']);

        if ($slug === Perfil::ADMINISTRADOR) {
            $chaves = [...$chaves, ...Permissao::query()->where('sistema', false)->pluck('chave')->all()];
        }

        return array_values(array_unique($chaves));
    }

    /**
     * Resolve a lista de permissões de um perfil (com "*" e exclusões) para o seu nível.
     *
     * @param  list<string>  $definicao
     * @return list<string>
     */
    public static function resolverPermissoes(array $definicao, string $nivel): array
    {
        $aplicaveis = array_keys(array_filter(self::permissoes(), fn (array $permissao) => $nivel === 'plataforma' || in_array($nivel, $permissao['niveis'], true)));
        $excluidas = array_map(fn (string $chave) => substr($chave, 1), array_filter($definicao, fn (string $chave) => str_starts_with($chave, '-')));
        $incluidas = in_array('*', $definicao, true)
            ? $aplicaveis
            : array_filter($definicao, fn (string $chave) => ! str_starts_with($chave, '-'));

        return array_values(array_intersect(array_diff($incluidas, $excluidas), $aplicaveis));
    }
}
