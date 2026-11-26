<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import api from '../api';
import EmptyState from '../components/EmptyState.vue';
import Field from '../components/Field.vue';
import Icon from '../components/Icon.vue';
import Loading from '../components/Loading.vue';
import Modal from '../components/Modal.vue';
import PageHeader from '../components/PageHeader.vue';
import Spinner from '../components/Spinner.vue';
import { confirmar, useForm } from '../composables/useForm';
import { localeIntl, t } from '../i18n';
import { auth } from '../stores/auth';
import { formatDataHora, opcoesDe, paraDatetimeLocal, rotulo } from '../utils';

/**
 * Agenda escolar: eventos do mês (reuniões, actividades, avaliações, exames, feriados), com actas.
 */
const TIPOS = opcoesDe(['reuniao', 'actividade', 'avaliacao', 'exame', 'feriado', 'ferias', 'outro']);
const PUBLICOS = opcoesDe(['todos', 'funcionarios', 'professores', 'alunos', 'encarregados']);
const CORES = { reuniao: 'primary', actividade: 'success', avaliacao: 'warning', exame: 'danger', feriado: 'secondary', ferias: 'info', outro: 'dark' };

const mes = ref(new Date().toISOString().slice(0, 7));
const eventos = ref(null);
const modal = ref(false);
const editando = ref(null);
const { campos, errors, processing, reset, submit } = useForm();
const podeGerir = computed(() => auth.pode('agenda.gerir'));
const tituloMes = computed(() => new Date(`${mes.value}-01T12:00:00`).toLocaleDateString(localeIntl(), { month: 'long', year: 'numeric' }));

async function carregar() {
    const [ano, numero] = mes.value.split('-').map(Number);
    const fim = new Date(ano, numero, 0).getDate();
    eventos.value = (await api.get('/agenda', { params: { inicio: `${mes.value}-01`, fim: `${mes.value}-${String(fim).padStart(2, '0')}` } })).data.data;
}

onMounted(carregar);
watch(mes, carregar);

function mudarMes(delta) {
    const [ano, numero] = mes.value.split('-').map(Number);
    const data = new Date(ano, numero - 1 + delta, 1);
    mes.value = `${data.getFullYear()}-${String(data.getMonth() + 1).padStart(2, '0')}`;
}

function abrir(evento = null) {
    editando.value = evento;
    reset({
        titulo: evento?.titulo ?? '', tipo: evento?.tipo ?? 'actividade', inicio: paraDatetimeLocal(evento?.inicio) || `${mes.value}-01T08:00`,
        fim: paraDatetimeLocal(evento?.fim), local: evento?.local ?? '', descricao: evento?.descricao ?? '', publico: evento?.publico ?? 'todos', acta: evento?.acta ?? '',
    });
    modal.value = true;
}

async function guardar() {
    const corpo = (dados) => ({ ...dados, fim: dados.fim || null });
    if (await submit((dados) => (editando.value ? api.put(`/agenda/${editando.value.id}`, corpo(dados)) : api.post('/agenda', corpo(dados))), t('Evento guardado.'))) {
        modal.value = false;
        carregar();
    }
}

async function eliminar(evento) {
    if (await confirmar(t('Eliminar o evento {titulo}?', { titulo: evento.titulo }), () => api.delete(`/agenda/${evento.id}`))) carregar();
}
</script>

<template>
    <PageHeader :title="$t('Agenda escolar')" :subtitle="$t('Reuniões, actividades, avaliações, exames e feriados.')">
        <button v-if="podeGerir" class="btn btn-primary" @click="abrir()"><Icon name="plus" :size="16" /> {{ $t('Novo evento') }}</button>
    </PageHeader>
    <div class="d-flex align-items-center gap-2 mb-3">
        <button class="btn btn-light btn-sm" @click="mudarMes(-1)"><Icon name="back" :size="16" /></button>
        <h2 class="h6 fw-semibold mb-0 text-capitalize" style="min-width: 12rem">{{ tituloMes }}</h2>
        <button class="btn btn-light btn-sm" @click="mudarMes(1)"><Icon name="arrow" :size="16" /></button>
    </div>
    <Loading v-if="!eventos" />
    <div v-else class="card">
        <div class="list-group list-group-flush">
            <div v-for="evento in eventos" :key="evento.id" class="list-group-item d-flex gap-3">
                <div class="text-center" style="min-width: 3.5rem">
                    <p class="h5 fw-semibold mb-0">{{ new Date(evento.inicio).getDate() }}</p>
                    <p class="text-xxs text-body-secondary mb-0">{{ new Date(evento.inicio).toLocaleTimeString(localeIntl(), { hour: '2-digit', minute: '2-digit' }) }}</p>
                </div>
                <div class="flex-grow-1 min-w-0">
                    <p class="fw-medium mb-0">{{ evento.titulo }} <span class="badge ms-1" :class="`text-bg-${CORES[evento.tipo]}`">{{ rotulo(evento.tipo) }}</span></p>
                    <p class="text-xs text-body-secondary mb-0">
                        {{ evento.local ?? '' }}<template v-if="evento.fim"> · {{ $t('até {data}', { data: formatDataHora(evento.fim) }) }}</template> · {{ $t('Para: {publico}', { publico: rotulo(evento.publico) }) }}
                    </p>
                    <p v-if="evento.descricao" class="small mb-0 mt-1">{{ evento.descricao }}</p>
                    <details v-if="evento.acta" class="small mt-1"><summary>{{ $t('Acta') }}</summary><p class="mb-0" style="white-space: pre-wrap">{{ evento.acta }}</p></details>
                </div>
                <div v-if="podeGerir" class="text-nowrap">
                    <button class="btn btn-sm btn-light" :title="$t('Editar')" @click="abrir(evento)"><Icon name="edit" :size="16" /></button>
                    <button class="btn btn-sm btn-light text-danger" :title="$t('Eliminar')" @click="eliminar(evento)"><Icon name="trash" :size="16" /></button>
                </div>
            </div>
        </div>
        <EmptyState v-if="!eventos.length" :message="$t('Sem eventos neste mês.')" />
    </div>

    <Modal v-if="modal" :title="editando ? $t('Editar evento') : $t('Novo evento')" size="lg" @close="modal = false">
        <form id="form-evento" class="row g-3" @submit.prevent="guardar">
            <div class="col-md-8"><Field v-model="campos.titulo" :label="$t('Título')" :error="errors.titulo" required /></div>
            <div class="col-md-4"><Field v-model="campos.tipo" :label="$t('Tipo')" :options="TIPOS" required /></div>
            <div class="col-md-6"><Field v-model="campos.inicio" type="datetime-local" :label="$t('Início')" :error="errors.inicio" required /></div>
            <div class="col-md-6"><Field v-model="campos.fim" type="datetime-local" :label="$t('Fim')" :error="errors.fim" /></div>
            <div class="col-md-6"><Field v-model="campos.local" :label="$t('Local')" /></div>
            <div class="col-md-6"><Field v-model="campos.publico" :label="$t('Público')" :options="PUBLICOS" required /></div>
            <div class="col-12"><Field v-model="campos.descricao" type="textarea" :rows="2" :label="$t('Descrição')" /></div>
            <div v-if="campos.tipo === 'reuniao'" class="col-12"><Field v-model="campos.acta" type="textarea" :rows="6" :label="$t('Acta da reunião')" /></div>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = false">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-evento" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Guardar') }}</button>
        </template>
    </Modal>
</template>
