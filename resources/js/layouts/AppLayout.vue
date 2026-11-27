<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import Avatar from '../components/Avatar.vue';
import Icon from '../components/Icon.vue';
import Marca from '../components/Marca.vue';
import LanguageSwitcher from '../components/LanguageSwitcher.vue';
import ThemeSwitcher from '../components/ThemeSwitcher.vue';
import { IDIOMAS, definirIdioma, i18n, t } from '../i18n';
import { logout, mudarEscola } from '../session';
import { MODOS, aparencia, definirModo } from '../tema';
import { auth, escolherEducando } from '../stores/auth';

const router = useRouter();
const route = useRoute();
const menuAberto = ref(false);
const menuUtilizador = ref(false);

watch(
    () => route.fullPath,
    () => {
        menuAberto.value = false;
        menuUtilizador.value = false;
    },
);

// Com o menu lateral aberto no telemóvel ou tablet, a página por baixo não desliza.
watch(menuAberto, (aberto) => document.body.classList.toggle('overflow-hidden', aberto));

function fecharComEscape(event) {
    if (event.key !== 'Escape') return;
    menuAberto.value = false;
    menuUtilizador.value = false;
}

onMounted(() => document.addEventListener('keydown', fecharComEscape));
onBeforeUnmount(() => {
    document.removeEventListener('keydown', fecharComEscape);
    document.body.classList.remove('overflow-hidden');
});

/**
 * Menu por secções. Cada item aparece se o utilizador tiver uma das permissões indicadas;
 * as secções da escola exigem uma escola em contexto.
 */
