<script setup>
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import api, { parseError } from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import Spinner from '../../components/Spinner.vue';
import Tabs from '../../components/Tabs.vue';
import { confirmar } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { opcoesClasse } from '../../ensino';
import { formatDataHora, markdownSimples } from '../../utils';

/**
 * Assistente de IA: perguntas, redacção de textos, planificação de aulas, análise de turmas
 * (com alertas de risco), insights para a direcção e acompanhamento da aprendizagem.
 */
const FUNCIONALIDADES = {
    assistente: { label: 'Perguntar', icon: 'info' },
    redaccao: { label: 'Redigir textos', icon: 'edit' },
    planificacao: { label: 'Planificar aulas', icon: 'book' },
    analise: { label: 'Analisar turmas', icon: 'chart' },
    insights: { label: 'Insights da escola', icon: 'globe' },
    aprendizagem: { label: 'Acompanhamento', icon: 'student' },
};
const TIPOS_TEXTO = [
    { value: 'comunicado', label: t('Comunicado / aviso') },
    { value: 'oficio', label: t('Ofício') },
    { value: 'acta', label: t('Acta de reunião') },
    { value: 'mensagem', label: t('Mensagem curta (SMS/WhatsApp)') },
    { value: 'relatorio', label: t('Relatório') },
    { value: 'outro', label: t('Outro texto') },
];
const TRIMESTRES = [0, 1, 2, 3].map((n) => ({ value: n, label: n ? t('{n}.º trimestre', { n }) : t('Média anual') }));

const estado = ref(null);
const tab = ref(null);
const conversa = ref(null);
const historico = ref([]);
const enviando = ref(false);
const seguimento = ref('');
const turmas = ref([]);
const alertas = ref(null);
const formularios = ref({
    assistente: { mensagem: '' },
    redaccao: { tipo: 'comunicado', pedido: '' },
    planificacao: { disciplina: '', classe: 10, tema: '', duracao: 90, objectivos: '', observacoes: '' },
    analise: { turma_id: null, trimestre: 1, pedido: '' },
    insights: { trimestre: 1, pedido: '' },
    aprendizagem: { pedido: '' },
});
const fimDaConversa = ref(null);

const tabs = computed(() => (estado.value?.funcionalidades ?? []).map((valor) => ({ value: valor, label: t(FUNCIONALIDADES[valor].label) })));
const respostas = computed(() => conversa.value?.mensagens ?? []);

async function carregarHistorico() {
    if (!tab.value) return;
    historico.value = (await api.get('/ia/conversas', { params: { tipo: tab.value, per_page: 15 } })).data.data;
}

onMounted(async () => {
    estado.value = (await api.get('/ia/estado')).data.data;
    tab.value = estado.value.funcionalidades[0] ?? null;
    if (estado.value.funcionalidades.includes('analise')) {
        const lista = (await api.get('/turma-disciplinas')).data.data;
        const unicas = new Map(lista.map((td) => [td.turma.id, { value: td.turma.id, label: td.turma.nome }]));
        turmas.value = [...unicas.values()];
        formularios.value.analise.turma_id = turmas.value[0]?.value ?? null;
    }
});

watch(tab, () => {
    conversa.value = null;
    carregarHistorico();
    if (tab.value === 'analise' && alertas.value === null) carregarAlertas();
});

async function carregarAlertas() {
    alertas.value = (await api.get('/ia/alertas', { params: { trimestre: formularios.value.analise.trimestre } })).data.data;
}

async function pedir(pedido) {
    enviando.value = true;
    try {
        conversa.value = (await pedido()).data.data;
        carregarHistorico();
        await nextTick();
        fimDaConversa.value?.scrollIntoView({ behavior: 'smooth', block: 'end' });
    } catch (error) {
        const { message, errors } = parseError(error);
        notify(errors.ia ?? Object.values(errors)[0] ?? message, 'error');
    } finally {
        enviando.value = false;
    }
}

function enviar() {
    const dados = formularios.value[tab.value];
    const pedidos = {
        assistente: () => api.post('/ia/perguntar', dados),
        redaccao: () => api.post('/ia/redigir', dados),
        planificacao: () => api.post('/ia/planificar', dados),
        analise: () => api.post(`/ia/turmas/${dados.turma_id}/analisar`, { trimestre: dados.trimestre, pedido: dados.pedido }),
        insights: () => api.post('/ia/insights', dados),
        aprendizagem: () => api.post('/ia/acompanhamento', dados),
    };
    pedir(pedidos[tab.value]);
}

async function continuar() {
    if (!seguimento.value.trim() || !conversa.value) return;
    const mensagem = seguimento.value;
    seguimento.value = '';
    await pedir(() => api.post('/ia/perguntar', { mensagem, conversa_id: conversa.value.id }));
}

async function abrirConversa(item) {
    conversa.value = (await api.get(`/ia/conversas/${item.id}`)).data.data;
}

