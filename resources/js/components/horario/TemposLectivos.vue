<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../../api';
import { confirmar, useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { minutos } from '../../utils';
import EmptyState from '../EmptyState.vue';
import Field from '../Field.vue';
import Icon from '../Icon.vue';
import Loading from '../Loading.vue';
import Modal from '../Modal.vue';
import Spinner from '../Spinner.vue';

/**
 * Gestão dos tempos lectivos de cada turno (administrador).
 */
const tempos = ref(null);
const modal = ref(false);
const editando = ref(null);
const { campos, errors, processing, reset, submit } = useForm();

const turnos = computed(() => auth.opcoes?.turnos ?? ['Manhã', 'Tarde', 'Noite'].map((turno) => ({ value: turno, label: t(turno) })));

const porTurno = computed(() =>
    turnos.value.map((turno) => ({
        ...turno,
        tempos: (tempos.value ?? []).filter((tempo) => tempo.turno === turno.value).sort((a, b) => a.numero - b.numero),
    })),
);

async function carregar() {
    tempos.value = (await api.get('/tempos-lectivos')).data.data;
}

onMounted(carregar);

function somarMinutos(hora, mais) {
    const total = minutos(hora) + mais;
    return `${String(Math.floor(total / 60) % 24).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`;
}

/**
 * Sugere o próximo tempo do turno: número seguinte, a começar 5 minutos após o último e com 45 minutos.
 */
function abrir(turno, tempo = null) {
    editando.value = tempo;
    if (tempo) {
        reset({ turno: tempo.turno, numero: tempo.numero, hora_inicio: tempo.hora_inicio, hora_fim: tempo.hora_fim });
    } else {
        const ultimo = porTurno.value.find((grupo) => grupo.value === turno).tempos.at(-1);
        const inicio = ultimo ? somarMinutos(ultimo.hora_fim, 5) : { Manhã: '07:00', Tarde: '12:30', Noite: '17:45' }[turno] ?? '07:00';
        reset({ turno, numero: (ultimo?.numero ?? 0) + 1, hora_inicio: inicio, hora_fim: somarMinutos(inicio, 45) });
    }
    modal.value = true;
}

async function guardar() {
    const ok = await submit(
        (dados) => (editando.value ? api.put(`/tempos-lectivos/${editando.value.id}`, dados) : api.post('/tempos-lectivos', dados)),
        editando.value ? t('Tempo lectivo actualizado.') : t('Tempo lectivo criado.'),
    );
    if (ok) {
        modal.value = false;
        carregar();
    }
}

async function eliminar(tempo) {
    if (await confirmar(t('Eliminar o {n}.º tempo do turno {turno} ({inicio}–{fim})?', { n: tempo.numero, turno: t(tempo.turno), inicio: tempo.hora_inicio, fim: tempo.hora_fim }), () => api.delete(`/tempos-lectivos/${tempo.id}`))) carregar();
}
</script>

<template>
    <Loading v-if="!tempos" />
    <div v-else class="row g-3">
        <div v-for="turno in porTurno" :key="turno.value" class="col-lg-4">
            <div class="card h-100">
                <div class="card-header bg-surface d-flex align-items-center justify-content-between py-3">
                    <div>
                        <h3 class="small fw-semibold mb-0">{{ turno.label }}</h3>
                        <p class="text-xs text-body-secondary mb-0">
                            {{ $t('{n} tempos', { n: turno.tempos.length }) }}
                            <template v-if="turno.tempos.length">· {{ turno.tempos[0].hora_inicio }}–{{ turno.tempos.at(-1).hora_fim }}</template>
                        </p>
                    </div>
                    <button class="btn btn-outline-secondary btn-sm" @click="abrir(turno.value)"><Icon name="plus" :size="14" /> {{ $t('Tempo') }}</button>
                </div>
                <ul class="list-group list-group-flush">
                    <li v-for="tempo in turno.tempos" :key="tempo.id" class="list-group-item d-flex align-items-center gap-2 py-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary text-xs fw-semibold" style="width: 1.75rem; height: 1.75rem">
                            {{ tempo.numero }}
                        </span>
                        <span class="flex-grow-1 font-monospace small">{{ tempo.hora_inicio }} – {{ tempo.hora_fim }}</span>
                        <span v-if="tempo.horarios_count" class="badge text-bg-light border" :title="$t('{n} aulas no horário', { n: tempo.horarios_count })">
                            {{ $t('{n} aulas', { n: tempo.horarios_count }) }}
                        </span>
                        <button class="btn btn-sm btn-light" :title="$t('Editar')" @click="abrir(turno.value, tempo)"><Icon name="edit" :size="14" /></button>
                        <button class="btn btn-sm btn-light text-danger" :title="$t('Eliminar')" @click="eliminar(tempo)"><Icon name="trash" :size="14" /></button>
                    </li>
                </ul>
                <EmptyState v-if="!turno.tempos.length" :message="$t('Sem tempos definidos.')" />
            </div>
        </div>

        <Modal v-if="modal" :title="editando ? $t('Editar tempo lectivo') : $t('Novo tempo lectivo')" size="sm" @close="modal = false">
            <form id="form-tempo" class="row g-3" @submit.prevent="guardar">
                <div class="col-6"><Field v-model="campos.turno" :label="$t('Turno')" :options="turnos" :error="errors.turno" required /></div>
                <div class="col-6"><Field v-model="campos.numero" type="number" :label="$t('N.º do tempo')" :error="errors.numero" required /></div>
                <div class="col-6"><Field v-model="campos.hora_inicio" type="time" :label="$t('Início')" :error="errors.hora_inicio" required /></div>
                <div class="col-6"><Field v-model="campos.hora_fim" type="time" :label="$t('Fim')" :error="errors.hora_fim" required /></div>
            </form>
            <template #footer>
                <button class="btn btn-outline-secondary" @click="modal = false">{{ $t('Cancelar') }}</button>
                <button class="btn btn-primary" form="form-tempo" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Guardar') }}</button>
            </template>
        </Modal>
    </div>
</template>
