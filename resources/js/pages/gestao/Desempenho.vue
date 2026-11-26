<script setup>
import { computed, onMounted, ref } from 'vue';
import api, { parseError } from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import RecursoCrud from '../../components/RecursoCrud.vue';
import Spinner from '../../components/Spinner.vue';
import Tabs from '../../components/Tabs.vue';
import { useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';

/**
 * Avaliação de desempenho de professores e funcionários, homologação e premiação, as avaliações
 * da própria pessoa e o quadro de honra dos alunos.
 */
const avalia = computed(() => auth.pode('desempenho.avaliar', 'desempenho.homologar'));
const tab = ref(avalia.value ? 'avaliacoes' : 'minhas');
const tabs = computed(() => [
    ...(avalia.value ? [{ value: 'avaliacoes', label: t('Avaliações') }, { value: 'honra', label: t('Quadro de honra') }] : []),
    { value: 'minhas', label: t('As minhas avaliações') },
]);
const criterios = ref({});
const professores = ref([]);
const funcionarios = ref([]);
const minhas = ref(null);
const honra = ref(null);
const lista = ref(null);
const modal = ref(null);
const alvo = ref(null);
const { campos, errors, processing, reset, submit } = useForm();
const ESCALA = [1, 2, 3, 4, 5];

onMounted(async () => {
    if (avalia.value) {
        const [c, p, f] = await Promise.allSettled([api.get('/desempenho/criterios'), api.get('/professores', { params: { per_page: 200 } }), api.get('/rh/funcionarios', { params: { todos: 1 } })]);
        criterios.value = c.status === 'fulfilled' ? c.value.data.data : {};
        professores.value = p.status === 'fulfilled' ? p.value.data.data.map((x) => ({ value: x.id, label: x.name ?? x.user?.name })) : [];
        funcionarios.value = f.status === 'fulfilled' ? f.value.data.data.filter((x) => !x.professor_id).map((x) => ({ value: x.id, label: `${x.nome} · ${x.cargo}` })) : [];
    }
    minhas.value = (await api.get('/desempenho/minhas')).data.data;
});

async function carregarHonra() {
    honra.value = null;
    honra.value = (await api.get('/desempenho/quadro-honra').catch(() => ({ data: { data: [] } }))).data.data;
}

const lista_criterios = computed(() => criterios.value[campos.tipo] ?? {});
const media = computed(() => {
    const valores = Object.values(campos.criterios ?? {}).filter(Boolean);
    return valores.length ? ((valores.reduce((a, b) => a + b, 0) / valores.length) * 4).toFixed(1) : '—';
});

function nova(item = null) {
    alvo.value = item;
    const tipo = item ? (item.professor_id ? 'professor' : 'funcionario') : 'professor';
    reset({ tipo, professor_id: item?.professor_id ?? null, funcionario_id: item?.funcionario_id ?? null, ano: item?.ano ?? new Date().getFullYear(), trimestre: item?.trimestre ?? null,
        criterios: { ...(item?.criterios ?? {}) }, pontos_fortes: item?.pontos_fortes ?? '', a_melhorar: item?.a_melhorar ?? '' });
    modal.value = 'avaliar';
}

async function guardar() {
    const corpo = (d) => ({ ...d, tipo: undefined, professor_id: d.tipo === 'professor' ? d.professor_id : null, funcionario_id: d.tipo === 'funcionario' ? d.funcionario_id : null });
    if (await submit((d) => (alvo.value ? api.put(`/desempenho/${alvo.value.id}`, corpo(d)) : api.post('/desempenho', corpo(d))), t('Avaliação guardada.'))) {
        modal.value = null;
        lista.value?.recarregar();
    }
}

function homologar(item) {
    alvo.value = item;
    reset({ premiado: false, premio: '' });
    modal.value = 'homologar';
}

async function confirmarHomologacao() {
    if (await submit((d) => api.post(`/desempenho/${alvo.value.id}/homologar`, d), t('Avaliação homologada.'))) {
        modal.value = null;
        lista.value?.recarregar();
    }
}

async function comentar(item) {
    const comentario = window.prompt(t('O seu comentário à avaliação (opcional):'), item.comentario_avaliado ?? '');
    if (comentario === null) return;
    try {
        Object.assign(item, (await api.post(`/desempenho/${item.id}/comentar`, { comentario_avaliado: comentario })).data.data);
        notify(t('Tomou conhecimento da avaliação.'));
    } catch (erro) {
        notify(parseError(erro).message, 'error');
    }
}

const nome = (a) => a.professor?.user?.name ?? a.funcionario?.nome ?? '—';
</script>

<template>
    <PageHeader :title="$t('Avaliação de desempenho')" :subtitle="$t('Professores e funcionários avaliados por critérios, homologação e premiação dos melhores.')" />
    <Tabs v-model="tab" :tabs="tabs" @update:model-value="(v) => v === 'honra' && carregarHonra()" />

    <RecursoCrud
        v-if="tab === 'avaliacoes'"
        ref="lista"
        endpoint="/desempenho"
        :titulo="$t('avaliações de desempenho')"
        :pesquisa="false"
        :filtros="[{ chave: 'tipo', label: $t('Tipo'), opcoes: [{ value: 'professor', label: $t('Professores') }, { value: 'funcionario', label: $t('Funcionários') }] }, { chave: 'estado', label: $t('Estado'), opcoes: [{ value: 'concluida', label: $t('Por homologar') }, { value: 'homologada', label: $t('Homologada') }] }]"
        :colunas="[
            { chave: 'nome', label: $t('Avaliado'), valor: nome },
            { chave: 'periodo', label: $t('Período'), valor: (a) => `${a.ano}${a.trimestre ? ` · ${a.trimestre}.º T` : ''}` },
            { chave: 'classificacao', label: $t('Classificação') },
            { chave: 'mencao', label: $t('Menção'), valor: (a) => $t(a.mencao) },
            { chave: 'avaliador', label: $t('Avaliador'), valor: (a) => a.avaliador?.name },
            { chave: 'estado', label: $t('Estado'), valor: (a) => (a.estado === 'homologada' ? $t('Homologada') : $t('Por homologar')) },
            { chave: 'premio', label: $t('Prémio'), valor: (a) => (a.premiado ? a.premio : '—') },
        ]"
    >
        <template #topo><button v-if="auth.pode('desempenho.avaliar')" class="btn btn-primary" @click="nova()"><Icon name="plus" :size="16" /> {{ $t('Nova avaliação') }}</button></template>
        <template #accoes="{ item }">
            <template v-if="item.estado !== 'homologada'">
                <button v-if="auth.pode('desempenho.avaliar')" class="btn btn-sm btn-light" :title="$t('Editar')" @click="nova(item)"><Icon name="edit" :size="16" /></button>
                <button v-if="auth.pode('desempenho.homologar')" class="btn btn-sm btn-success" @click="homologar(item)">{{ $t('Homologar') }}</button>
            </template>
        </template>
    </RecursoCrud>

    <template v-else-if="tab === 'honra'">
        <Loading v-if="!honra" />
        <EmptyState v-else-if="!honra.length" :message="$t('Ainda não há médias finais para o quadro de honra.')" />
        <div v-else class="row g-3">
            <div v-for="turma in honra" :key="turma.turma" class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ turma.turma }} ({{ turma.classe }}.ª)</h2>
                    <ol class="list-group list-group-flush list-group-numbered small">
                        <li v-for="a in turma.alunos" :key="a.numero_matricula" class="list-group-item d-flex gap-2"><span class="flex-grow-1">{{ a.aluno }}</span><strong>{{ a.media }}</strong></li>
                    </ol>
                </div>
            </div>
        </div>
    </template>

    <template v-else>
        <Loading v-if="minhas === null" />
        <EmptyState v-else-if="!minhas.length" :message="$t('Ainda não foi avaliado(a).')" />
        <div v-for="a in minhas" v-else :key="a.id" class="card card-body mb-3">
            <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                <h2 class="h6 fw-semibold mb-0 flex-grow-1">{{ a.ano }}{{ a.trimestre ? ` · ${a.trimestre}.º trimestre` : '' }}: {{ a.classificacao }} ({{ $t(a.mencao) }})</h2>
                <span v-if="a.premiado" class="badge text-bg-success"><Icon name="success" :size="12" /> {{ a.premio }}</span>
                <span class="badge text-bg-light border">{{ a.estado === 'homologada' ? $t('Homologada') : $t('Por homologar') }}</span>
            </div>
            <p v-if="a.pontos_fortes" class="small mb-1"><strong>{{ $t('Pontos fortes') }}:</strong> {{ a.pontos_fortes }}</p>
            <p v-if="a.a_melhorar" class="small mb-1"><strong>{{ $t('A melhorar') }}:</strong> {{ a.a_melhorar }}</p>
            <p v-if="a.comentario_avaliado" class="small mb-1"><strong>{{ $t('O meu comentário') }}:</strong> {{ a.comentario_avaliado }}</p>
            <button class="btn btn-sm btn-outline-primary align-self-start mt-1" @click="comentar(a)">{{ a.visto_em ? $t('Alterar comentário') : $t('Tomar conhecimento') }}</button>
        </div>
    </template>

    <Modal v-if="modal" :title="modal === 'avaliar' ? $t('Avaliação de desempenho') : $t('Homologar: {nome}', { nome: nome(alvo) })" size="lg" @close="modal = null">
        <form v-if="modal === 'avaliar'" id="form-desempenho" class="row g-3" @submit.prevent="guardar">
            <div class="col-md-4"><Field v-model="campos.tipo" :label="$t('Avaliado')" :options="[{ value: 'professor', label: $t('Professor') }, { value: 'funcionario', label: $t('Funcionário') }]" @update:model-value="campos.criterios = {}" /></div>
            <div class="col-md-8">
                <Field v-if="campos.tipo === 'professor'" v-model="campos.professor_id" :label="$t('Professor')" :options="professores" :error="errors.professor_id" required />
                <Field v-else v-model="campos.funcionario_id" :label="$t('Funcionário')" :options="funcionarios" :error="errors.funcionario_id" required />
            </div>
            <div class="col-md-4"><Field v-model="campos.ano" type="number" :label="$t('Ano')" :error="errors.ano" required /></div>
            <div class="col-md-4"><Field v-model="campos.trimestre" :label="$t('Trimestre')" :options="[1, 2, 3].map((n) => ({ value: n, label: `${n}.º` }))" :vazio="$t('— Ano completo —')" /></div>
            <div class="col-md-4 d-flex align-items-end"><p class="mb-2">{{ $t('Classificação') }}: <strong class="fs-5">{{ media }}</strong> / 20</p></div>
            <div class="col-12">
                <div class="table-responsive">
                <table class="table table-sm align-middle small mb-0">
                    <thead><tr><th>{{ $t('Critério') }}</th><th v-for="n in ESCALA" :key="n" class="text-center">{{ n }}</th></tr></thead>
                    <tbody>
                        <tr v-for="(rotulo, chave) in lista_criterios" :key="chave">
                            <td>{{ rotulo }}</td>
                            <td v-for="n in ESCALA" :key="n" class="text-center"><input v-model="campos.criterios[chave]" type="radio" :value="n" class="form-check-input" :aria-label="`${rotulo}: ${n}`" /></td>
                        </tr>
                    </tbody>
                </table>
                </div>
                <p class="text-xs text-body-secondary mb-0">{{ $t('1 = insuficiente · 2 = satisfatório · 3 = bom · 4 = muito bom · 5 = excelente') }}</p>
                <p v-if="errors.criterios" class="small text-danger mb-0">{{ errors.criterios }}</p>
            </div>
            <div class="col-md-6"><Field v-model="campos.pontos_fortes" type="textarea" :rows="3" :label="$t('Pontos fortes')" /></div>
            <div class="col-md-6"><Field v-model="campos.a_melhorar" type="textarea" :rows="3" :label="$t('A melhorar')" /></div>
        </form>
        <form v-else id="form-desempenho" class="d-grid gap-3" @submit.prevent="confirmarHomologacao">
            <p class="mb-0">{{ alvo.classificacao }} / 20 · {{ $t(alvo.mencao) }}</p>
            <label class="form-check"><input v-model="campos.premiado" type="checkbox" class="form-check-input" /> <span class="form-check-label">{{ $t('Atribuir prémio') }}</span></label>
            <Field v-if="campos.premiado" v-model="campos.premio" :label="$t('Prémio')" :placeholder="$t('ex.: Professor do ano, Funcionário exemplar')" :error="errors.premio" required />
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = null">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-desempenho" :disabled="processing"><Spinner v-if="processing" /> {{ modal === 'avaliar' ? $t('Guardar') : $t('Homologar') }}</button>
        </template>
    </Modal>
</template>
