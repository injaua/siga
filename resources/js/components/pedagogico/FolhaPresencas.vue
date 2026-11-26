<script setup>
import { computed, onMounted, ref } from 'vue';
import api, { parseError } from '../../api';
import { t } from '../../i18n';
import { notify } from '../../stores/toast';
import EmptyState from '../EmptyState.vue';
import Loading from '../Loading.vue';
import Spinner from '../Spinner.vue';

/**
 * Registo de presenças de uma aula (por aluno).
 */
const props = defineProps({
    aulaId: { type: Number, required: true },
    podeEditar: { type: Boolean, default: false },
});

const linhas = ref(null);
const aGuardar = ref(false);

const estados = computed(() => [
    { value: 'presente', label: t('P'), titulo: t('Presente'), cor: 'success' },
    { value: 'atraso', label: t('A'), titulo: t('Atraso'), cor: 'warning' },
    { value: 'falta', label: t('F'), titulo: t('Falta'), cor: 'danger' },
    { value: 'falta_justificada', label: t('FJ'), titulo: t('Falta justificada'), cor: 'secondary' },
]);

onMounted(async () => {
    linhas.value = (await api.get(`/aulas/${props.aulaId}/presencas`)).data.data;
});

const registado = computed(() => linhas.value?.some((linha) => linha.status));
const contagem = computed(() => Object.fromEntries(estados.value.map((estado) => [estado.value, linhas.value?.filter((linha) => linha.status === estado.value).length ?? 0])));

function todosPresentes() {
    linhas.value.forEach((linha) => {
        if (!linha.status) linha.status = 'presente';
    });
}

async function guardar() {
    const presencas = linhas.value.filter((linha) => linha.status).map(({ aluno_id, status, observacao }) => ({ aluno_id, status, observacao }));
    if (!presencas.length) {
        notify(t('Marque pelo menos um aluno.'), 'error');
        return;
    }
    aGuardar.value = true;
    try {
        linhas.value = (await api.put(`/aulas/${props.aulaId}/presencas`, { presencas })).data.data;
        notify(t('Presenças registadas.'));
    } catch (error) {
        notify(parseError(error).message, 'error');
    } finally {
        aGuardar.value = false;
    }
}
</script>

<template>
    <Loading v-if="!linhas" />
    <div v-else class="card">
        <div class="card-header bg-surface d-flex flex-wrap align-items-center justify-content-between gap-2 py-3">
            <p class="small text-body-secondary mb-0">
                <span v-for="estado in estados" :key="estado.value" class="me-3">
                    <span class="fw-semibold" :class="`text-${estado.cor}-emphasis`">{{ contagem[estado.value] }}</span> {{ estado.titulo.toLowerCase() }}
                </span>
            </p>
            <div v-if="podeEditar" class="d-flex gap-2">
                <button class="btn btn-outline-secondary btn-sm" @click="todosPresentes">{{ $t('Marcar restantes como presentes') }}</button>
                <button class="btn btn-primary btn-sm" :disabled="aGuardar" @click="guardar">
                    <Spinner v-if="aGuardar" />
                    {{ aGuardar ? $t('A guardar…') : registado ? $t('Actualizar presenças') : $t('Registar presenças') }}
                </button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 2.5rem">{{ $t('Nº') }}</th>
                        <th>{{ $t('Nome') }}</th>
                        <th>{{ $t('Estado') }}</th>
                        <th>{{ $t('Observação') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linha, i) in linhas" :key="linha.aluno_id">
                        <td class="text-body-tertiary">{{ i + 1 }}</td>
                        <td class="fw-medium">{{ linha.nome }}</td>
                        <td>
                            <div class="btn-group btn-group-sm" role="radiogroup" :aria-label="$t('Presença de {nome}', { nome: linha.nome })">
                                <button
                                    v-for="estado in estados"
                                    :key="estado.value"
                                    type="button"
                                    role="radio"
                                    class="btn fw-semibold"
                                    style="min-width: 2.5rem"
                                    :class="linha.status === estado.value ? `btn-${estado.cor}` : `btn-outline-${estado.cor}`"
                                    :aria-checked="linha.status === estado.value"
                                    :title="estado.titulo"
                                    :disabled="!podeEditar"
                                    @click="linha.status = estado.value"
                                >
                                    {{ estado.label }}
                                </button>
                            </div>
                        </td>
                        <td>
                            <input v-if="podeEditar" v-model="linha.observacao" class="form-control form-control-sm" :placeholder="$t('Opcional')" />
                            <span v-else class="text-xs text-body-secondary">{{ linha.observacao }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <EmptyState v-if="!linhas.length" :message="$t('Não há alunos matriculados.')" />
    </div>
</template>
