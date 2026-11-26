<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import api from '../../api';
import { confirmar, useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import EmptyState from '../EmptyState.vue';
import Field from '../Field.vue';
import Icon from '../Icon.vue';
import Loading from '../Loading.vue';
import Modal from '../Modal.vue';
import Spinner from '../Spinner.vue';
import ListaPermissoes from './ListaPermissoes.vue';

/**
 * Tipos de utilizador (perfis): os do sistema (modelos de cada nível, que a administração da
 * plataforma pode ajustar e repor) e os perfis criados no âmbito do utilizador.
 */
const perfis = ref([]);
const carregando = ref(true);
// Na plataforma mostram-se, por omissão, os perfis de todos os níveis.
const filtros = ref({ q: '', nivel: auth.nivel === 'plataforma' ? null : auth.nivel });
const editando = ref(null);
const modal = ref(false);
const modulos = ref([]);
const { campos, errors, processing, reset, submit } = useForm();

const podeGerir = computed(() => auth.pode('perfis.gerir'));
const niveis = computed(() => auth.opcoes?.niveis ?? []);
const niveisGeridos = computed(() => auth.opcoes?.niveis_geridos ?? []);
const somenteLeitura = computed(() => editando.value !== null && !editando.value.editavel);
const podeRepor = computed(() => editando.value?.sistema && editando.value?.editavel && auth.pode('perfis.sistema'));
const gruposExistentes = computed(() => [...new Set(perfis.value.map((perfil) => perfil.grupo).filter(Boolean))].sort());

const grupos = computed(() => {
    const termo = filtros.value.q.trim().toLowerCase();
    const porGrupo = {};
    for (const perfil of perfis.value) {
        if (filtros.value.nivel && perfil.nivel !== filtros.value.nivel) continue;
        if (termo && !perfil.nome.toLowerCase().includes(termo)) continue;
        (porGrupo[perfil.grupo ?? t('Outros')] ??= []).push(perfil);
    }
    return porGrupo;
});

async function buscar() {
    carregando.value = true;
    try {
        perfis.value = (await api.get('/perfis')).data.data;
    } finally {
        carregando.value = false;
    }
}

onMounted(buscar);

async function carregarModulos(nivel) {
    modulos.value = nivel ? (await api.get('/permissoes', { params: { nivel } })).data.data : [];
}

watch(() => campos.nivel, (nivel) => modal.value && carregarModulos(nivel));

function abrir(perfil = null, duplicar = false) {
    editando.value = duplicar ? null : perfil;
    reset({
        nome: perfil ? (duplicar ? t('{nome} (cópia)', { nome: perfil.nome }) : perfil.nome) : '',
        grupo: duplicar ? '' : perfil?.grupo ?? '',
        nivel: perfil?.nivel ?? (niveisGeridos.value.some((n) => n.value === auth.nivel) ? auth.nivel : niveisGeridos.value[0]?.value ?? null),
        descricao: perfil?.descricao ?? '',
        restricoes: perfil?.restricoes ?? '',
        permissoes: [...(perfil?.permissoes ?? [])],
    });
    modal.value = true;
    carregarModulos(campos.nivel);
}

async function guardar() {
    const envio = (dados) => {
        const corpo = { nome: dados.nome, grupo: dados.grupo, descricao: dados.descricao, restricoes: dados.restricoes, permissoes: dados.permissoes };
        return editando.value ? api.put(`/perfis/${editando.value.id}`, corpo) : api.post('/perfis', { ...corpo, nivel: dados.nivel });
    };
    if (await submit(envio, editando.value ? t('Perfil actualizado.') : t('Perfil criado.'))) {
        modal.value = false;
        buscar();
    }
}

async function repor() {
    const perfil = editando.value;
    if (await confirmar(t('Repor o nome, a descrição e as permissões iniciais de {nome}?', { nome: perfil.nome }), () => api.post(`/perfis/${perfil.id}/repor`), t('Perfil reposto.'))) {
        modal.value = false;
        buscar();
    }
}

async function eliminar(perfil) {
    if (await confirmar(t('Eliminar o perfil {nome}?', { nome: perfil.nome }), () => api.delete(`/perfis/${perfil.id}`))) buscar();
}
</script>

<template>
    <div class="card">
        <div class="card-header bg-surface d-flex flex-wrap align-items-center gap-2 py-3">
            <input v-model="filtros.q" type="search" class="form-control" style="max-width: 16rem" :placeholder="$t('Pesquisar perfil…')" />
            <select v-model="filtros.nivel" class="form-select" style="max-width: 14rem">
                <option :value="null">{{ $t('Todos os níveis') }}</option>
                <option v-for="nivel in niveis" :key="nivel.value" :value="nivel.value">{{ nivel.label }}</option>
            </select>
            <button v-if="podeGerir && niveisGeridos.length" class="btn btn-primary ms-auto" @click="abrir()"><Icon name="plus" :size="16" /> {{ $t('Novo perfil') }}</button>
        </div>
        <Loading v-if="carregando" />
        <div v-else class="card-body d-grid gap-4">
            <div v-for="(lista, grupo) in grupos" :key="grupo">
                <h3 class="text-xxs text-uppercase ls-wide text-body-secondary mb-2">{{ grupo }}</h3>
                <div class="list-group">
                    <div v-for="perfil in lista" :key="perfil.id" class="list-group-item d-flex flex-wrap align-items-center gap-2">
                        <div class="flex-grow-1 min-w-0">
                            <p class="fw-medium mb-0">
                                {{ perfil.nome }}
                                <span class="badge text-bg-light border ms-1">{{ perfil.nivel_label }}</span>
                                <span v-if="perfil.sistema" class="badge text-bg-secondary ms-1">{{ $t('Sistema') }}</span>
                                <span v-if="perfil.administrador" class="badge text-bg-dark ms-1"><Icon name="lock" :size="11" /> {{ $t('Todas as permissões') }}</span>
                                <span v-else class="badge text-bg-info ms-1">{{ perfil.entidade ?? $t('Global') }}</span>
                            </p>
                            <p class="text-xs text-body-secondary mb-0">
                                {{ $t('{p} permissões · {u} utilizadores', { p: perfil.permissoes.length, u: perfil.users_count }) }}
                                <template v-if="perfil.restricoes"> · <Icon name="alert" :size="12" /> {{ perfil.restricoes }}</template>
                            </p>
                        </div>
                        <div class="text-nowrap">
                            <button class="btn btn-sm btn-light" :title="perfil.editavel ? $t('Editar') : $t('Ver permissões')" @click="abrir(perfil)">
                                <Icon :name="perfil.editavel ? 'edit' : 'eye'" :size="16" />
                            </button>
                            <button v-if="podeGerir && niveisGeridos.some((n) => n.value === perfil.nivel)" class="btn btn-sm btn-light" :title="$t('Duplicar')" @click="abrir(perfil, true)">
                                <Icon name="plus" :size="16" />
                            </button>
                            <button v-if="perfil.eliminavel" class="btn btn-sm btn-light text-danger" :title="$t('Eliminar')" @click="eliminar(perfil)">
                                <Icon name="trash" :size="16" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <EmptyState v-if="!Object.keys(grupos).length" :message="$t('Nenhum perfil encontrado.')" />
        </div>
    </div>

    <Modal v-if="modal" :title="somenteLeitura ? editando.nome : editando ? $t('Editar perfil') : $t('Novo perfil')" size="lg" @close="modal = false">
        <form id="form-perfil" class="d-grid gap-3" @submit.prevent="guardar">
            <template v-if="!somenteLeitura">
                <div class="row g-3">
                    <div class="col-md-7"><Field v-model="campos.nome" :label="$t('Nome do perfil')" :error="errors.nome" required /></div>
                    <div class="col-md-5">
                        <Field
                            v-if="!editando"
                            v-model="campos.nivel"
                            :label="$t('Nível')"
                            :options="niveisGeridos"
                            :error="errors.nivel"
                            :hint="$t('Nível dos utilizadores a quem o perfil se destina.')"
                            required
                        />
                        <div v-else>
                            <p class="form-label small fw-medium mb-1">{{ $t('Nível') }}</p>
                            <p class="mb-0">{{ editando.nivel_label }}</p>
                        </div>
                    </div>
                </div>
                <div>
                    <Field v-model="campos.grupo" :label="$t('Grupo')" :error="errors.grupo" :placeholder="$t('Perfis personalizados')" list="grupos-perfis" />
                    <datalist id="grupos-perfis">
                        <option v-for="grupo in gruposExistentes" :key="grupo" :value="grupo" />
                    </datalist>
                </div>
                <Field v-model="campos.descricao" :label="$t('Descrição')" type="textarea" :rows="2" :error="errors.descricao" />
                <Field v-model="campos.restricoes" :label="$t('Restrições')" type="textarea" :rows="2" :error="errors.restricoes" />
            </template>
            <template v-else>
                <p v-if="editando.administrador" class="small alert alert-info py-2 mb-0">
                    <Icon name="lock" :size="14" /> {{ $t('O perfil de Administrador tem sempre todas as permissões da plataforma, para que a administração nunca perca o acesso.') }}
                </p>
                <p v-if="editando.descricao" class="small text-body-secondary mb-0">{{ editando.descricao }}</p>
                <p v-if="editando.restricoes" class="small alert alert-warning py-2 mb-0"><Icon name="alert" :size="14" /> {{ editando.restricoes }}</p>
            </template>

            <div>
                <h3 class="h6 fw-semibold mb-1">{{ $t('Permissões') }} <span class="text-body-secondary fw-normal small">({{ campos.permissoes.length }})</span></h3>
                <div v-if="errors.permissoes" class="small text-danger mb-2">{{ errors.permissoes }}</div>
                <ListaPermissoes v-model="campos.permissoes" :modulos="modulos" :readonly="somenteLeitura" />
            </div>
        </form>
        <template #footer>
            <button v-if="podeRepor" type="button" class="btn btn-link text-decoration-none me-auto" @click="repor">{{ $t('Repor valores iniciais') }}</button>
            <button class="btn btn-outline-secondary" @click="modal = false">{{ somenteLeitura ? $t('Fechar') : $t('Cancelar') }}</button>
            <button v-if="!somenteLeitura" class="btn btn-primary" form="form-perfil" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Guardar') }}</button>
        </template>
    </Modal>
</template>
