import { createRouter, createWebHistory } from 'vue-router';
import { t } from './i18n';
import { auth } from './stores/auth';
import { progresso } from './stores/progress';
import { notify } from './stores/toast';

const PEDAGOGICO = ['aulas.leccionar', 'portal.aluno', 'portal.encarregado'];
const AREA_ALUNO = ['portal.aluno', 'portal.encarregado'];
const PLANIFICACAO = ['planificacoes.ver', 'planificacoes.supervisionar', 'aulas.leccionar'];

/**
 * meta.permissoes: basta uma das permissões. meta.escola: exige uma escola em contexto
 * (a do utilizador, ou a seleccionada pela plataforma ou por uma rede).
 */
const routes = [
    { path: '/', name: 'home', component: () => import('./pages/Home.vue'), meta: { publica: true } },
    { path: '/login', name: 'login', component: () => import('./pages/Login.vue'), meta: { guest: true } },
    { path: '/verificar/:codigo?', name: 'verificar', component: () => import('./pages/publico/VerificarDocumento.vue'), meta: { publica: true } },
    { path: '/inscricao/acompanhar/:codigo', name: 'acompanhar-inscricao', component: () => import('./pages/publico/AcompanharInscricao.vue'), meta: { publica: true } },
    { path: '/inscricao/:escola', name: 'inscricao', component: () => import('./pages/publico/Inscricao.vue'), meta: { publica: true } },
    {
        path: '/',
        component: () => import('./layouts/AppLayout.vue'),
        children: [
            { path: 'painel', name: 'dashboard', component: () => import('./pages/Dashboard.vue') },
            { path: 'documentacao', name: 'documentacao', component: () => import('./pages/Documentacao.vue') },
            { path: 'minha-conta', name: 'minha-conta', component: () => import('./pages/MinhaConta.vue') },

            // Administração (plataforma, rede ou escola)
            { path: 'escolas', name: 'estrutura', component: () => import('./pages/admin/Estrutura.vue'), meta: { permissoes: ['estrutura.ver', 'estrutura.gerir'] } },
            { path: 'utilizadores', name: 'utilizadores', component: () => import('./pages/admin/UtilizadoresPermissoes.vue'), meta: { permissoes: ['utilizadores.ver', 'utilizadores.gerir', 'perfis.gerir', 'perfis.atribuir', 'permissoes.gerir'] } },
            { path: 'personalizacao', name: 'personalizacao', component: () => import('./pages/admin/Personalizacao.vue'), meta: { permissoes: ['plataforma.configurar', 'identidade.configurar'] } },
            { path: 'integracoes', name: 'integracoes', component: () => import('./pages/admin/Integracoes.vue'), meta: { permissoes: ['ia.configurar', 'comunicacao.configurar', 'financas.configurar'] } },
            { path: 'auditoria', name: 'auditoria', component: () => import('./pages/admin/Auditoria.vue'), meta: { permissoes: ['auditoria.ver'] } },

            // Gestão da escola
            { path: 'anos-lectivos', name: 'anos-lectivos', component: () => import('./pages/admin/AnosLectivos.vue'), meta: { escola: true, permissoes: ['anos_lectivos.gerir'] } },
            // Planificação pedagógica: os quatro documentos usam a mesma lista (o tipo vem da rota).
            // Programas de ensino e planos analíticos e quinzenais: ficheiros em pastas (arquivo);
            // os planos de aula elaboram-se no editor.
            ...[
                ['programas', 'programas-ensino', 'programa'],
                ['analiticos', 'planos-analiticos', 'analitico'],
                ['quinzenais', 'planos-quinzenais', 'quinzenal'],
            ].map(([caminho, nome, tipo]) => ({
                path: `planificacao/${caminho}`, name: nome, component: () => import('./pages/pedagogico/ArquivoPlanificacao.vue'),
                meta: { escola: true, permissoes: PLANIFICACAO, tipoPlanificacao: tipo },
            })),
            { path: 'planificacao/aulas', name: 'planos-aula', component: () => import('./pages/pedagogico/PlanificacaoLista.vue'), meta: { escola: true, permissoes: PLANIFICACAO, tipoPlanificacao: 'aula' } },
            { path: 'planificacao/:tipo(aula)/novo', name: 'planificacao-nova', component: () => import('./pages/pedagogico/PlanificacaoEditor.vue'), meta: { escola: true, permissoes: PLANIFICACAO } },
            { path: 'planificacao/documento/:id', name: 'planificacao', component: () => import('./pages/pedagogico/PlanificacaoDocumento.vue'), meta: { escola: true, permissoes: PLANIFICACAO } },
            { path: 'planificacao/documento/:id/editar', name: 'planificacao-editar', component: () => import('./pages/pedagogico/PlanificacaoEditor.vue'), meta: { escola: true, permissoes: PLANIFICACAO } },
            { path: 'ensino', name: 'ensino', component: () => import('./pages/admin/EnsinoClasses.vue'), meta: { escola: true, permissoes: ['escola.configurar'] } },
            { path: 'configuracoes', name: 'configuracoes', component: () => import('./pages/admin/Configuracoes.vue'), meta: { escola: true, permissoes: ['escola.configurar'] } },
            { path: 'alunos', name: 'alunos', component: () => import('./pages/admin/Alunos.vue'), meta: { escola: true, permissoes: ['alunos.ver'] } },
            { path: 'alunos/:id', name: 'aluno', component: () => import('./pages/admin/AlunoDetalhe.vue'), meta: { escola: true, permissoes: ['alunos.ver'] } },
            { path: 'professores', name: 'professores', component: () => import('./pages/admin/Professores.vue'), meta: { escola: true, permissoes: ['professores.ver'] } },
            { path: 'turmas', name: 'turmas', component: () => import('./pages/admin/Turmas.vue'), meta: { escola: true, permissoes: ['turmas.ver'] } },
            { path: 'turmas/:id', name: 'turma', component: () => import('./pages/admin/TurmaDetalhe.vue'), meta: { escola: true, permissoes: ['turmas.ver'] } },
            { path: 'disciplinas', name: 'disciplinas', component: () => import('./pages/admin/Disciplinas.vue'), meta: { escola: true, permissoes: ['turmas.ver', 'disciplinas.gerir'] } },
            { path: 'horarios', name: 'horarios', component: () => import('./pages/admin/Horarios.vue'), meta: { escola: true, permissoes: ['horarios.ver', 'horarios.gerir'] } },
            { path: 'documentos-oficiais', name: 'documentos-oficiais', component: () => import('./pages/secretaria/DocumentosOficiais.vue'), meta: { escola: true, permissoes: ['documentos.emitir', 'documentos.aprovar'] } },
            { path: 'pre-inscricoes', name: 'pre-inscricoes', component: () => import('./pages/secretaria/PreInscricoes.vue'), meta: { escola: true, permissoes: ['admissoes.gerir'] } },
            { path: 'funcoes', name: 'funcoes-pedagogicas', component: () => import('./pages/gestao/FuncoesPedagogicas.vue'), meta: { escola: true, permissoes: ['atribuicoes.gerir'] } },
            { path: 'processos-individuais', name: 'processos-individuais', component: () => import('./pages/secretaria/ProcessosIndividuais.vue'), meta: { escola: true, permissoes: ['processos_individuais.ver', 'processos_individuais.gerir'] } },
            { path: 'transicao-ano', name: 'transicao-ano', component: () => import('./pages/secretaria/TransicaoAno.vue'), meta: { escola: true, permissoes: ['anos_lectivos.gerir', 'matriculas.aprovar'] } },
            { path: 'estatistica-oficial', name: 'estatistica-oficial', component: () => import('./pages/relatorios/EstatisticaOficial.vue'), meta: { escola: true, escolaInteira: true, permissoes: ['relatorios.administrativos', 'relatorios.pedagogicos', 'estatisticas.ver'] } },
            { path: 'importar', name: 'importar', component: () => import('./pages/admin/Importacao.vue'), meta: { escola: true, permissoes: ['dados.importar_exportar', 'alunos.gerir', 'funcionarios.gerir', 'rh.recrutamento', 'biblioteca.gerir', 'inventario.gerir', 'pautas.validar'] } },
            // Registo comportamental (ocorrências disciplinares); o endereço antigo continua a funcionar.
            { path: 'disciplina', redirect: { name: 'disciplina' } },
            { path: 'registo-comportamental', name: 'disciplina', component: () => import('./pages/gestao/Disciplina.vue'), meta: { escola: true, permissoes: ['comportamento.registar', 'disciplina.gerir'] } },
            { path: 'saude', name: 'saude', component: () => import('./pages/gestao/Saude.vue'), meta: { escola: true, permissoes: ['saude.gerir'] } },
            { path: 'internato', name: 'internato', component: () => import('./pages/gestao/Internato.vue'), meta: { escola: true, permissoes: ['internato.gerir'] } },
            { path: 'caa', name: 'caa', component: () => import('./pages/gestao/Caa.vue'), meta: { escola: true, permissoes: ['caa.gerir'] } },
            { path: 'desempenho', name: 'desempenho', component: () => import('./pages/gestao/Desempenho.vue'), meta: { escola: true, permissoes: ['desempenho.avaliar', 'desempenho.homologar', 'rh.pedidos', 'aulas.leccionar'] } },
            { path: 'transferencias', name: 'transferencias', component: () => import('./pages/secretaria/Transferencias.vue'), meta: { escola: true, permissoes: ['transferencias.gerir', 'transferencias.aprovar'] } },
            { path: 'comparativo-rede', name: 'comparativo-rede', component: () => import('./pages/rede/Comparativo.vue'), meta: { permissoes: ['estatisticas.ver'] } },
            { path: 'relatorios', name: 'relatorios', component: () => import('./pages/admin/Relatorios.vue'), meta: { escola: true, permissoes: ['relatorios.pedagogicos'] } },

            // Gestão administrativa e financeira
            { path: 'financas', name: 'financas', component: () => import('./pages/gestao/Financas.vue'), meta: { escola: true, permissoes: ['financas.ver', 'financas.gerir', 'financas.receber'] } },
            { path: 'contabilidade', name: 'contabilidade', component: () => import('./pages/gestao/Contabilidade.vue'), meta: { escola: true, permissoes: ['contabilidade.ver', 'contabilidade.gerir'] } },
            { path: 'recursos-humanos', name: 'rh', component: () => import('./pages/gestao/RecursosHumanos.vue'), meta: { escola: true, permissoes: ['funcionarios.ver', 'funcionarios.gerir', 'rh.assiduidade', 'rh.recrutamento', 'rh.salarios'] } },
            { path: 'entradas-saidas', name: 'entradas-saidas', component: () => import('./pages/gestao/EntradasSaidas.vue'), meta: { escola: true, permissoes: ['correspondencia.gerir', 'correspondencia.despachar', 'portaria.gerir', 'stock.gerir', 'tesouraria.gerir'] } },
            { path: 'inventario', name: 'inventario', component: () => import('./pages/gestao/Inventario.vue'), meta: { escola: true, permissoes: ['inventario.gerir'] } },
            { path: 'biblioteca', name: 'biblioteca', component: () => import('./pages/gestao/Biblioteca.vue'), meta: { escola: true, permissoes: ['biblioteca.gerir', 'biblioteca.consultar'] } },
            { path: 'exames', name: 'exames', component: () => import('./pages/gestao/Exames.vue'), meta: { escola: true, permissoes: ['exames.ver', 'exames.gerir', 'exames.vigiar', 'aulas.leccionar', 'portal.aluno', 'portal.encarregado'] } },
            { path: 'transporte', name: 'transporte', component: () => import('./pages/gestao/Transporte.vue'), meta: { escola: true, permissoes: ['transporte.ver', 'transporte.gerir', 'portal.aluno', 'portal.encarregado'] } },
            { path: 'actividades', name: 'actividades', component: () => import('./pages/gestao/Actividades.vue'), meta: { escola: true, permissoes: ['actividades.ver', 'actividades.gerir'] } },
            { path: 'refeitorio', name: 'refeitorio', component: () => import('./pages/Refeitorio.vue'), meta: { escola: true, permissoes: ['refeitorio.ver', 'refeitorio.gerir'] } },
            { path: 'calendario', name: 'calendario', component: () => import('./pages/Calendario.vue'), meta: { escola: true, permissoes: ['calendario.ver', 'calendario.gerir'] } },
            { path: 'galeria', name: 'galeria', component: () => import('./pages/Galeria.vue'), meta: { escola: true, permissoes: ['galeria.ver', 'galeria.gerir'] } },
            { path: 'tarefas-equipa', name: 'tarefas-equipa', component: () => import('./pages/TarefasEquipa.vue'), meta: { escola: true, permissoes: ['tarefas_internas.usar', 'tarefas_internas.gerir'] } },
            { path: 'comunicacao', name: 'comunicacao', component: () => import('./pages/gestao/Comunicacao.vue'), meta: { escola: true, permissoes: ['comunicados.enviar', 'comunicacao.sms', 'comunicacao.whatsapp'] } },

            // Ferramentas de todos
            { path: 'assistente-ia', name: 'assistente-ia', component: () => import('./pages/ia/Assistente.vue'), meta: { escola: true, permissoes: ['ia.redigir', 'ia.planificar', 'ia.analisar', 'ia.perguntar', 'ia.aprender'] } },
            { path: 'documentos', name: 'documentos', component: () => import('./pages/Documentos.vue'), meta: { escola: true, permissoes: ['documentos_partilhados.usar', 'documentos_partilhados.gerir'] } },
            { path: 'agenda', name: 'agenda', component: () => import('./pages/Agenda.vue'), meta: { escola: true, permissoes: ['agenda.ver', 'agenda.gerir'] } },
            { path: 'mensagens', name: 'mensagens', component: () => import('./pages/Mensagens.vue'), meta: { escola: true } },
            { path: 'meus-pedidos', name: 'meu-rh', component: () => import('./pages/MeuRh.vue'), meta: { escola: true, permissoes: ['rh.pedidos'] } },

            // Área pedagógica (professor, aluno e encarregado)
            { path: 'minhas-turmas', name: 'minhas-turmas', component: () => import('./pages/pedagogico/MinhasTurmas.vue'), meta: { escola: true, permissoes: PEDAGOGICO } },
            { path: 'turma-disciplina/:id', name: 'turma-disciplina', component: () => import('./pages/pedagogico/TurmaDisciplina.vue'), meta: { escola: true } },
            { path: 'aulas/:id', name: 'aula', component: () => import('./pages/pedagogico/Aula.vue'), meta: { escola: true } },
            { path: 'tarefas', name: 'tarefas', component: () => import('./pages/pedagogico/Tarefas.vue'), meta: { escola: true, permissoes: PEDAGOGICO } },
            { path: 'tarefas/:id', name: 'tarefa', component: () => import('./pages/pedagogico/Tarefa.vue'), meta: { escola: true } },
            { path: 'meu-horario', name: 'meu-horario', component: () => import('./pages/MeuHorario.vue'), meta: { escola: true, permissoes: PEDAGOGICO } },
            { path: 'testes-online', name: 'testes-online', component: () => import('./pages/avaliacao/TestesOnline.vue'), meta: { escola: true, permissoes: ['avaliacoes.criar', 'pedagogico.supervisionar'] } },
            { path: 'testes', name: 'testes', component: () => import('./pages/aluno/Testes.vue'), meta: { escola: true, permissoes: AREA_ALUNO } },
            { path: 'propinas', name: 'propinas', component: () => import('./pages/aluno/Propinas.vue'), meta: { escola: true, permissoes: AREA_ALUNO } },
            { path: 'pedidos-secretaria', name: 'pedidos-secretaria', component: () => import('./pages/aluno/PedidosSecretaria.vue'), meta: { escola: true, permissoes: ['documentos.solicitar'] } },
            { path: 'ensino-distancia', name: 'ensino-distancia', component: () => import('./pages/aluno/EnsinoDistancia.vue'), meta: { escola: true, permissoes: AREA_ALUNO } },
            { path: 'comportamento-saude', name: 'comportamento-saude', component: () => import('./pages/aluno/VidaEscolar.vue'), meta: { escola: true, permissoes: AREA_ALUNO } },
            { path: 'boletim', name: 'boletim', component: () => import('./pages/aluno/Boletim.vue'), meta: { escola: true, permissoes: AREA_ALUNO } },
        ],
    },
    { path: '/:pathMatch(.*)*', redirect: { name: 'home' } },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior: () => ({ top: 0 }),
});

router.beforeEach(async (to) => {
    progresso.navegando = true;

    if (!auth.carregado) {
        const { carregarSessao } = await import('./session');
        await carregarSessao();
    }

    if (to.meta.publica) {
        return true;
    }

    if (to.meta.guest) {
        return auth.user ? { name: 'dashboard' } : true;
    }

    if (!auth.user) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }

    if (to.meta.permissoes && !auth.pode(...to.meta.permissoes)) {
        return { name: 'dashboard' };
    }

    if (to.meta.escola && !auth.temEscola) {
        return { name: 'dashboard' };
    }

    // Mapas da escola inteira: não para quem tem um âmbito pedagógico (ciclo, classe, turma ou disciplina).
    if (to.meta.escolaInteira && auth.user?.ambito_pedagogico) {
        return { name: 'dashboard' };
    }

    return true;
});

router.afterEach(() => (progresso.navegando = false));

// Falha a carregar uma página (ex.: nova versão publicada ou ligação perdida).
router.onError((error) => {
    progresso.navegando = false;
    notify(t('Não foi possível abrir a página. Actualize o navegador e tente novamente.'), 'error');
    console.error(error);
});

export default router;
