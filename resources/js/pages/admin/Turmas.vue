<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import api from '../../api';
import FiltroActivo from '../../components/FiltroActivo.vue';
import EmptyState from '../../components/EmptyState.vue';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import Spinner from '../../components/Spinner.vue';
import { useForm, useLista } from '../../composables/useForm';
import { classesDaEscola, estruturaEnsino, opcoesClasse } from '../../ensino';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';

const { itens, carregando, carregar } = useLista();
const anos = ref([]);
const disciplinas = ref([]);
const anoId = ref(auth.opcoes?.ano_lectivo?.id ?? null);
const modal = ref(false);
const { campos, errors, processing, reset, submit } = useForm();

const buscar = () => carregar(() => api.get('/turmas', { params: { ano_lectivo_id: anoId.value } }));

/** Filtro por nível de ensino ('primario') ou por ciclo ('primario:1'); vazio = todas. */
const filtroEnsino = ref('');

const filtros = computed(() =>
    estruturaEnsino().flatMap((nivel) => [
        { value: nivel.nivel, label: nivel.label },
        ...nivel.ciclos.map((ciclo) => ({ value: `${nivel.nivel}:${ciclo.ciclo}`, label: `${ciclo.label} · ${nivel.label}`, ciclo: true })),
    ]),
);

/** Classes indicadas no endereço (?classes=8,9), por exemplo a partir do menu de uma função. */
const route = useRoute();
const classesFiltro = computed(() => (route.query.classes ? String(route.query.classes).split(',').map(Number) : null));

const visiveis = computed(() =>
    itens.value.filter((turma) => {
        if (classesFiltro.value && !classesFiltro.value.includes(turma.classe)) return false;
        if (!filtroEnsino.value) return true;
        const [nivel, ciclo] = filtroEnsino.value.split(':');
        return turma.ensino?.nivel === nivel && (!ciclo || turma.ensino?.ciclo === Number(ciclo));
    }),
);

/**
 * Turmas agrupadas por nível de ensino e ciclo e, dentro de cada grupo, por classe.
 */
const grupos = computed(() => {
    const mapa = new Map();
    for (const turma of visiveis.value) {
        const chave = turma.ensino ? `${turma.ensino.nivel}:${turma.ensino.ciclo}` : 'outras';
        if (!mapa.has(chave)) {
            mapa.set(chave, {
                chave,
                titulo: turma.ensino ? `${turma.ensino.ciclo_label} · ${turma.ensino.nivel_label}` : t('Classes sem nível de ensino'),
                classes: {},
            });
        }
        (mapa.get(chave).classes[turma.classe] ??= []).push(turma);
    }
    return [...mapa.values()];
});

onMounted(async () => {
    buscar();
    disciplinas.value = (await api.get('/disciplinas')).data.data;
    if (auth.pode('turmas.gerir')) {
        anos.value = (await api.get('/anos-lectivos')).data.data;
    }
});

function nova() {
    reset({
        ano_lectivo_id: anoId.value,
        nome: '',
        classe: classesDaEscola().includes(10) ? 10 : classesDaEscola()[0],
        turno: 'Manhã',
        sala: '',
        disciplina_ids: disciplinas.value.map((d) => d.id),
    });
    modal.value = true;
}

async function guardar() {
    if (await submit((dados) => api.post('/turmas', dados), t('Turma criada.'))) {
        modal.value = false;
        buscar();
    }
}

const opcoesAno = computed(() => anos.value.map((a) => ({ value: a.id, label: `${a.ano}${a.activo ? ` (${t('activo')})` : ''}` })));
const classes = computed(() => opcoesClasse());
const turnos = computed(() => ['Manhã', 'Tarde', 'Noite'].map((turno) => ({ value: turno, label: t(turno) })));
</script>

