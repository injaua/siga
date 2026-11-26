<script setup>
import { onMounted, ref } from 'vue';
import api from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import Spinner from '../../components/Spinner.vue';
import { confirmar, useForm, useLista } from '../../composables/useForm';
import { t } from '../../i18n';
import { carregarOpcoes } from '../../session';
import { formatDate } from '../../utils';

const { itens, carregando, carregar } = useLista();
const modal = ref(false);
const editando = ref(null);
const { campos, errors, processing, reset, submit } = useForm();

const buscar = () => carregar(() => api.get('/anos-lectivos'));
onMounted(buscar);

function abrir(ano = null) {
    editando.value = ano;
    reset(ano ? { ...ano } : { ano: new Date().getFullYear(), data_inicio: null, data_fim: null, activo: false });
    modal.value = true;
}

async function guardar() {
    const ok = await submit(
        (dados) => (editando.value ? api.put(`/anos-lectivos/${editando.value.id}`, dados) : api.post('/anos-lectivos', dados)),
        t('Ano lectivo guardado.'),
    );
    if (ok) {
        modal.value = false;
        await buscar();
        await carregarOpcoes();
    }
}

async function activar(ano) {
    await api.put(`/anos-lectivos/${ano.id}`, { ...ano, activo: true });
    await buscar();
    await carregarOpcoes();
}

async function eliminar(ano) {
    if (await confirmar(t('Eliminar o ano lectivo {ano}?', { ano: ano.ano }), () => api.delete(`/anos-lectivos/${ano.id}`))) buscar();
}
</script>

<template>
    <PageHeader :title="$t('Ano Lectivo')" :subtitle="$t('Apenas um ano lectivo pode estar activo. Turmas, matrículas e painéis usam o ano activo.')">
        <button class="btn btn-primary" @click="abrir()"><Icon name="plus" :size="16" /> {{ $t('Novo ano lectivo') }}</button>
    </PageHeader>

    <div class="card">
        <Loading v-if="carregando" />
        <div v-else class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ $t('Ano') }}</th>
                        <th>{{ $t('Início') }}</th>
                        <th>{{ $t('Fim') }}</th>
                        <th>{{ $t('Turmas') }}</th>
                        <th>{{ $t('Matrículas') }}</th>
                        <th>{{ $t('Estado') }}</th>
                        <th class="text-end">{{ $t('Acções') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="ano in itens" :key="ano.id">
                        <td class="fw-semibold">{{ ano.ano }}</td>
                        <td>{{ formatDate(ano.data_inicio) }}</td>
                        <td>{{ formatDate(ano.data_fim) }}</td>
                        <td>{{ ano.turmas_count }}</td>
                        <td>{{ ano.matriculas_count }}</td>
                        <td>
                            <span v-if="ano.activo" class="badge text-bg-success">{{ $t('Activo') }}</span>
                            <button v-else class="btn btn-outline-secondary btn-sm" @click="activar(ano)">{{ $t('Activar') }}</button>
                        </td>
                        <td class="text-end text-nowrap">
                            <button class="btn btn-sm btn-light" :title="$t('Editar')" @click="abrir(ano)"><Icon name="edit" :size="16" /></button>
                            <button class="btn btn-sm btn-light text-danger" :title="$t('Eliminar')" @click="eliminar(ano)"><Icon name="trash" :size="16" /></button>
                        </td>
                    </tr>
                </tbody>
            </table>
            <EmptyState v-if="!itens.length" :message="$t('Crie o primeiro ano lectivo para começar.')" />
        </div>
    </div>

    <Modal v-if="modal" :title="editando ? $t('Editar ano {ano}', { ano: editando.ano }) : $t('Novo ano lectivo')" size="sm" @close="modal = false">
        <form id="form-ano" class="d-grid gap-3" @submit.prevent="guardar">
            <Field v-model="campos.ano" :label="$t('Ano')" type="number" :error="errors.ano" required />
            <div class="row g-2">
                <div class="col-6"><Field v-model="campos.data_inicio" :label="$t('Início')" type="date" :error="errors.data_inicio" /></div>
                <div class="col-6"><Field v-model="campos.data_fim" :label="$t('Fim')" type="date" :error="errors.data_fim" /></div>
            </div>
            <div class="form-check">
                <input id="ano-activo" v-model="campos.activo" type="checkbox" class="form-check-input" />
                <label for="ano-activo" class="form-check-label small">{{ $t('Ano lectivo activo') }}</label>
            </div>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = false">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-ano" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Guardar') }}</button>
        </template>
    </Modal>
</template>
