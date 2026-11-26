<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import Tabs from '../../components/Tabs.vue';
import EditorHorario from '../../components/horario/EditorHorario.vue';
import HorarioProfessor from '../../components/horario/HorarioProfessor.vue';
import MapaCargaHoraria from '../../components/horario/MapaCargaHoraria.vue';
import TemposLectivos from '../../components/horario/TemposLectivos.vue';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';

const route = useRoute();
const router = useRouter();

const tabs = computed(() => [
    { value: 'turmas', label: t('Horário das turmas') },
    { value: 'professores', label: t('Horário dos professores') },
    { value: 'carga', label: t('Carga horária') },
    ...(auth.pode('tempos_lectivos.gerir') ? [{ value: 'tempos', label: t('Tempos lectivos') }] : []),
]);

const tab = ref(tabs.value.some((separador) => separador.value === route.query.tab) ? route.query.tab : 'turmas');
const turmas = ref([]);
const professores = ref([]);
const turmaId = ref(route.query.turma ? Number(route.query.turma) : null);
const professorId = ref(route.query.professor ? Number(route.query.professor) : null);
const horarioProfessor = ref(null);
const aCarregarProfessor = ref(false);

// Mantém o separador e a selecção no URL (permite partilhar ou recarregar a página).
watch([tab, turmaId, professorId], () => {
    router.replace({ query: { tab: tab.value, turma: turmaId.value ?? undefined, professor: professorId.value ?? undefined } });
});

watch(professorId, carregarProfessor);

onMounted(async () => {
    const [respostaTurmas, respostaProfessores] = await Promise.all([api.get('/turmas'), api.get('/professores', { params: { todos: 1 } })]);
    turmas.value = respostaTurmas.data.data;
    professores.value = respostaProfessores.data.data;
    if (!turmaId.value && turmas.value.length) turmaId.value = turmas.value[0].id;
    if (professorId.value) carregarProfessor();
});

async function carregarProfessor() {
    if (!professorId.value) {
        horarioProfessor.value = null;
        return;
    }
    aCarregarProfessor.value = true;
    try {
        horarioProfessor.value = (await api.get(`/professores/${professorId.value}/horario`)).data.data;
    } finally {
        aCarregarProfessor.value = false;
    }
}

function verProfessor(id) {
    professorId.value = id;
    tab.value = 'professores';
}

function imprimir() {
    window.print();
}
</script>

<template>
    <PageHeader :title="$t('Horários')" :subtitle="$t('Grelha semanal das turmas, horário de cada professor e levantamento da carga horária.')">
        <button v-if="tab !== 'tempos'" class="btn btn-outline-secondary" @click="imprimir"><Icon name="print" :size="16" /> {{ $t('Imprimir') }}</button>
    </PageHeader>

    <Tabs v-model="tab" :tabs="tabs" />

    <template v-if="tab === 'turmas'">
        <div class="no-print d-flex flex-wrap gap-1 mb-3">
            <button
                v-for="turma in turmas"
                :key="turma.id"
                type="button"
                class="btn btn-sm rounded-pill"
                :class="turmaId === turma.id ? 'btn-primary' : 'btn-outline-secondary'"
                @click="turmaId = turma.id"
            >
                {{ turma.nome }} <span class="opacity-75">· {{ turma.turno ? $t(turma.turno) : '—' }}</span>
            </button>
        </div>
        <EditorHorario v-if="turmaId" :key="turmaId" :turma-id="turmaId" />
        <div v-else class="card"><EmptyState :message="$t('Não há turmas no ano lectivo corrente.')" /></div>
    </template>

    <template v-else-if="tab === 'professores'">
        <div class="no-print mb-3" style="max-width: 28rem">
            <select v-model="professorId" class="form-select" :aria-label="$t('Professor')">
                <option :value="null">{{ $t('— Seleccione um professor —') }}</option>
                <option v-for="p in professores" :key="p.id" :value="p.id">{{ p.name }}{{ p.especialidade ? ` — ${p.especialidade}` : '' }}</option>
            </select>
        </div>
        <Loading v-if="aCarregarProfessor" />
        <div v-else-if="horarioProfessor" class="card card-body p-2">
            <p class="small text-body-secondary px-1 mb-2">
                <strong class="text-body-emphasis">{{ horarioProfessor.professor.name }}</strong> ·
                {{ $t('{n} tempos lectivos por semana', { n: horarioProfessor.total_tempos }) }}
            </p>
            <HorarioProfessor v-if="horarioProfessor.tempos.length" :dados="horarioProfessor" />
            <EmptyState v-else :message="$t('Este professor ainda não tem turmas com tempos lectivos definidos.')" />
        </div>
        <div v-else class="card"><EmptyState :message="$t('Seleccione um professor para ver o seu horário semanal.')" /></div>
    </template>

    <MapaCargaHoraria v-else-if="tab === 'carga'" @ver-professor="verProfessor" />

    <TemposLectivos v-else-if="tab === 'tempos'" />
</template>
