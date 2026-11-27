<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import Tabs from '../../components/Tabs.vue';
import MapaFrequencia from '../../components/pedagogico/MapaFrequencia.vue';
import DecEditor from '../../components/pedagogico/DecEditor.vue';
import { useForm } from '../../composables/useForm';
import Spinner from '../../components/Spinner.vue';
import { t } from '../../i18n';
import { rotuloClasse } from '../../ensino';
import { auth } from '../../stores/auth';
import { formatDate, hoje } from '../../utils';

const route = useRoute();
const router = useRouter();
const td = ref(null);
// "pauta" era o nome antigo do separador do DEC (endereços guardados continuam a funcionar).
const tab = ref(route.query.tab === 'pauta' ? 'dec' : (route.query.tab ?? 'aulas'));
const modal = ref(false);
const { campos, errors, processing, reset, submit } = useForm();

const ehProfessor = computed(() => td.value && auth.user.professor_id === td.value.professor_id);
const podeAcompanhar = computed(() => ehProfessor.value || auth.pode('pedagogico.supervisionar', 'pautas.ver'));

const tabs = computed(() => {
    const lista = [{ value: 'aulas', label: t('Aulas'), count: td.value?.aulas.length }];
    if (podeAcompanhar.value) {
        lista.push({ value: 'dec', label: 'DEC' }, { value: 'frequencia', label: t('Frequência') });
    }
    return lista;
});

async function carregar() {
    td.value = (await api.get(`/turma-disciplinas/${route.params.id}`)).data.data;
}
onMounted(carregar);

function novaAula() {
    reset({ titulo: '', descricao: '', data: hoje() });
    modal.value = true;
}

async function criarAula() {
    let criada = null;
    const ok = await submit(async (dados) => {
        criada = (await api.post(`/turma-disciplinas/${td.value.id}/aulas`, dados)).data.data;
    }, t('Aula criada. Adicione conteúdos, materiais e tarefas.'));
    if (ok) router.push({ name: 'aula', params: { id: criada.id } });
}

const voltar = computed(() => (auth.isGestao ? { name: 'turma', params: { id: td.value?.turma.id } } : { name: 'minhas-turmas' }));
</script>

<template>
    <Loading v-if="!td" />
    <template v-else>
        <PageHeader
            :title="td.disciplina.nome"
            :subtitle="`${td.turma.nome} · ${rotuloClasse(td.turma.classe)} · ${td.professor?.name ?? $t('Professor por atribuir')}`"
        >
            <template #breadcrumb>
                <RouterLink :to="voltar" class="d-inline-flex align-items-center gap-1 small text-body-secondary text-decoration-none mb-1">
                    <Icon name="back" :size="14" /> {{ auth.isGestao ? td.turma.nome : auth.isAreaAluno ? $t('Disciplinas') : $t('Minhas turmas') }}
                </RouterLink>
            </template>
            <button v-if="ehProfessor && tab === 'aulas'" class="btn btn-primary" @click="novaAula"><Icon name="plus" :size="16" /> {{ $t('Nova aula') }}</button>
        </PageHeader>

        <Tabs v-model="tab" :tabs="tabs" />

        <div v-if="tab === 'aulas'">
            <div v-if="!td.aulas.length" class="card"><EmptyState :message="$t('Ainda não há aulas registadas.')" /></div>
            <ol v-else class="list-unstyled position-relative border-start ps-4 ms-2 d-grid gap-3 mb-0">
                <li v-for="aula in td.aulas" :key="aula.id" class="position-relative">
                    <span
                        class="position-absolute rounded-circle border border-2 border-white"
                        style="width: 0.75rem; height: 0.75rem; top: 1.1rem; left: -1.92rem"
                        :class="aula.data_aula > hoje() ? 'bg-secondary-subtle' : 'bg-brand'"
                    />
                    <RouterLink :to="{ name: 'aula', params: { id: aula.id } }" class="card card-body text-decoration-none text-body">
                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                            <div class="min-w-0">
                                <p class="text-xs fw-medium text-body-secondary mb-0">
                                    {{ formatDate(aula.data_aula) }}
                                    <span v-if="aula.data_aula > hoje()" class="badge text-bg-light border ms-2">{{ $t('Agendada') }}</span>
                                </p>
                                <p class="fw-semibold mb-0 mt-1">{{ aula.titulo }}</p>
                                <p v-if="aula.descricao" class="small text-body-secondary mt-1 mb-0 text-truncate">{{ aula.descricao }}</p>
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                <span class="badge text-bg-light border" :title="$t('Conteúdos')"><Icon name="text" :size="12" /> {{ aula.conteudos_count }}</span>
                                <span class="badge text-bg-light border" :title="$t('Materiais')"><Icon name="file" :size="12" /> {{ aula.materiais_count }}</span>
                                <span class="badge text-bg-light border" :title="$t('Tarefas')"><Icon name="tasks" :size="12" /> {{ aula.tarefas_count }}</span>
                                <span v-if="podeAcompanhar" class="badge" :class="aula.presencas_count ? 'text-bg-success' : 'text-bg-warning'">
                                    {{ aula.presencas_count ? $t('Presenças registadas') : $t('Sem presenças') }}
                                </span>
                            </div>
                        </div>
                    </RouterLink>
                </li>
            </ol>
        </div>

        <DecEditor v-else-if="tab === 'dec'" :turma-disciplina-id="td.id" />
        <MapaFrequencia v-else-if="tab === 'frequencia'" :turma-disciplina-id="td.id" />

        <Modal v-if="modal" :title="$t('Nova aula')" @close="modal = false">
            <form id="form-aula" class="d-grid gap-3" @submit.prevent="criarAula">
                <Field v-model="campos.titulo" :label="$t('Título / sumário')" :error="errors.titulo" required />
                <Field v-model="campos.data" :label="$t('Data')" type="date" :error="errors.data" required />
                <Field v-model="campos.descricao" :label="$t('Descrição')" type="textarea" :error="errors.descricao" />
            </form>
            <template #footer>
                <button class="btn btn-outline-secondary" @click="modal = false">{{ $t('Cancelar') }}</button>
                <button class="btn btn-primary" form="form-aula" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Criar aula') }}</button>
            </template>
        </Modal>
    </template>
</template>