const seccoes = computed(() => {
    const areaAluno = auth.isAreaAluno && !auth.isProfessor;

    return [
        { titulo: null, itens: [{ to: 'dashboard', label: 'Painel', icon: 'home' }] },
        {
            titulo: 'Administração',
            itens: [
                { to: 'estrutura', label: 'Escolas e redes', icon: 'globe', permissoes: ['estrutura.ver', 'estrutura.gerir'] },
                { to: 'utilizadores', label: 'Utilizadores e Permissões', icon: 'shield', permissoes: ['utilizadores.ver', 'utilizadores.gerir', 'perfis.gerir', 'perfis.atribuir', 'permissoes.gerir'] },
                { to: 'integracoes', label: 'Integrações (IA, SMS, pagamentos)', icon: 'link', permissoes: ['ia.configurar', 'comunicacao.configurar', 'financas.configurar'], mostrar: () => auth.nivel !== 'plataforma' },
                { to: 'personalizacao', label: 'Personalização', icon: 'settings', permissoes: ['plataforma.configurar', 'identidade.configurar'] },
                { to: 'comparativo-rede', label: 'Comparativo da rede', icon: 'chart', permissoes: ['estatisticas.ver'], mostrar: () => auth.nivel !== 'escola' },
                { to: 'auditoria', label: 'Auditoria', icon: 'eye', permissoes: ['auditoria.ver'] },
            ],
        },
        {
            titulo: 'Gestão escolar',
            escola: true,
            itens: [
                { to: 'alunos', label: 'Alunos', icon: 'student', permissoes: ['alunos.ver'] },
                { to: 'professores', label: 'Professores', icon: 'teacher', permissoes: ['professores.ver'] },
                { to: 'turmas', label: 'Turmas', icon: 'class', permissoes: ['turmas.ver'] },
                { to: 'disciplinas', label: 'Disciplinas', icon: 'book', permissoes: ['turmas.ver', 'disciplinas.gerir'] },
                { to: 'horarios', label: 'Horários', icon: 'clock', permissoes: ['horarios.ver', 'horarios.gerir'] },
                { to: 'ensino', label: 'Ensino e classes', icon: 'student', permissoes: ['escola.configurar'] },
                { to: 'anos-lectivos', label: 'Ano Lectivo', icon: 'calendar', permissoes: ['anos_lectivos.gerir'] },
                { to: 'pre-inscricoes', label: 'Pré-inscrições', icon: 'student', permissoes: ['admissoes.gerir'] },
                { to: 'funcoes-pedagogicas', label: 'Funções', icon: 'users', permissoes: ['atribuicoes.gerir'] },
                { to: 'processos-individuais', label: 'Processos individuais', icon: 'file', permissoes: ['processos_individuais.ver', 'processos_individuais.gerir'] },
                { to: 'documentos-oficiais', label: 'Documentos oficiais', icon: 'file', permissoes: ['documentos.emitir', 'documentos.aprovar'] },
                { to: 'transferencias', label: 'Transferências', icon: 'arrow', permissoes: ['transferencias.gerir', 'transferencias.aprovar'] },
                { to: 'transicao-ano', label: 'Transição de ano', icon: 'arrow', permissoes: ['anos_lectivos.gerir', 'matriculas.aprovar'] },
                { to: 'disciplina', label: 'Registo comportamental', icon: 'shield', permissoes: ['comportamento.registar', 'disciplina.gerir'] },
                { to: 'saude', label: 'Saúde escolar', icon: 'success', permissoes: ['saude.gerir'] },
                { to: 'relatorios', label: 'Relatórios', icon: 'chart', permissoes: ['relatorios.pedagogicos'] },
                { to: 'estatistica-oficial', label: 'Estatística oficial', icon: 'chart', permissoes: ['relatorios.administrativos', 'relatorios.pedagogicos', 'estatisticas.ver'], mostrar: () => !auth.user?.ambito_pedagogico },
                { to: 'importar', label: 'Importar dados', icon: 'arrow', permissoes: ['dados.importar_exportar', 'alunos.gerir', 'funcionarios.gerir', 'biblioteca.gerir', 'inventario.gerir', 'pautas.validar'], mostrar: () => !auth.isAreaAluno },
                { to: 'configuracoes', label: 'Configurações', icon: 'settings', permissoes: ['escola.configurar'] },
            ],
        },
        {
            titulo: 'Planificação pedagógica',
            escola: true,
            itens: [
                { to: 'programas-ensino', label: 'Programas de ensino', icon: 'book', permissoes: ['planificacoes.ver', 'planificacoes.supervisionar', 'aulas.leccionar'] },
                { to: 'planos-analiticos', label: 'Planos analíticos', icon: 'tasks', permissoes: ['planificacoes.ver', 'planificacoes.supervisionar', 'aulas.leccionar'] },
                { to: 'planos-quinzenais', label: 'Planos quinzenais', icon: 'calendar', permissoes: ['planificacoes.ver', 'planificacoes.supervisionar', 'aulas.leccionar'] },
                { to: 'planos-aula', label: 'Planos de aula', icon: 'clock', permissoes: ['planificacoes.ver', 'planificacoes.supervisionar', 'aulas.leccionar'] },
            ],
        },
        {
            titulo: 'Gestão administrativa',
            escola: true,
            itens: [
                { to: 'financas', label: 'Finanças', icon: 'chart', permissoes: ['financas.ver', 'financas.gerir', 'financas.receber'] },
                { to: 'contabilidade', label: 'Contabilidade', icon: 'file', permissoes: ['contabilidade.ver', 'contabilidade.gerir'] },
                { to: 'desempenho', label: 'Avaliação de desempenho', icon: 'grade', permissoes: ['desempenho.avaliar', 'desempenho.homologar'] },
                { to: 'internato', label: 'Internato', icon: 'home', permissoes: ['internato.gerir'] },
                { to: 'caa', label: 'Centro de Apoio à Aprendizagem', icon: 'book', permissoes: ['caa.gerir'] },
                { to: 'rh', label: 'Recursos humanos', icon: 'users', permissoes: ['funcionarios.ver', 'funcionarios.gerir', 'rh.assiduidade', 'rh.recrutamento', 'rh.salarios'] },
                { to: 'entradas-saidas', label: 'Entradas e saídas', icon: 'arrow', permissoes: ['correspondencia.gerir', 'correspondencia.despachar', 'portaria.gerir', 'stock.gerir', 'tesouraria.gerir'] },
                { to: 'inventario', label: 'Inventário', icon: 'tasks', permissoes: ['inventario.gerir'] },
                { to: 'biblioteca', label: 'Biblioteca', icon: 'book', permissoes: ['biblioteca.gerir', 'biblioteca.consultar'] },
                { to: 'exames', label: 'Exames', icon: 'grade', permissoes: ['exames.ver', 'exames.gerir', 'exames.vigiar', 'aulas.leccionar', 'portal.aluno', 'portal.encarregado'] },
                { to: 'transporte', label: 'Transporte', icon: 'pin', permissoes: ['transporte.ver', 'transporte.gerir', 'portal.aluno', 'portal.encarregado'] },
                { to: 'refeitorio', label: 'Refeitório', icon: 'home', permissoes: ['refeitorio.ver', 'refeitorio.gerir'] },
                { to: 'actividades', label: 'Actividades', icon: 'success', permissoes: ['actividades.ver', 'actividades.gerir'] },
                { to: 'comunicacao', label: 'Comunicação', icon: 'mail', permissoes: ['comunicados.enviar', 'comunicacao.sms', 'comunicacao.whatsapp'] },
            ],
        },
        {
            titulo: 'Ferramentas',
            escola: true,
            itens: [
                { to: 'assistente-ia', label: 'Assistente de IA', icon: 'info', permissoes: ['ia.redigir', 'ia.planificar', 'ia.analisar', 'ia.perguntar', 'ia.aprender'] },
                { to: 'mensagens', label: 'Mensagens', icon: 'mail', contador: () => auth.mensagensPorLer },
                { to: 'documentos', label: 'Documentos', icon: 'file', permissoes: ['documentos_partilhados.usar', 'documentos_partilhados.gerir'], contador: () => auth.documentosPorLer },
                { to: 'calendario', label: 'Calendário escolar', icon: 'calendar', permissoes: ['calendario.ver', 'calendario.gerir'] },
                { to: 'agenda', label: 'Agenda', icon: 'clock', permissoes: ['agenda.ver', 'agenda.gerir'] },
                { to: 'tarefas-equipa', label: 'Tarefas da equipa', icon: 'check', permissoes: ['tarefas_internas.usar', 'tarefas_internas.gerir'] },
                { to: 'galeria', label: 'Galeria', icon: 'eye', permissoes: ['galeria.ver', 'galeria.gerir'] },
                { to: 'meu-rh', label: 'Os meus pedidos', icon: 'clock', permissoes: ['rh.pedidos'] },
                { to: 'desempenho', label: 'O meu desempenho', icon: 'grade', permissoes: ['rh.pedidos', 'aulas.leccionar'], mostrar: () => !auth.pode('desempenho.avaliar', 'desempenho.homologar') },
            ],
        },
        {
            titulo: areaAluno ? null : 'Área pedagógica',
            escola: true,
            itens: [
                { to: 'minhas-turmas', label: areaAluno ? 'Disciplinas' : 'Minhas Turmas', icon: areaAluno ? 'book' : 'class', permissoes: ['aulas.leccionar', 'portal.aluno', 'portal.encarregado'] },
                { to: 'tarefas', label: areaAluno ? 'Tarefas' : 'Tarefas e Avaliações', icon: 'tasks', permissoes: ['aulas.leccionar', 'portal.aluno', 'portal.encarregado'] },
                { to: 'testes-online', label: 'Testes online', icon: 'check', permissoes: ['avaliacoes.criar'] },
                { to: 'testes', label: 'Testes online', icon: 'check', permissoes: ['portal.aluno', 'portal.encarregado'] },
                { to: 'boletim', label: 'Notas e Faltas', icon: 'grade', permissoes: ['portal.aluno', 'portal.encarregado'] },
                { to: 'propinas', label: 'Propinas', icon: 'chart', permissoes: ['portal.aluno', 'portal.encarregado'] },
                { to: 'pedidos-secretaria', label: 'Pedidos à secretaria', icon: 'file', permissoes: ['documentos.solicitar'] },
                { to: 'ensino-distancia', label: 'Ensino à distância', icon: 'book', permissoes: ['portal.aluno', 'portal.encarregado'] },
                { to: 'comportamento-saude', label: 'Comportamento e saúde', icon: 'shield', permissoes: ['portal.aluno', 'portal.encarregado'] },
                { to: 'meu-horario', label: areaAluno ? 'Horário' : 'Meu Horário', icon: 'clock', permissoes: ['aulas.leccionar', 'portal.aluno', 'portal.encarregado'] },
            ],
        },
        // Ajuda: sempre no fim do menu, para todos os perfis.
        { titulo: 'Ajuda', itens: [{ to: 'documentacao', label: 'Documentação', icon: 'book' }] },
    ]
        .filter((seccao) => !seccao.escola || auth.temEscola)
        .map((seccao) => ({ ...seccao, itens: seccao.itens.filter((item) => (!item.permissoes || auth.pode(...item.permissoes)) && (!item.mostrar || item.mostrar())) }))
        .filter((seccao) => seccao.itens.length);
});

