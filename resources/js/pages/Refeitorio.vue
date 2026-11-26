<script setup>
import { computed, onMounted, ref } from 'vue';
import api, { parseError } from '../api';
import EmptyState from '../components/EmptyState.vue';
import Icon from '../components/Icon.vue';
import Loading from '../components/Loading.vue';
import Modal from '../components/Modal.vue';
import PageHeader from '../components/PageHeader.vue';
import RecursoCrud from '../components/RecursoCrud.vue';
import Tabs from '../components/Tabs.vue';
import { localeIntl, t } from '../i18n';
import { auth } from '../stores/auth';
import { notify } from '../stores/toast';
import { formatMoeda, opcoesDe, rotulo } from '../utils';

/**
 * Refeitório: ementa da semana para todos; para a gestão, a ementa e o registo das refeições
 * servidas (pelo número de matrícula do aluno).
 */
const podeGerir = computed(() => auth.pode('refeitorio.gerir'));
const REFEICOES = opcoesDe(['pequeno_almoco', 'almoco', 'lanche', 'jantar']);
const tab = ref('semana');
const tabs = computed(() => [{ value: 'semana', label: t('Ementa da semana') }, ...(podeGerir.value ? [{ value: 'ementas', label: t('Gerir ementas') }] : [])]);
const referencia = ref(new Date().toISOString().slice(0, 10));
const semana = ref(null);
const servir = ref(null);
const servidas = ref([]);
const numero = ref('');

async function carregar() {
    semana.value = (await api.get('/refeitorio/semana', { params: { data: referencia.value } })).data.data;
}

onMounted(carregar);

const porDia = computed(() => {
    const dias = {};
    for (const ementa of semana.value ?? []) (dias[ementa.data] ??= []).push(ementa);
    return dias;
});

function mudarSemana(delta) {
    const data = new Date(`${referencia.value}T12:00:00`);
    data.setDate(data.getDate() + delta * 7);
    referencia.value = data.toISOString().slice(0, 10);
    carregar();
}

async function abrirServir(ementa) {
    servir.value = ementa;
    numero.value = '';
    servidas.value = (await api.get(`/refeitorio/ementas/${ementa.id}/servidas`)).data.data;
}

async function registar() {
    if (!numero.value.trim()) return;
    try {
        const { data } = await api.post(`/refeitorio/ementas/${servir.value.id}/servidas`, { numero_matricula: numero.value.trim(), pago: true });
        servidas.value = [data.data, ...servidas.value];
        notify(t('Refeição registada: {nome}', { nome: data.data.user?.name }));
    } catch (erro) {
        const { message, errors } = parseError(erro);
        notify(Object.values(errors)[0] ?? message, 'error');
    }
    numero.value = '';
}

function nomeDoDia(data) {
    return new Date(`${data}T12:00:00`).toLocaleDateString(localeIntl(), { weekday: 'long', day: '2-digit', month: 'long' });
}
</script>

<template>
    <PageHeader :title="$t('Refeitório')" :subtitle="$t('Ementa e refeições servidas.')" />
    <Tabs v-if="tabs.length > 1" v-model="tab" :tabs="tabs" />

    <template v-if="tab === 'semana'">
        <div class="d-flex align-items-center gap-2 mb-3">
            <button class="btn btn-light btn-sm" @click="mudarSemana(-1)"><Icon name="back" :size="16" /></button>
            <span class="small fw-medium">{{ $t('Semana de {data}', { data: nomeDoDia(referencia) }) }}</span>
            <button class="btn btn-light btn-sm" @click="mudarSemana(1)"><Icon name="arrow" :size="16" /></button>
        </div>
        <Loading v-if="!semana" />
        <div v-else class="row g-3">
            <div v-for="(ementas, data) in porDia" :key="data" class="col-md-6 col-xl-4">
                <div class="card h-100">
                    <h2 class="card-header bg-surface h6 fw-semibold text-capitalize py-3 mb-0">{{ nomeDoDia(data) }}</h2>
                    <ul class="list-group list-group-flush small">
                        <li v-for="e in ementas" :key="e.id" class="list-group-item d-flex align-items-start gap-2">
                            <span class="flex-grow-1"><span class="text-xxs text-uppercase text-body-secondary d-block">{{ rotulo(e.refeicao) }}</span>{{ e.prato }}<span v-if="e.descricao" class="d-block text-body-secondary">{{ e.descricao }}</span></span>
                            <span class="text-nowrap">{{ formatMoeda(e.preco) }}</span>
                            <button v-if="podeGerir" class="btn btn-sm btn-outline-primary text-nowrap" @click="abrirServir(e)">{{ $t('Servir') }} ({{ e.servidas_count }})</button>
                        </li>
                    </ul>
                </div>
            </div>
            <EmptyState v-if="!semana.length" :message="$t('Sem ementa publicada para esta semana.')" />
        </div>
    </template>

    <RecursoCrud
        v-else
        endpoint="/refeitorio/ementas"
        :titulo="$t('refeição')"
        pode-gerir
        :padrao="{ data: referencia, refeicao: 'almoco', preco: 0 }"
        :filtros="[{ chave: 'refeicao', label: $t('Todas as refeições'), opcoes: REFEICOES }]"
        :colunas="[
            { chave: 'data', label: $t('Data'), formato: 'data' },
            { chave: 'refeicao', label: $t('Refeição'), valor: (e) => rotulo(e.refeicao) },
            { chave: 'prato', label: $t('Prato') },
            { chave: 'preco', label: $t('Preço'), formato: 'moeda', classe: 'text-end' },
            { chave: 'servidas_count', label: $t('Servidas'), classe: 'text-center' },
        ]"
        :campos="[
            { chave: 'data', label: $t('Data'), tipo: 'date', obrigatorio: true, col: 'col-md-4' },
            { chave: 'refeicao', label: $t('Refeição'), tipo: 'select', opcoes: REFEICOES, obrigatorio: true, col: 'col-md-4' },
            { chave: 'preco', label: $t('Preço (MT)'), tipo: 'number', obrigatorio: true, col: 'col-md-4' },
            { chave: 'prato', label: $t('Prato'), obrigatorio: true, col: 'col-12' },
            { chave: 'descricao', label: $t('Descrição'), tipo: 'textarea', col: 'col-12' },
        ]"
        @alterado="carregar"
    />

    <Modal v-if="servir" :title="$t('{refeicao} · {prato}', { refeicao: rotulo(servir.refeicao), prato: servir.prato })" @close="servir = null; carregar()">
        <form class="d-flex gap-2 mb-3" @submit.prevent="registar">
            <input v-model="numero" class="form-control" :placeholder="$t('Número de matrícula do aluno')" autofocus />
            <button class="btn btn-primary">{{ $t('Registar') }}</button>
        </form>
        <p class="small fw-medium">{{ $t('{n} refeições servidas', { n: servidas.length }) }}</p>
        <ul class="list-group small overflow-y-auto" style="max-height: 18rem">
            <li v-for="s in servidas" :key="s.id" class="list-group-item">{{ s.user?.name }}</li>
        </ul>
    </Modal>
</template>
