<script setup>
import { onMounted, ref } from 'vue';
import api from '../../api';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import RecursoCrud from '../../components/RecursoCrud.vue';
import Spinner from '../../components/Spinner.vue';
import StatCard from '../../components/StatCard.vue';
import { useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { formatDate, formatMoeda, hoje, opcoesDe, rotulo } from '../../utils';

/**
 * Inventário e património: bens e a sua vida (transferências, avarias, manutenção, abates).
 */
const ESTADOS = opcoesDe(['bom', 'razoavel', 'avariado', 'em_reparacao', 'abatido']);
const CATEGORIAS = ['Mobiliário', 'Equipamento informático', 'Equipamento de laboratório', 'Material didáctico', 'Viatura', 'Imóvel', 'Outro'].map((c) => ({ value: c, label: t(c) }));
const TIPOS = opcoesDe(['transferencia', 'avaria', 'manutencao', 'reparacao', 'abate']);

const resumo = ref(null);
const bem = ref(null);
const ocorrencias = ref([]);
const lista = ref(null);
const { campos, errors, processing, reset, submit } = useForm();

async function carregarResumo() {
    resumo.value = (await api.get('/inventario/resumo')).data.data;
}

onMounted(carregarResumo);

async function abrir(item) {
    bem.value = item;
    reset({ tipo: 'manutencao', data: hoje(), descricao: '', custo: null, localizacao_nova: '' });
    ocorrencias.value = (await api.get(`/inventario/bens/${item.id}/ocorrencias`)).data.data;
}

async function registar() {
    if (await submit((dados) => api.post(`/inventario/bens/${bem.value.id}/ocorrencias`, dados), t('Ocorrência registada.'))) {
        bem.value = null;
        lista.value?.recarregar();
        carregarResumo();
    }
}
</script>

<template>
    <PageHeader :title="$t('Inventário')" :subtitle="$t('Bens e património da escola.')" />
    <div v-if="resumo" class="row g-3 mb-4">
        <div class="col-sm-4"><StatCard :label="$t('Bens em uso')" :value="resumo.total_bens" icon="class" /></div>
        <div class="col-sm-4"><StatCard :label="$t('Valor de aquisição')" :value="formatMoeda(resumo.valor_total)" icon="chart" tone="green" /></div>
        <div class="col-sm-4"><StatCard :label="$t('Avariados / em reparação')" :value="(resumo.por_estado.avariado ?? 0) + (resumo.por_estado.em_reparacao ?? 0)" icon="alert" tone="amber" /></div>
    </div>
    <RecursoCrud
        ref="lista"
        endpoint="/inventario/bens"
        :titulo="$t('bem')"
        pode-gerir
        :padrao="{ estado: 'bom' }"
        :filtros="[{ chave: 'categoria', label: $t('Todas as categorias'), opcoes: CATEGORIAS }, { chave: 'estado', label: $t('Todos os estados'), opcoes: ESTADOS }]"
        :colunas="[
            { chave: 'codigo', label: $t('Código') },
            { chave: 'nome', label: $t('Bem') },
            { chave: 'categoria', label: $t('Categoria') },
            { chave: 'localizacao', label: $t('Localização') },
            { chave: 'estado', label: $t('Estado'), valor: (b) => rotulo(b.estado) },
            { chave: 'valor_aquisicao', label: $t('Valor'), formato: 'moeda', classe: 'text-end' },
        ]"
        :campos="[
            { chave: 'nome', label: $t('Nome'), obrigatorio: true, col: 'col-md-8' },
            { chave: 'codigo', label: $t('Código de inventário'), col: 'col-md-4' },
            { chave: 'categoria', label: $t('Categoria'), tipo: 'select', opcoes: CATEGORIAS },
            { chave: 'estado', label: $t('Estado'), tipo: 'select', opcoes: ESTADOS, obrigatorio: true },
            { chave: 'localizacao', label: $t('Localização') },
            { chave: 'responsavel', label: $t('Responsável') },
            { chave: 'data_aquisicao', label: $t('Data de aquisição'), tipo: 'date', col: 'col-md-4' },
            { chave: 'valor_aquisicao', label: $t('Valor (MT)'), tipo: 'number', col: 'col-md-4' },
            { chave: 'numero_serie', label: $t('Número de série'), col: 'col-md-4' },
            { chave: 'fornecedor', label: $t('Fornecedor'), col: 'col-12' },
            { chave: 'observacoes', label: $t('Observações'), tipo: 'textarea', col: 'col-12' },
        ]"
        @alterado="carregarResumo"
    >
        <template #accoes="{ item }">
            <button class="btn btn-sm btn-light" :title="$t('Ocorrências')" @click="abrir(item)"><Icon name="clock" :size="16" /></button>
        </template>
    </RecursoCrud>

    <Modal v-if="bem" :title="$t('Ocorrências: {nome}', { nome: bem.nome })" size="lg" @close="bem = null">
        <ul class="list-group small mb-3">
            <li v-for="o in ocorrencias" :key="o.id" class="list-group-item">
                <strong>{{ rotulo(o.tipo) }}</strong> · {{ formatDate(o.data) }} · {{ o.descricao }}
                <span v-if="o.localizacao_nova"> → {{ o.localizacao_nova }}</span>
                <span v-if="o.custo"> · {{ formatMoeda(o.custo) }}</span>
            </li>
            <li v-if="!ocorrencias.length" class="list-group-item text-body-secondary">{{ $t('Sem ocorrências.') }}</li>
        </ul>
        <form id="form-ocorrencia" class="row g-3" @submit.prevent="registar">
            <div class="col-md-4"><Field v-model="campos.tipo" :label="$t('Tipo')" :options="TIPOS" required /></div>
            <div class="col-md-4"><Field v-model="campos.data" type="date" :label="$t('Data')" required /></div>
            <div class="col-md-4"><Field v-model="campos.custo" type="number" :label="$t('Custo (MT)')" /></div>
            <div v-if="campos.tipo === 'transferencia'" class="col-12"><Field v-model="campos.localizacao_nova" :label="$t('Nova localização')" :error="errors.localizacao_nova" required /></div>
            <div class="col-12"><Field v-model="campos.descricao" type="textarea" :rows="2" :label="$t('Descrição')" :error="errors.descricao" required /></div>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="bem = null">{{ $t('Fechar') }}</button>
            <button class="btn btn-primary" form="form-ocorrencia" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Registar ocorrência') }}</button>
        </template>
    </Modal>
</template>