/**
 * "As minhas funções": cada função pedagógica (director de turma, coordenador de classe ou de
 * ciclo, delegado de disciplina, director adjunto pedagógico de ciclo) com o que pode fazer como
 * submenu, já filtrado para o âmbito dessa função. Quem acumula funções vê uma entrada por função.
 */
const PLANIFICACAO = ['planificacoes.ver', 'planificacoes.supervisionar', 'aulas.leccionar'];

function itensDaFuncao(funcao) {
    const classe = funcao.classes?.length === 1 ? funcao.classes[0] : null;
    const classes = funcao.classes?.length ? { classes: funcao.classes.join(',') } : {};

    if (funcao.tipo === 'turma') {
        const turma = { id: funcao.turma_id };
        return [
            { label: 'A turma', icon: 'class', to: { name: 'turma', params: turma }, permissoes: ['turmas.ver'] },
            { label: 'Alunos', icon: 'student', to: { name: 'alunos', query: { turma_id: funcao.turma_id } }, permissoes: ['alunos.ver'] },
            { label: 'Horário', icon: 'clock', to: { name: 'turma', params: turma, query: { tab: 'horario' } }, permissoes: ['turmas.ver'] },
            { label: 'Relatórios', icon: 'chart', to: { name: 'relatorios', query: { turma: funcao.turma_id } }, permissoes: ['relatorios.pedagogicos'] },
            { label: 'Registo comportamental', icon: 'shield', to: { name: 'disciplina' }, permissoes: ['comportamento.registar', 'disciplina.gerir'] },
        ];
    }

    if (funcao.tipo === 'disciplina') {
        const disciplina = { disciplina_id: funcao.disciplina_id };
        return [
            { label: 'Professores', icon: 'teacher', to: { name: 'professores', query: { ...disciplina, rotulo: funcao.titulo } }, permissoes: ['professores.ver'] },
            { label: 'Turmas', icon: 'class', to: { name: 'turmas', query: classes }, permissoes: ['turmas.ver'] },
            { label: 'Horários', icon: 'clock', to: { name: 'horarios' }, permissoes: ['horarios.ver', 'horarios.gerir'] },
            { label: 'Planos analíticos', icon: 'tasks', to: { name: 'planos-analiticos', query: disciplina }, permissoes: PLANIFICACAO },
            { label: 'Planos quinzenais', icon: 'calendar', to: { name: 'planos-quinzenais', query: disciplina }, permissoes: PLANIFICACAO },
            { label: 'Provas e exames', icon: 'grade', to: { name: 'exames' }, permissoes: ['exames.ver', 'exames.gerir'] },
            { label: 'Relatórios', icon: 'chart', to: { name: 'relatorios' }, permissoes: ['relatorios.pedagogicos'] },
        ];
    }

    // Ciclo (director adjunto pedagógico e coordenador do ciclo) e classe (coordenador de classe).
    return [
        { label: 'Turmas', icon: 'class', to: { name: 'turmas', query: classes }, permissoes: ['turmas.ver'] },
        { label: 'Alunos', icon: 'student', to: { name: 'alunos', query: classe ? { classe } : {} }, permissoes: ['alunos.ver'] },
        { label: 'Professores', icon: 'teacher', to: { name: 'professores' }, permissoes: ['professores.ver'] },
        { label: 'Horários', icon: 'clock', to: { name: 'horarios' }, permissoes: ['horarios.ver', 'horarios.gerir'] },
        { label: 'Programas de ensino', icon: 'book', to: { name: 'programas-ensino', query: classe ? { classe } : {} }, permissoes: PLANIFICACAO },
        { label: 'Planos analíticos', icon: 'tasks', to: { name: 'planos-analiticos', query: classe ? { classe } : {} }, permissoes: PLANIFICACAO },
        { label: 'Provas e exames', icon: 'grade', to: { name: 'exames' }, permissoes: ['exames.ver', 'exames.gerir'] },
        { label: 'Registo comportamental', icon: 'shield', to: { name: 'disciplina' }, permissoes: ['comportamento.registar', 'disciplina.gerir'] },
        { label: 'Relatórios', icon: 'chart', to: { name: 'relatorios' }, permissoes: ['relatorios.pedagogicos'] },
        ...(funcao.dap ? [{ label: 'Funções', icon: 'users', to: { name: 'funcoes-pedagogicas' }, permissoes: ['atribuicoes.gerir'] }] : []),
    ];
}