async function eliminarConversa(item) {
    if (await confirmar(t('Eliminar esta conversa?'), () => api.delete(`/ia/conversas/${item.id}`))) {
        if (conversa.value?.id === item.id) conversa.value = null;
        carregarHistorico();
    }
}

async function copiar(texto) {
    await navigator.clipboard.writeText(texto);
    notify(t('Texto copiado.'));
}

/**
 * Na primeira mensagem, mostra só o pedido (os dados de contexto enviados à IA ficam ocultos).
 */
function textoDoPedido(mensagem) {
    const marcador = '\nPedido:\n';
    return mensagem.conteudo.includes(marcador) ? mensagem.conteudo.split(marcador).pop() : mensagem.conteudo;
}
</script>

<template>
    <PageHeader :title="$t('Assistente de IA')" :subtitle="$t('Apoio à redacção, à planificação, à análise do aproveitamento e ao acompanhamento da aprendizagem.')" />

    <Loading v-if="!estado" />
    <div v-else-if="!estado.activo" class="alert alert-info d-flex gap-2">
        <Icon name="info" :size="18" />
        <div>
            {{ $t('O assistente de IA ainda não está activado nesta escola.') }}
            <RouterLink v-if="auth.pode('ia.configurar')" :to="{ name: 'integracoes' }" class="ms-1">{{ $t('Configurar o provedor de IA') }} →</RouterLink>
        </div>
    </div>
    <EmptyState v-else-if="!tabs.length" :message="$t('O seu perfil não tem acesso às funcionalidades de IA activas nesta escola.')" />
    <template v-else>
        <Tabs v-model="tab" :tabs="tabs" />

        <div class="row g-4">
            <div class="col-lg-8 d-grid gap-3 align-content-start">
                <form class="card card-body d-grid gap-3" @submit.prevent="enviar">
                    <template v-if="tab === 'assistente'">
                        <Field v-model="formularios.assistente.mensagem" type="textarea" :rows="3" :label="$t('A sua pergunta')" :placeholder="$t('Ex.: Que turmas têm pior aproveitamento a Matemática?')" required />
                    </template>
                    <template v-else-if="tab === 'redaccao'">
                        <Field v-model="formularios.redaccao.tipo" :label="$t('Tipo de texto')" :options="TIPOS_TEXTO" required />
                        <Field v-model="formularios.redaccao.pedido" type="textarea" :rows="4" :label="$t('O que pretende')" :placeholder="$t('Ex.: Convocar os encarregados da 10.ª classe para uma reunião na sexta-feira às 15h sobre os resultados do 1.º trimestre.')" required />
                    </template>
                    <template v-else-if="tab === 'planificacao'">
                        <div class="row g-3">
                            <div class="col-md-5"><Field v-model="formularios.planificacao.disciplina" :label="$t('Disciplina')" required /></div>
                            <div class="col-md-3"><Field v-model="formularios.planificacao.classe" :label="$t('Classe')" :options="opcoesClasse()" required /></div>
                            <div class="col-md-4"><Field v-model="formularios.planificacao.duracao" type="number" :label="$t('Duração (minutos)')" required /></div>
                        </div>
                        <Field v-model="formularios.planificacao.tema" :label="$t('Tema / unidade temática')" required />
                        <Field v-model="formularios.planificacao.objectivos" type="textarea" :rows="2" :label="$t('Objectivos (opcional)')" />
                        <Field v-model="formularios.planificacao.observacoes" type="textarea" :rows="2" :label="$t('Observações (recursos disponíveis, nível da turma…)')" />
                    </template>
                    <template v-else-if="tab === 'analise'">
                        <div class="row g-3">
                            <div class="col-md-7"><Field v-model="formularios.analise.turma_id" :label="$t('Turma')" :options="turmas" required /></div>
                            <div class="col-md-5"><Field v-model="formularios.analise.trimestre" :label="$t('Período')" :options="TRIMESTRES" required /></div>
                        </div>
                        <Field v-model="formularios.analise.pedido" type="textarea" :rows="2" :label="$t('Pergunta específica (opcional)')" />
                        <p class="text-xs text-body-secondary mb-0"><Icon name="lock" :size="12" /> {{ $t('Os alunos são enviados à IA apenas pelo número na lista, sem nomes.') }}</p>
                    </template>
                    <template v-else-if="tab === 'insights'">
                        <Field v-model="formularios.insights.trimestre" :label="$t('Período')" :options="TRIMESTRES" required />
                        <Field v-model="formularios.insights.pedido" type="textarea" :rows="2" :label="$t('Foco da análise (opcional)')" :placeholder="$t('Ex.: Que medidas tomar para reduzir as reprovações na 12.ª classe?')" />
                    </template>
                    <template v-else-if="tab === 'aprendizagem'">
                        <p class="small text-body-secondary mb-0">{{ $t('A IA analisa as notas, as faltas e as tarefas por entregar e propõe um plano de estudo.') }}</p>
                        <Field v-model="formularios.aprendizagem.pedido" type="textarea" :rows="2" :label="$t('Pergunta (opcional)')" :placeholder="$t('Ex.: Como posso melhorar a Física?')" />
                    </template>
                    <div>
                        <button class="btn btn-primary" :disabled="enviando"><Spinner v-if="enviando" /><Icon v-else name="arrow" :size="16" /> {{ $t('Pedir à IA') }}</button>
                    </div>
                </form>

                <div v-if="tab === 'analise' && alertas" class="card">
                    <div class="card-header bg-surface d-flex flex-wrap align-items-center gap-2 py-3">
                        <h2 class="h6 fw-semibold mb-0 flex-grow-1">{{ $t('Alunos em risco (calculado pelo SIGA)') }}</h2>
                        <button class="btn btn-sm btn-light" @click="carregarAlertas"><Icon name="clock" :size="14" /> {{ $t('Actualizar') }}</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead><tr><th>{{ $t('Turma') }}</th><th>Nº</th><th>{{ $t('Aluno') }}</th><th>{{ $t('Média') }}</th><th>{{ $t('Negativas') }}</th><th>{{ $t('Faltas') }}</th><th>{{ $t('Risco') }}</th></tr></thead>
                            <tbody>
                                <tr v-for="aluno in alertas" :key="`${aluno.turma_id}-${aluno.aluno_id}`">
                                    <td>{{ aluno.turma }}</td>
                                    <td>{{ aluno.numero }}</td>
                                    <td>{{ aluno.nome }}</td>
                                    <td>{{ aluno.media ?? '—' }}</td>
                                    <td>{{ aluno.negativas.join(', ') || '—' }}</td>
                                    <td>{{ aluno.faltas }}</td>
                                    <td><span class="badge" :class="aluno.risco === 'alto' ? 'text-bg-danger' : 'text-bg-warning'">{{ aluno.risco === 'alto' ? $t('Alto') : $t('Médio') }}</span></td>
                                </tr>
                            </tbody>
                        </table>
                        <EmptyState v-if="!alertas.length" :message="$t('Nenhum aluno em risco neste período.')" />
                    </div>
                </div>

                <div v-if="conversa" class="card">
                    <div class="card-header bg-surface py-3"><h2 class="h6 fw-semibold mb-0">{{ conversa.titulo }}</h2></div>
                    <div class="card-body d-grid gap-3">
                        <div v-for="mensagem in respostas" :key="mensagem.id" :class="mensagem.papel === 'user' ? 'ms-md-5' : ''">
                            <div v-if="mensagem.papel === 'user'" class="bg-body-tertiary rounded-3 p-3 small" style="white-space: pre-wrap">{{ textoDoPedido(mensagem) }}</div>
                            <div v-else class="border rounded-3 p-3">
                                <!-- markdownSimples escapa o HTML do texto antes de o formatar. -->
                                <div class="small" v-html="markdownSimples(mensagem.conteudo)" />
                                <div class="d-flex align-items-center gap-2 mt-2 text-xxs text-body-tertiary">
                                    <span>{{ mensagem.modelo }} · {{ formatDataHora(mensagem.created_at) }}</span>
                                    <button class="btn btn-link btn-sm p-0 ms-auto text-decoration-none" @click="copiar(mensagem.conteudo)"><Icon name="file" :size="12" /> {{ $t('Copiar') }}</button>
                                </div>
                            </div>
                        </div>
                        <form class="d-flex gap-2" @submit.prevent="continuar">
                            <input v-model="seguimento" class="form-control" :placeholder="$t('Continuar a conversa…')" />
                            <button class="btn btn-outline-primary" :disabled="enviando || !seguimento.trim()"><Spinner v-if="enviando" /><Icon v-else name="arrow" :size="16" /></button>
                        </form>
                        <div ref="fimDaConversa" />
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card">
                    <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('Histórico') }}</h2>
                    <div class="list-group list-group-flush small">
                        <div v-for="item in historico" :key="item.id" class="list-group-item d-flex align-items-start gap-2" :class="{ active: conversa?.id === item.id }">
                            <button class="btn btn-link p-0 text-start text-decoration-none flex-grow-1 min-w-0" :class="{ 'text-white': conversa?.id === item.id }" @click="abrirConversa(item)">
                                <span class="d-block text-truncate">{{ item.titulo }}</span>
                                <span class="text-xxs opacity-75">{{ formatDataHora(item.updated_at) }}</span>
                            </button>
                            <button class="btn btn-sm p-0" :class="conversa?.id === item.id ? 'text-white' : 'text-body-tertiary'" :title="$t('Eliminar')" @click="eliminarConversa(item)"><Icon name="trash" :size="14" /></button>
                        </div>
                        <p v-if="!historico.length" class="text-body-secondary p-3 mb-0">{{ $t('Ainda não há conversas.') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </template>
</template>
