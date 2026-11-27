<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import api from '../api';
import { confirmar, useForm, useLista } from '../composables/useForm';
import { t } from '../i18n';
import { formatDataHora, formatDate, formatMoeda, paraDatetimeLocal } from '../utils';
import BotaoExportar from './BotaoExportar.vue';
import EmptyState from './EmptyState.vue';
import Field from './Field.vue';
import Icon from './Icon.vue';
import Loading from './Loading.vue';
import Modal from './Modal.vue';
import Pagination from './Pagination.vue';
import Spinner from './Spinner.vue';

/**
 * Lista com pesquisa, filtros, paginação e formulário de criação/edição para os recursos de
 * gestão simples (bens, artigos, rubricas, funcionários…).
 *
 * colunas: [{ chave, label, formato?: 'data'|'datahora'|'moeda'|'badge'|'sim_nao', valor?: (item) => texto, classe? }]
 * campos:  [{ chave, label, tipo?: text|number|date|datetime-local|time|email|password|textarea|select|checkbox, opcoes?, obrigatorio?: bool|(campos) => bool, col?, dica?, visivel?: (campos) => bool, inicial?: (item|null) => valor }]
 * filtros: [{ chave, label, opcoes }]
 * Slots: "topo" (botões no cabeçalho), "accoes" ({ item, recarregar }) e "rodape" ({ item }).
 */
const props = defineProps({
    endpoint: { type: String, required: true },
    colunas: { type: Array, required: true },
    campos: { type: Array, default: () => [] },
    filtros: { type: Array, default: () => [] },
    parametros: { type: Object, default: () => ({}) },
    podeGerir: { type: Boolean, default: false },
    podeEliminar: { type: Boolean, default: true },
    pesquisa: { type: Boolean, default: true },
    titulo: { type: String, default: '' },
    padrao: { type: Object, default: () => ({}) },
    transformar: { type: Function, default: null },
    vazio: { type: String, default: '' },
    exportavel: { type: Boolean, default: true },
});

const emit = defineEmits(['alterado']);

const { itens, meta, carregando, carregar } = useLista();
const consulta = ref({ q: '', page: 1, ...Object.fromEntries(props.filtros.map((filtro) => [filtro.chave, null])) });
const modal = ref(false);
const editando = ref(null);
const { campos, errors, processing, reset, submit } = useForm();

const camposVisiveis = computed(() => props.campos.filter((campo) => !campo.visivel || campo.visivel(campos)));

function recarregar() {
    const parametros = Object.fromEntries(Object.entries({ ...props.parametros, ...consulta.value }).filter(([, valor]) => valor !== null && valor !== ''));
    return carregar(() => api.get(props.endpoint, { params: parametros }));
}

let temporizador;
watch(
    () => [consulta.value.q, ...props.filtros.map((filtro) => consulta.value[filtro.chave]), JSON.stringify(props.parametros)],
    () => {
        clearTimeout(temporizador);
        temporizador = setTimeout(() => {
            consulta.value.page = 1;
            recarregar();
        }, 300);
    },
);

onMounted(recarregar);

function valorInicial(campo, item) {
    if (campo.inicial) return campo.inicial(item);
    const valor = item ? item[campo.chave] : (props.padrao[campo.chave] ?? (campo.tipo === 'checkbox' ? false : campo.tipo === 'select' ? null : ''));
    if (campo.tipo === 'datetime-local' && valor) return paraDatetimeLocal(valor);
    if (campo.tipo === 'date' && valor) return String(valor).slice(0, 10);
    return valor ?? (campo.tipo === 'select' ? null : '');
}

function abrir(item = null) {
    editando.value = item;
    reset(Object.fromEntries(props.campos.map((campo) => [campo.chave, valorInicial(campo, item)])));
    modal.value = true;
}

async function guardar() {
    const corpo = (dados) => {
        const valores = Object.fromEntries(Object.entries(dados).map(([chave, valor]) => [chave, valor === '' ? null : valor]));
        return props.transformar ? props.transformar(valores, editando.value) : valores;
    };
    const ok = await submit(
        (dados) => (editando.value ? api.put(`${props.endpoint}/${editando.value.id}`, corpo(dados)) : api.post(props.endpoint, corpo(dados))),
        editando.value ? t('Alterações guardadas.') : t('Registo criado.'),
    );
    if (ok) {
        modal.value = false;
        recarregar();
        emit('alterado');
    }
}

async function eliminar(item) {
    if (await confirmar(t('Eliminar este registo? Esta acção não pode ser desfeita.'), () => api.delete(`${props.endpoint}/${item.id}`))) {
        recarregar();
        emit('alterado');
    }
}

function mostrar(coluna, item) {
    const valor = coluna.valor ? coluna.valor(item) : item[coluna.chave];
    switch (coluna.formato) {
        case 'data':
            return formatDate(valor);
        case 'datahora':
            return formatDataHora(valor);
        case 'moeda':
            return formatMoeda(valor);
        case 'sim_nao':
            return valor ? t('Sim') : t('Não');
        default:
            return valor === null || valor === undefined || valor === '' ? '—' : valor;
    }
}