const ICONES_FUNCAO = { turma: 'users', classe: 'class', ciclo: 'class', disciplina: 'book' };
const minhasFuncoes = computed(() => (auth.temEscola ? auth.user?.funcoes_pedagogicas ?? [] : [])
    .map((funcao, indice) => ({
        id: `funcao-${indice}`,
        funcao: funcao.funcao,
        titulo: funcao.titulo,
        icon: ICONES_FUNCAO[funcao.tipo] ?? 'users',
        itens: itensDaFuncao(funcao).filter((item) => auth.pode(...item.permissoes)),
    }))
    .filter((funcao) => funcao.itens.length));

const funcoesAbertas = ref({});
/** O submenu activo (a página actual com os mesmos filtros). */
function subActivo(item) {
    if (route.name !== item.to.name) return false;
    const params = item.to.params ?? {};
    const query = item.to.query ?? {};
    return Object.entries(params).every(([k, v]) => String(route.params[k]) === String(v))
        && Object.entries(query).every(([k, v]) => String(route.query[k] ?? '') === String(v));
}
const funcaoAberta = (funcao) => funcoesAbertas.value[funcao.id] ?? (minhasFuncoes.value.length === 1 || funcao.itens.some(subActivo));

const escolaSeleccionada = computed(() => auth.opcoes?.escola_actual?.id ?? '');

