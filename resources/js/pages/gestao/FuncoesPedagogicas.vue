<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { parseError } from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import Spinner from '../../components/Spinner.vue';
import Tabs from '../../components/Tabs.vue';
import { confirmar } from '../../composables/useForm';
import { estruturaEnsino } from '../../ensino';
import { t } from '../../i18n';
import { notify } from '../../stores/toast';
import { formatDate } from '../../utils';

/**
 * Funções pedagógicas: coordenadores do ciclo, coordenadores de classe, delegados de disciplina e
 * directores de turma. O Director Adjunto Pedagógico de cada ciclo vê e atribui as do seu ciclo
 * (as classes, turmas e ciclos oferecidos são só os do seu âmbito). O separador aberto fica no
 * endereço (?funcao=director_turma).
 */
const route = useRoute();
const router = useRouter();

const abas = computed(() => [
    { value: 'coordenador_ciclo', label: t('Coordenador do ciclo') },
    { value: 'coordenador_classe', label: t('Coordenador de classe') },
    { value: 'delegado_disciplina', label: t('Delegado de disciplina') },
    { value: 'director_turma', label: t('Directores de turma') },
]);
const funcao = computed({
    get: () => (abas.value.some((aba) => aba.value === route.query.funcao) ? route.query.funcao : 'coordenador_ciclo'),
    set: (valor) => router.replace({ query: { funcao: valor } }),
});

const opcoes = ref(null);
const professores = ref([]);
const lista = ref([]);
const carregando = ref(true);
const erro = ref(null);

const classesDoAmbito = computed(() => opcoes.value?.classes_do_ambito ?? null);
const noAmbito = (classes) => !classesDoAmbito.value || (classes.length > 0 && classes.every((classe) => classesDoAmbito.value.includes(classe)));
const rotuloAmbito = computed(() => (classesDoAmbito.value?.length ? t('O seu âmbito: {de}.ª a {ate}.ª classe.', { de: Math.min(...classesDoAmbito.value), ate: Math.max(...classesDoAmbito.value) }) : null));

onMounted(async () => {
    try {
        const [dadosOpcoes, dadosProfessores] = await Promise.all([api.get('/professores/opcoes-funcoes'), api.get('/professores', { params: { todos: 1 } })]);
        opcoes.value = dadosOpcoes.data.data;
        professores.value = dadosProfessores.data.data;
    } catch (error) {
        erro.value = parseError(error).message;
    }
    buscar();
});

async function buscar() {
    carregando.value = true;
    erro.value = null;
    try {
        lista.value = (await api.get('/funcoes-pedagogicas', { params: { funcao: funcao.value } })).data.data;
    } catch (error) {
        erro.value = parseError(error).message;
    } finally {
        carregando.value = false;
    }
}
watch(funcao, buscar);

/** Ex.: "I Ciclo · Ensino Secundário", "8.ª classe", "Matemática · I Ciclo", "Turma 8.ª A". */
function descrever(item) {
    if (item.turma) return t('Turma {turma}', { turma: item.turma.nome });
    if (funcao.value === 'coordenador_classe') return t('{n}.ª classe', { n: item.classe });
    const ciclo = [item.ciclo_label, item.nivel_label].filter(Boolean).join(' · ');
    return item.disciplina ? [item.disciplina.nome, ciclo].filter(Boolean).join(' — ') : ciclo || '—';
}

/* ---------- Atribuir ---------- */
const modal = ref(false);
const nova = reactive({ professor_id: null, nivel: null, ciclo: null, classe: null, disciplina_id: null, turma_id: null });
const erros = ref({});
const aGuardar = ref(false);

const opcoesProfessores = computed(() => professores.value.map((p) => ({ value: p.id, label: p.disciplinas?.length ? `${p.name} — ${p.disciplinas.map((d) => d.nome).join(', ')}` : p.name })));
const niveis = computed(() => estruturaEnsino().filter((nivel) => nivel.ciclos.some((ciclo) => noAmbito(ciclo.classes))).map((nivel) => ({ value: nivel.nivel, label: nivel.label })));
const ciclos = computed(() => (estruturaEnsino().find((nivel) => nivel.nivel === nova.nivel)?.ciclos ?? []).filter((ciclo) => noAmbito(ciclo.classes)).map((ciclo) => ({ value: ciclo.ciclo, label: ciclo.label })));
const classes = computed(() => estruturaEnsino().flatMap((nivel) => nivel.ciclos.flatMap((ciclo) => ciclo.classes))
    .filter((classe, i, todas) => todas.indexOf(classe) === i && noAmbito([classe])).sort((a, b) => a - b)
    .map((classe) => ({ value: classe, label: t('{n}.ª classe', { n: classe }) })));
const turmas = computed(() => (opcoes.value?.turmas ?? []).map((turma) => ({ value: turma.id, label: turma.nome })));
const disciplinas = computed(() => (opcoes.value?.disciplinas ?? []).map((d) => ({ value: d.id, label: d.nome })));

function abrir() {
    Object.assign(nova, { professor_id: null, nivel: niveis.value.length === 1 ? niveis.value[0].value : null, ciclo: null, classe: null, disciplina_id: null, turma_id: null });
    if (nova.nivel && ciclos.value.length === 1) nova.ciclo = ciclos.value[0].value;
    erros.value = {};
    modal.value = true;
}
watch(() => nova.nivel, () => {
    if (!ciclos.value.some((c) => c.value === nova.ciclo)) nova.ciclo = ciclos.value.length === 1 ? ciclos.value[0].value : null;
});