<template>
    <PageHeader :title="$t('Turmas')" :subtitle="$t('Turmas do ano lectivo {ano}', { ano: auth.opcoes?.ano_lectivo?.ano ?? '' })">
        <select v-if="anos.length" v-model="anoId" class="form-select w-auto" @change="buscar">
            <option v-for="a in opcoesAno" :key="a.value" :value="a.value">{{ a.label }}</option>
        </select>
        <button v-if="auth.pode('turmas.gerir')" class="btn btn-primary" :disabled="!anoId" @click="nova"><Icon name="plus" :size="16" /> {{ $t('Nova turma') }}</button>
    </PageHeader>

    <FiltroActivo v-if="classesFiltro" :texto="$t('Só as turmas da {classes}.ª classe.', { classes: classesFiltro.join('.ª, ') })" :limpar="{ name: 'turmas' }" />

    <div v-if="!anoId" class="card">
        <EmptyState :message="$t('Não há ano lectivo activo. Crie e active um ano lectivo primeiro.')" />
    </div>
    <Loading v-else-if="carregando" />
    <div v-else-if="!itens.length" class="card"><EmptyState :message="$t('Ainda não há turmas neste ano lectivo.')" /></div>
    <div v-else class="d-grid gap-4">
        <div v-if="filtros.length" class="d-flex flex-wrap gap-2 no-print" role="group" :aria-label="$t('Filtrar por nível de ensino e ciclo')">
            <button type="button" class="btn btn-sm rounded-pill" :class="!filtroEnsino ? 'btn-primary' : 'btn-outline-secondary'" @click="filtroEnsino = ''">{{ $t('Todas') }}</button>
            <button
                v-for="opcao in filtros"
                :key="opcao.value"
                type="button"
                class="btn btn-sm rounded-pill"
                :class="filtroEnsino === opcao.value ? 'btn-primary' : opcao.ciclo ? 'btn-outline-secondary' : 'btn-outline-primary'"
                :aria-pressed="filtroEnsino === opcao.value"
                @click="filtroEnsino = opcao.value"
            >
                {{ opcao.label }}
            </button>
        </div>
        <div v-if="!grupos.length" class="card"><EmptyState :message="$t('Não há turmas neste nível de ensino ou ciclo.')" /></div>
        <section v-for="grupo in grupos" :key="grupo.chave" class="d-grid gap-3">
            <h2 class="h6 fw-semibold mb-0 border-bottom pb-2">{{ grupo.titulo }}</h2>
            <div v-for="(turmas, classe) in grupo.classes" :key="classe">
            <h3 class="small fw-semibold text-body-secondary mb-2">{{ $t('{n}.ª classe', { n: classe }) }}</h3>
            <div class="row g-3">
                <div v-for="turma in turmas" :key="turma.id" class="col-sm-6 col-lg-3">
                    <RouterLink :to="{ name: 'turma', params: { id: turma.id } }" class="card card-body h-100 text-decoration-none text-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <p class="fs-5 fw-semibold mb-0">{{ turma.nome }}</p>
                            <span class="badge text-bg-light border">{{ turma.turno ? $t(turma.turno) : '—' }}</span>
                        </div>
                        <p class="small text-body-secondary mt-2 mb-0">
                            {{ $t('{alunos} alunos · {disciplinas} disciplinas', { alunos: turma.alunos_count, disciplinas: turma.disciplinas_count }) }}
                        </p>
                        <p v-if="turma.sala" class="text-xs text-body-tertiary mb-0">{{ turma.sala }}</p>
                    </RouterLink>
                </div>
            </div>
            </div>
        </section>
    </div>

    <Modal v-if="modal" :title="$t('Nova turma')" @close="modal = false">
        <form id="form-turma" class="row g-3" @submit.prevent="guardar">
            <div class="col-sm-6"><Field v-model="campos.nome" :label="$t('Nome da turma')" :placeholder="$t('Ex.: 10ª A')" :error="errors.nome" required /></div>
            <div class="col-sm-6"><Field v-model="campos.classe" :label="$t('Classe')" :options="classes" :error="errors.classe" required /></div>
            <div class="col-sm-6"><Field v-model="campos.turno" :label="$t('Turno')" :options="turnos" :error="errors.turno" /></div>
            <div class="col-sm-6"><Field v-model="campos.sala" :label="$t('Sala')" :error="errors.sala" /></div>
            <div v-if="opcoesAno.length" class="col-sm-6">
                <Field v-model="campos.ano_lectivo_id" :label="$t('Ano lectivo')" :options="opcoesAno" :error="errors.ano_lectivo_id" required />
            </div>
            <fieldset class="col-12">
                <legend class="form-label small fw-medium mb-1">{{ $t('Disciplinas do plano de estudos') }}</legend>
                <div class="row row-cols-2 g-1 border rounded-3 p-2 mx-0 overflow-y-auto" style="max-height: 12rem">
                    <div v-for="d in disciplinas" :key="d.id" class="form-check col ps-4">
                        <input :id="`disc-${d.id}`" v-model="campos.disciplina_ids" type="checkbox" :value="d.id" class="form-check-input" />
                        <label :for="`disc-${d.id}`" class="form-check-label small">{{ d.nome }}</label>
                    </div>
                </div>
                <p class="form-text text-xs mt-1 mb-0">{{ $t('Os professores são atribuídos depois, no detalhe da turma.') }}</p>
            </fieldset>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = false">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-turma" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Criar turma') }}</button>
        </template>
    </Modal>
</template>