async function seleccionarEscola(event) {
    await mudarEscola(Number(event.target.value) || null);
    router.push({ name: 'dashboard' });
}


/**
 * Remonta a página ao mudar de idioma ou de educando, para recarregar os dados.
 */
const chavePagina = computed(() => `${route.fullPath}|${i18n.locale}|${auth.educando?.id ?? ''}|${auth.opcoes?.escola_actual?.id ?? ''}`);

function activo(item) {
    if (item.to === 'dashboard') return route.name === 'dashboard';
    return route.name === item.to || route.path.startsWith(router.resolve({ name: item.to }).path + '/');
}

/**
 * Muda o idioma a partir do menu do utilizador (nos telemóveis, onde o seletor do cabeçalho fica oculto).
 */
async function mudarIdioma(idioma) {
    if (idioma === i18n.locale) return;
    definirIdioma(idioma);
    const { carregarOpcoes } = await import('../session');
    await carregarOpcoes();
}

function mudarEducando(event) {
    escolherEducando(Number(event.target.value));
}

async function sair() {
    await logout();
    router.push({ name: 'home' });
}
</script>

<template>
    <div class="app-main">
        <aside id="menu-principal" class="app-sidebar no-print" :class="{ aberta: menuAberto }">
            <RouterLink :to="{ name: 'home' }" class="d-flex align-items-center px-3 text-decoration-none" style="height: 4rem">
                <Marca :identidade="auth.identidade" :subtitulo="auth.opcoes?.escola ?? $t('Gestão Académica')" escuro tamanho="2.25rem" />
            </RouterLink>

            <div v-if="auth.isEncarregado && auth.educandos.length" class="px-3 pb-2">
                <label for="educando" class="text-xxs text-uppercase ls-wide text-white-50 mb-1">{{ $t('Educando') }}</label>
                <select id="educando" class="form-select form-select-sm bg-transparent text-white border-secondary" :value="auth.educando?.id" @change="mudarEducando">
                    <option v-for="educando in auth.educandos" :key="educando.id" :value="educando.id" class="text-body">
                        {{ educando.name }}{{ educando.turma ? ` · ${educando.turma.nome}` : '' }}
                    </option>
                </select>
            </div>

            <nav class="nav flex-column flex-nowrap flex-grow-1 overflow-y-auto gap-1 px-3 py-3" :aria-label="$t('Menu principal')">
                <template v-for="(seccao, indice) in seccoes" :key="indice">
                    <!-- As minhas funções (depois do Painel): uma entrada por função, com o que pode fazer. -->
                    <template v-if="indice === 1 && minhasFuncoes.length">
                        <p class="text-xxs text-uppercase ls-wide text-white-50 px-2 mt-3 mb-1">{{ $t('As minhas funções') }}</p>
                        <div v-for="funcao in minhasFuncoes" :key="funcao.id">
                            <button
                                type="button"
                                class="nav-link w-100 text-start border-0 bg-transparent d-flex align-items-start gap-2"
                                :aria-expanded="funcaoAberta(funcao)"
                                @click="funcoesAbertas[funcao.id] = !funcaoAberta(funcao)"
                            >
                                <Icon :name="funcao.icon" :size="18" class="flex-shrink-0 mt-1" />
                                <span class="flex-grow-1 min-w-0 lh-sm">
                                    <span class="d-block">{{ funcao.funcao }}</span>
                                    <span class="d-block text-xs text-white-50 text-truncate">{{ funcao.titulo }}</span>
                                </span>
                                <span class="small mt-1" aria-hidden="true">{{ funcaoAberta(funcao) ? '▾' : '▸' }}</span>
                            </button>
                            <div v-if="funcaoAberta(funcao)" class="d-flex flex-column gap-1 ms-3 ps-2 border-start border-secondary-subtle border-opacity-25 mb-1">
                                <RouterLink v-for="item in funcao.itens" :key="item.label" :to="item.to" class="nav-link py-1 small" :class="{ active: subActivo(item) }">
                                    <Icon :name="item.icon" :size="15" />
                                    {{ t(item.label) }}
                                </RouterLink>
                            </div>
                        </div>
                    </template>
                    <p v-if="seccao.titulo" class="text-xxs text-uppercase ls-wide text-white-50 px-2 mt-3 mb-1">{{ t(seccao.titulo) }}</p>
                    <RouterLink v-for="item in seccao.itens" :key="item.to" :to="{ name: item.to }" class="nav-link" :class="{ active: activo(item) }">
                        <Icon :name="item.icon" :size="18" />
                        {{ t(item.label) }}
                        <span v-if="item.contador?.()" class="badge rounded-pill text-bg-primary ms-auto">{{ item.contador() }}</span>
                    </RouterLink>
                </template>
            </nav>

            <div class="border-top border-secondary-subtle border-opacity-25 p-3">
                <div class="d-flex align-items-center gap-2">
                    <RouterLink :to="{ name: 'minha-conta' }" class="d-flex align-items-center gap-2 min-w-0 flex-grow-1 text-decoration-none" :title="$t('Minha conta')">
                        <Avatar :user="auth.user" />
                        <div class="min-w-0">
                            <p class="small fw-medium text-white text-truncate mb-0">{{ auth.user?.name }}</p>
                            <p class="text-xs text-white-50 text-truncate mb-0">{{ auth.user?.perfil_label }}</p>
                        </div>
                    </RouterLink>
                    <button type="button" class="btn btn-sm text-white-50" :title="$t('Terminar sessão')" :aria-label="$t('Terminar sessão')" @click="sair">
                        <Icon name="logout" :size="18" />
                    </button>
                </div>
            </div>
        </aside>

        <div v-if="menuAberto" class="app-backdrop d-lg-none" @click="menuAberto = false" />

        <header class="app-header no-print sticky-top d-flex align-items-center gap-2 border-bottom bg-surface bg-opacity-75 px-2 px-sm-4">
            <button type="button" class="btn btn-light btn-sm d-lg-none flex-shrink-0" :aria-label="$t('Abrir menu')" aria-controls="menu-principal" :aria-expanded="menuAberto" @click="menuAberto = true">
                <Icon name="menu" />
            </button>
            <div class="flex-grow-1 min-w-0">
                <p v-if="auth.isEncarregado && auth.educando" class="small text-body-secondary text-truncate mb-0">
                    {{ $t('A acompanhar') }}: <strong class="text-body-emphasis">{{ auth.educando.name }}</strong>
                </p>
                <div v-else-if="!auth.daEscola && auth.opcoes?.escolas?.length" class="d-flex align-items-center gap-2" style="max-width: 24rem">
                    <label for="escola-contexto" class="small text-body-secondary text-nowrap mb-0 d-none d-sm-inline">{{ $t('Escola') }}</label>
                    <select id="escola-contexto" class="form-select form-select-sm" :value="escolaSeleccionada" @change="seleccionarEscola">
                        <option value="">{{ $t('— Visão geral ({nivel}) —', { nivel: auth.user?.nivel_label }) }}</option>
                        <option v-for="escola in auth.opcoes.escolas" :key="escola.id" :value="escola.id">{{ escola.nome }}{{ escola.codigo ? ` · ${escola.codigo}` : '' }}</option>
                    </select>
                </div>
                <p v-else-if="!auth.daEscola && auth.user?.entidade" class="small text-body-secondary text-truncate mb-0">
                    {{ auth.user.nivel_label }}: <strong class="text-body-emphasis">{{ auth.user.entidade.nome }}</strong>
                </p>
            </div>
            <div class="d-flex align-items-center gap-2 small flex-shrink-0">
                <span v-if="auth.opcoes?.ano_lectivo" class="badge text-bg-primary bg-opacity-10 text-primary d-none d-md-inline">
                    {{ $t('Ano lectivo {ano}', { ano: auth.opcoes.ano_lectivo.ano }) }}
                </span>
                <span v-if="auth.temEscola" class="badge text-bg-light border d-none d-xl-inline">{{ $t('{n}.º trimestre', { n: auth.opcoes.trimestre_actual }) }}</span>
                <LanguageSwitcher class="d-none d-sm-inline-flex" />
                <ThemeSwitcher class="d-none d-sm-inline-flex" />
                <div class="position-relative">
                    <button
                        type="button"
                        class="btn btn-light btn-sm rounded-pill d-flex align-items-center gap-2 p-1 pe-2"
                        :aria-expanded="menuUtilizador"
                        :aria-label="$t('Menu do utilizador')"
                        @click="menuUtilizador = !menuUtilizador"
                    >
                        <Avatar :user="auth.user" tamanho="1.75rem" />
                        <span class="d-none d-md-inline text-truncate" style="max-width: 10rem">{{ auth.user?.name?.split(' ')[0] }}</span>
                    </button>
                    <div v-if="menuUtilizador" class="position-fixed top-0 start-0 w-100 h-100" style="z-index: 1040" @click="menuUtilizador = false" />
                    <div v-if="menuUtilizador" class="dropdown-menu dropdown-menu-end show shadow-sm menu-utilizador">
                        <div class="d-flex align-items-center gap-2 px-3 py-2">
                            <Avatar :user="auth.user" />
                            <div class="min-w-0">
                                <p class="small fw-semibold text-truncate mb-0">{{ auth.user?.name }}</p>
                                <p class="text-xs text-body-secondary text-truncate mb-0">{{ auth.user?.email }}</p>
                            </div>
                        </div>
                        <hr class="dropdown-divider" />
                        <RouterLink :to="{ name: 'minha-conta' }" class="dropdown-item small"><Icon name="users" :size="15" /> {{ $t('Minha conta') }}</RouterLink>
                        <RouterLink :to="{ name: 'minha-conta', query: { tab: 'seguranca' } }" class="dropdown-item small"><Icon name="lock" :size="15" /> {{ $t('Alterar senha') }}</RouterLink>
                        <hr class="dropdown-divider" />
                        <div class="d-sm-none">
                            <p class="dropdown-header text-xxs text-uppercase ls-wide py-1">{{ $t('Idioma') }}</p>
                            <button
                                v-for="idioma in IDIOMAS"
                                :key="idioma.value"
                                type="button"
                                class="dropdown-item small d-flex align-items-center gap-2"
                                :class="{ active: i18n.locale === idioma.value }"
                                :aria-pressed="i18n.locale === idioma.value"
                                @click="mudarIdioma(idioma.value)"
                            >
                                <Icon name="globe" :size="15" /> {{ idioma.label }}
                                <Icon v-if="i18n.locale === idioma.value" name="check" :size="14" class="ms-auto" />
                            </button>
                            <hr class="dropdown-divider" />
                        </div>
                        <p class="dropdown-header text-xxs text-uppercase ls-wide py-1">{{ $t('Aparência') }}</p>
                        <button
                            v-for="modo in MODOS"
                            :key="modo.value"
                            type="button"
                            class="dropdown-item small d-flex align-items-center gap-2"
                            :class="{ active: aparencia.modo === modo.value }"
                            :aria-pressed="aparencia.modo === modo.value"
                            @click="definirModo(modo.value)"
                        >
                            <Icon :name="modo.icone" :size="15" /> {{ $t(modo.label) }}
                            <Icon v-if="aparencia.modo === modo.value" name="check" :size="14" class="ms-auto" />
                        </button>
                        <hr class="dropdown-divider" />
                        <button type="button" class="dropdown-item small text-danger" @click="sair"><Icon name="logout" :size="15" /> {{ $t('Terminar sessão') }}</button>
                    </div>
                </div>
            </div>
        </header>

        <main class="container-xxl px-3 px-sm-4 px-lg-5 py-3 py-sm-4">
            <RouterView :key="chavePagina" />
        </main>
    </div>
</template>