async function atribuir() {
    aGuardar.value = true;
    erros.value = {};
    const campos = {
        coordenador_ciclo: ['nivel', 'ciclo'],
        coordenador_classe: ['classe'],
        delegado_disciplina: ['disciplina_id', 'nivel', 'ciclo'],
        director_turma: ['turma_id'],
    }[funcao.value];
    try {
        await api.post('/funcoes-pedagogicas', { professor_id: nova.professor_id, funcao: funcao.value, ...Object.fromEntries(campos.map((c) => [c, nova[c]])) });
        notify(t('Função atribuída.'));
        modal.value = false;
        buscar();
    } catch (error) {
        const { message, errors } = parseError(error);
        // As regras da função vêm como funcoes.0.campo.
        erros.value = Object.fromEntries(Object.entries(errors).map(([chave, texto]) => [chave.replace(/^funcoes\.0\./, ''), texto]));
        notify(erros.value.funcao ?? (Object.keys(errors).length ? t('Verifique os campos assinalados.') : message), 'error');
    } finally {
        aGuardar.value = false;
    }
}

async function retirar(item) {
    const pergunta = t('Retirar a função a {nome} ({ambito})?', { nome: item.professor, ambito: descrever(item) });
    if (await confirmar(pergunta, () => api.delete(`/funcoes-pedagogicas/${item.id}`), t('Função retirada.'))) buscar();
}
</script>

<template>
    <PageHeader :title="$t('Funções')" :subtitle="rotuloAmbito ?? $t('Coordenadores do ciclo e de classe, delegados de disciplina e directores de turma.')">
        <button class="btn btn-primary" :disabled="!opcoes" @click="abrir"><Icon name="plus" :size="16" /> {{ $t('Atribuir') }}</button>
    </PageHeader>

    <Tabs v-model="funcao" :tabs="abas" />

    <div class="card">
        <div v-if="erro" class="alert alert-danger m-3 mb-0" role="alert">{{ erro }}</div>
        <Loading v-if="carregando" />
        <template v-else>
            <EmptyState v-if="!lista.length" :message="$t('Ninguém tem ainda esta função. Use «Atribuir».')" />
            <div v-else class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ $t('Professor') }}</th>
                            <th>{{ $t('Âmbito') }}</th>
                            <th>{{ $t('Desde') }}</th>
                            <th class="text-end">{{ $t('Acções') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in lista" :key="item.id">
                            <td>
                                <p class="fw-medium mb-0">{{ item.professor }}</p>
                                <p class="text-xs text-body-secondary mb-0">{{ item.email }}</p>
                            </td>
                            <td>{{ descrever(item) }}</td>
                            <td class="small text-nowrap">{{ formatDate(item.desde) }}</td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-light text-danger" :title="$t('Retirar')" :aria-label="$t('Retirar')" @click="retirar(item)"><Icon name="trash" :size="15" /></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </div>

    <Modal v-if="modal" :title="$t('Atribuir: {funcao}', { funcao: abas.find((a) => a.value === funcao)?.label })" @close="modal = false">
        <form id="form-funcao" class="row g-3" @submit.prevent="atribuir">
            <div class="col-12">
                <Field v-model="nova.professor_id" :label="$t('Professor')" :options="opcoesProfessores" :error="erros.professor_id" required />
                <p v-if="!opcoesProfessores.length" class="small text-warning-emphasis mt-1 mb-0">{{ $t('Não há professores com aulas nas turmas do seu âmbito.') }}</p>
            </div>
            <template v-if="funcao === 'coordenador_ciclo' || funcao === 'delegado_disciplina'">
                <div v-if="funcao === 'delegado_disciplina'" class="col-12"><Field v-model="nova.disciplina_id" :label="$t('Disciplina')" :options="disciplinas" :error="erros.disciplina_id" required /></div>
                <div class="col-sm-6"><Field v-model="nova.nivel" :label="$t('Nível de ensino')" :options="niveis" :error="erros.nivel" required /></div>
                <div class="col-sm-6"><Field v-model="nova.ciclo" :label="$t('Ciclo')" :options="ciclos" :error="erros.ciclo" required /></div>
            </template>
            <div v-else-if="funcao === 'coordenador_classe'" class="col-12"><Field v-model="nova.classe" :label="$t('Classe')" :options="classes" :error="erros.classe" required /></div>
            <div v-else class="col-12">
                <Field v-model="nova.turma_id" :label="$t('Turma')" :options="turmas" :error="erros.turma_id" required />
                <p v-if="!turmas.length" class="small text-warning-emphasis mt-1 mb-0">{{ $t('Não há turmas do seu âmbito no ano lectivo corrente.') }}</p>
            </div>
            <p v-if="erros.funcao" class="col-12 small text-danger mb-0" role="alert">{{ erros.funcao }}</p>
            <p class="col-12 small text-body-secondary mb-0">{{ $t('O professor recebe o perfil da função (com o acesso do respectivo âmbito).') }}</p>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = false">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-funcao" :disabled="aGuardar"><Spinner v-if="aGuardar" /> {{ $t('Atribuir') }}</button>
        </template>
    </Modal>
</template>
