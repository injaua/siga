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
import { auth } from '../../stores/auth';

const { itens, carregando, carregar } = useLista();
const modal = ref(false);
const editando = ref(null);
const { campos, errors, processing, reset, submit } = useForm();

const buscar = () => carregar(() => api.get('/disciplinas'));
onMounted(buscar);

function abrir(disciplina = null) {
    editando.value = disciplina;
    reset(disciplina ? { nome: disciplina.nome, codigo: disciplina.codigo } : { nome: '', codigo: '' });
    modal.value = true;
}

async function guardar() {
    const ok = await submit(
        (dados) => (editando.value ? api.put(`/disciplinas/${editando.value.id}`, dados) : api.post('/disciplinas', dados)),
        t('Disciplina guardada.'),
    );
    if (ok) {
        modal.value = false;
        buscar();
    }
}

async function eliminar(disciplina) {
    if (await confirmar(t('Eliminar a disciplina {nome}?', { nome: disciplina.nome }), () => api.delete(`/disciplinas/${disciplina.id}`))) buscar();
}
</script>

<template>
    <PageHeader :title="$t('Disciplinas')" :subtitle="$t('Catálogo de disciplinas. A associação a turmas e professores faz-se no detalhe de cada turma.')">
        <button v-if="auth.pode('disciplinas.gerir')" class="btn btn-primary" @click="abrir()"><Icon name="plus" :size="16" /> {{ $t('Nova disciplina') }}</button>
    </PageHeader>

    <div class="card">
        <Loading v-if="carregando" />
        <div v-else class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ $t('Disciplina') }}</th>
                        <th>{{ $t('Código') }}</th>
                        <th>{{ $t('Turmas onde é leccionada') }}</th>
                        <th class="text-end">{{ $t('Acções') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="d in itens" :key="d.id">
                        <td class="fw-medium">{{ d.nome }}</td>
                        <td class="font-monospace text-xs">{{ d.codigo ?? '—' }}</td>
                        <td>{{ d.turma_disciplinas_count }}</td>
                        <td class="text-end text-nowrap">
                            <button v-if="auth.pode('disciplinas.gerir')" class="btn btn-sm btn-light" :title="$t('Editar')" @click="abrir(d)"><Icon name="edit" :size="16" /></button>
                            <button v-if="auth.pode('disciplinas.gerir')" class="btn btn-sm btn-light text-danger" :title="$t('Eliminar')" @click="eliminar(d)"><Icon name="trash" :size="16" /></button>
                        </td>
                    </tr>
                </tbody>
            </table>
            <EmptyState v-if="!itens.length" :message="$t('Ainda não há disciplinas.')" />
        </div>
    </div>

    <Modal v-if="modal" :title="editando ? $t('Editar disciplina') : $t('Nova disciplina')" size="sm" @close="modal = false">
        <form id="form-disc" class="d-grid gap-3" @submit.prevent="guardar">
            <Field v-model="campos.nome" :label="$t('Nome')" :error="errors.nome" required />
            <Field v-model="campos.codigo" :label="$t('Código')" :error="errors.codigo" :placeholder="$t('Ex.: MAT')" />
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = false">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-disc" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Guardar') }}</button>
        </template>
    </Modal>
</template>