function rotuloDaOpcao(coluna, item) {
    const valor = item[coluna.chave];
    return coluna.opcoes?.find((opcao) => opcao.value === valor)?.label ?? valor;
}

/**
 * Todos os registos com os filtros actuais, formatados como na tabela.
 */
async function dadosExportacao() {
    const parametros = Object.fromEntries(Object.entries({ ...props.parametros, ...consulta.value, page: undefined, todos: 1, exportacao: 1 }).filter(([, valor]) => valor !== null && valor !== '' && valor !== undefined));
    const registos = (await api.get(props.endpoint, { params: parametros })).data.data;
    return {
        colunas: props.colunas.map((coluna) => coluna.label),
        linhas: registos.map((item) => props.colunas.map((coluna) => (coluna.formato === 'badge' ? rotuloDaOpcao(coluna, item) : mostrar(coluna, item)))),
    };
}

defineExpose({ recarregar, abrir });
</script>

<template>
    <div class="card">
        <div class="card-header bg-surface d-flex flex-wrap align-items-center gap-2 py-3">
            <input v-if="pesquisa" v-model="consulta.q" type="search" class="form-control" style="max-width: 16rem" :placeholder="$t('Pesquisar…')" />
            <select v-for="filtro in filtros" :key="filtro.chave" v-model="consulta[filtro.chave]" class="form-select" style="max-width: 13rem">
                <option :value="null">{{ filtro.label }}</option>
                <option v-for="opcao in filtro.opcoes" :key="opcao.value" :value="opcao.value">{{ opcao.label }}</option>
            </select>
            <div class="ms-auto d-flex flex-wrap gap-2">
                <slot name="topo" :recarregar="recarregar" />
                <BotaoExportar v-if="exportavel" :titulo="titulo ? titulo.charAt(0).toUpperCase() + titulo.slice(1) : $t('Lista')" :obter="dadosExportacao" />
                <button v-if="podeGerir && props.campos.length" class="btn btn-primary" @click="abrir()"><Icon name="plus" :size="16" /> {{ $t('Novo') }}</button>
            </div>
        </div>
        <Loading v-if="carregando" />
        <div v-else class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th v-for="coluna in colunas" :key="coluna.chave" :class="coluna.classe">{{ coluna.label }}</th>
                        <th class="text-end">{{ $t('Acções') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in itens" :key="item.id">
                        <td v-for="coluna in colunas" :key="coluna.chave" :class="coluna.classe">
                            <span v-if="coluna.formato === 'badge'" class="badge text-bg-light border">{{ rotuloDaOpcao(coluna, item) }}</span>
                            <template v-else>{{ mostrar(coluna, item) }}</template>
                        </td>
                        <td class="text-end text-nowrap">
                            <slot name="accoes" :item="item" :recarregar="recarregar" />
                            <template v-if="podeGerir && props.campos.length">
                                <button class="btn btn-sm btn-light" :title="$t('Editar')" @click="abrir(item)"><Icon name="edit" :size="16" /></button>
                                <button v-if="podeEliminar" class="btn btn-sm btn-light text-danger" :title="$t('Eliminar')" @click="eliminar(item)"><Icon name="trash" :size="16" /></button>
                            </template>
                        </td>
                    </tr>
                </tbody>
            </table>
            <EmptyState v-if="!itens.length" :message="vazio || $t('Nenhum registo encontrado.')" />
        </div>
        <Pagination :meta="meta" @page="(p) => { consulta.page = p; recarregar(); }" />
    </div>

    <Modal v-if="modal" :title="editando ? $t('Editar {titulo}', { titulo }) : $t('Novo registo: {titulo}', { titulo })" size="lg" @close="modal = false">
        <form id="form-recurso" class="row g-3" @submit.prevent="guardar">
            <div v-for="campo in camposVisiveis" :key="campo.chave" :class="campo.col ?? 'col-md-6'">
                <label v-if="campo.tipo === 'checkbox'" class="form-check mt-md-4">
                    <input v-model="campos[campo.chave]" type="checkbox" class="form-check-input" />
                    <span class="form-check-label small">{{ campo.label }}</span>
                </label>
                <Field
                    v-else
                    v-model="campos[campo.chave]"
                    :label="campo.label"
                    :type="campo.tipo === 'select' ? 'text' : campo.tipo ?? 'text'"
                    :options="campo.tipo === 'select' ? campo.opcoes : null"
                    :required="typeof campo.obrigatorio === 'function' ? campo.obrigatorio(campos) : campo.obrigatorio"
                    :hint="campo.dica"
                    :rows="3"
                    :error="errors[campo.chave]"
                />
            </div>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = false">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-recurso" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Guardar') }}</button>
        </template>
    </Modal>
</template>
