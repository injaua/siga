<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import api from '../../api';
import { confirmar, useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import Field from '../Field.vue';
import Icon from '../Icon.vue';
import Loading from '../Loading.vue';
import Modal from '../Modal.vue';
import Spinner from '../Spinner.vue';
import ListaPermissoes from './ListaPermissoes.vue';

/**
 * Catálogo de permissões, agrupado por módulo, com os níveis a que se aplica. A administração
 * da plataforma renomeia as permissões do sistema e cria, edita e elimina as suas permissões.
 */
const modulos = ref([]);
const nivel = ref(null);
const carregando = ref(true);
const modal = ref(false);
const editando = ref(null);
const { campos, errors, processing, reset, submit } = useForm();

const podeGerir = computed(() => auth.pode('permissoes.gerir'));
const niveis = computed(() => (auth.opcoes?.niveis ?? []).filter((item) => item.value !== 'plataforma'));
const opcoesModulo = computed(() => auth.opcoes?.modulos_permissoes ?? []);

async function buscar() {
    carregando.value = true;
    try {
        modulos.value = (await api.get('/permissoes', { params: { nivel: nivel.value ?? '' } })).data.data;
    } finally {
        carregando.value = false;
    }
}

watch(nivel, buscar);
onMounted(buscar);

function abrir(permissao = null) {
    editando.value = permissao;
    reset({
        nome: permissao?.nome ?? '',
        descricao: permissao?.descricao ?? '',
        modulo: permissao?.modulo ?? 'personalizadas',
        niveis: [...(permissao?.niveis ?? ['escola'])],
    });
    modal.value = true;
}

function alternarNivel(valor) {
    campos.niveis = campos.niveis.includes(valor) ? campos.niveis.filter((item) => item !== valor) : [...campos.niveis, valor];
}

async function guardar() {
    const envio = (dados) => {
        const corpo = { nome: dados.nome, descricao: dados.descricao };
        if (!editando.value?.sistema) Object.assign(corpo, { modulo: dados.modulo, niveis: dados.niveis });
        return editando.value ? api.put(`/permissoes/${editando.value.id}`, corpo) : api.post('/permissoes', corpo);
    };
    if (await submit(envio, editando.value ? t('Permissão actualizada.') : t('Permissão criada.'))) {
        modal.value = false;
        buscar();
    }
}

async function eliminar() {
    const permissao = editando.value;
    if (await confirmar(t('Eliminar a permissão {nome}? É retirada de todos os perfis e utilizadores.', { nome: permissao.nome }), () => api.delete(`/permissoes/${permissao.id}`))) {
        modal.value = false;
        buscar();
    }
}
</script>

<template>
    <div class="card">
        <div class="card-header bg-surface d-flex flex-wrap align-items-center gap-2 py-3">
            <p class="small text-body-secondary flex-grow-1 mb-0">{{ $t('Permissões que podem ser atribuídas a perfis e utilizadores, e os níveis em que se aplicam.') }}</p>
            <select v-model="nivel" class="form-select" style="max-width: 14rem">
                <option :value="null">{{ $t('Todos os níveis') }}</option>
                <option v-for="item in auth.opcoes?.niveis ?? []" :key="item.value" :value="item.value">{{ item.label }}</option>
            </select>
            <button v-if="podeGerir" class="btn btn-primary" @click="abrir()"><Icon name="plus" :size="16" /> {{ $t('Nova permissão') }}</button>
        </div>
        <Loading v-if="carregando" />
        <div v-else class="card-body">
            <p v-if="podeGerir" class="text-xs text-body-secondary">{{ $t('Use o botão de edição de cada permissão para a alterar.') }}</p>
            <ListaPermissoes :model-value="[]" :modulos="modulos" readonly mostrar-niveis :editavel="podeGerir" @editar="abrir" />
        </div>
    </div>

    <Modal v-if="modal" :title="editando ? $t('Editar permissão') : $t('Nova permissão')" @close="modal = false">
        <form id="form-permissao" class="d-grid gap-3" @submit.prevent="guardar">
            <p v-if="editando" class="small mb-0">
                <code>{{ editando.chave }}</code>
                <span v-if="editando.sistema" class="badge text-bg-secondary ms-1">{{ $t('Sistema') }}</span>
            </p>
            <Field v-model="campos.nome" :label="$t('Nome')" :error="errors.nome" required />
            <Field v-model="campos.descricao" :label="$t('Descrição')" type="textarea" :rows="2" :error="errors.descricao" />
            <template v-if="!editando?.sistema">
                <Field v-model="campos.modulo" :label="$t('Módulo')" :options="opcoesModulo" :error="errors.modulo" required />
                <div>
                    <p class="form-label small fw-medium mb-1">{{ $t('Aplica-se a') }} <span class="text-danger">*</span></p>
                    <div class="d-flex gap-3">
                        <label v-for="item in niveis" :key="item.value" class="form-check mb-0">
                            <input type="checkbox" class="form-check-input" :checked="campos.niveis.includes(item.value)" @change="alternarNivel(item.value)" />
                            <span class="form-check-label small">{{ item.label }}</span>
                        </label>
                    </div>
                    <div v-if="errors.niveis" class="small text-danger mt-1">{{ errors.niveis }}</div>
                    <p class="form-text text-xs mt-1">{{ $t('As contas da plataforma podem receber qualquer permissão.') }}</p>
                </div>
            </template>
            <p v-else class="small text-body-secondary mb-0">
                <Icon name="lock" :size="14" /> {{ $t('Permissão do sistema: controla uma funcionalidade da aplicação. Pode alterar o nome e a descrição.') }}
            </p>
        </form>
        <template #footer>
            <button v-if="editando && !editando.sistema" type="button" class="btn btn-link text-danger text-decoration-none me-auto" @click="eliminar">{{ $t('Eliminar') }}</button>
            <button class="btn btn-outline-secondary" @click="modal = false">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-permissao" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Guardar') }}</button>
        </template>
    </Modal>
</template>
