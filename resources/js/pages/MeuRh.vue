<script setup>
import { onMounted, ref } from 'vue';
import api from '../api';
import EmptyState from '../components/EmptyState.vue';
import Field from '../components/Field.vue';
import Icon from '../components/Icon.vue';
import Loading from '../components/Loading.vue';
import PageHeader from '../components/PageHeader.vue';
import Spinner from '../components/Spinner.vue';
import { confirmar, useForm } from '../composables/useForm';
import { t } from '../i18n';
import { formatDate, formatMoeda, hoje, opcoesDe, rotulo } from '../utils';

/**
 * Área pessoal do funcionário: pedidos de férias, dispensas e licenças, e recibos de vencimento.
 */
const dados = ref(null);
const { campos, errors, processing, reset, submit } = useForm({ tipo: 'ferias', inicio: hoje(), fim: hoje(), motivo: '' });
const TIPOS = opcoesDe(['ferias', 'dispensa', 'licenca_doenca', 'licenca_maternidade', 'licenca_paternidade', 'luto', 'outra']);
const CORES = { pedida: 'text-bg-warning', aprovada: 'text-bg-success', rejeitada: 'text-bg-danger', cancelada: 'text-bg-secondary' };

async function carregar() {
    dados.value = (await api.get('/rh/eu')).data.data;
}

onMounted(carregar);

async function pedir() {
    if (await submit((corpo) => api.post('/rh/eu/ausencias', corpo), t('Pedido enviado.'))) {
        reset({ tipo: 'ferias', inicio: hoje(), fim: hoje(), motivo: '' });
        carregar();
    }
}

async function cancelar(ausencia) {
    if (await confirmar(t('Cancelar este pedido?'), () => api.delete(`/rh/eu/ausencias/${ausencia.id}`), t('Pedido cancelado.'))) carregar();
}
</script>

<template>
    <PageHeader :title="$t('Os meus pedidos e recibos')" :subtitle="dados?.funcionario ? `${dados.funcionario.nome} · ${dados.funcionario.cargo}` : ''" />
    <Loading v-if="!dados" />
    <EmptyState v-else-if="!dados.funcionario" :message="$t('A sua conta não está associada a uma ficha de funcionário. Contacte os recursos humanos.')" />
    <div v-else class="row g-4">
        <div class="col-lg-5">
            <form class="card card-body d-grid gap-3" @submit.prevent="pedir">
                <h2 class="h6 fw-semibold mb-0">{{ $t('Pedir férias, dispensa ou licença') }}</h2>
                <Field v-model="campos.tipo" :label="$t('Tipo')" :options="TIPOS" required />
                <div class="row g-3">
                    <div class="col-6"><Field v-model="campos.inicio" type="date" :label="$t('Início')" :error="errors.inicio" required /></div>
                    <div class="col-6"><Field v-model="campos.fim" type="date" :label="$t('Fim')" :error="errors.fim" required /></div>
                </div>
                <Field v-model="campos.motivo" :label="$t('Motivo')" />
                <div><button class="btn btn-primary" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Enviar pedido') }}</button></div>
            </form>
        </div>
        <div class="col-lg-7 d-grid gap-4 align-content-start">
            <div class="card">
                <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('Os meus pedidos') }}</h2>
                <ul class="list-group list-group-flush small">
                    <li v-for="ausencia in dados.ausencias" :key="ausencia.id" class="list-group-item d-flex align-items-center gap-2">
                        <span class="flex-grow-1">{{ rotulo(ausencia.tipo) }} · {{ formatDate(ausencia.inicio) }} – {{ formatDate(ausencia.fim) }} ({{ ausencia.dias }} {{ $t('dias') }})</span>
                        <span class="badge" :class="CORES[ausencia.estado]">{{ rotulo(ausencia.estado) }}</span>
                        <button v-if="ausencia.estado === 'pedida'" class="btn btn-sm btn-light text-danger" :title="$t('Cancelar')" @click="cancelar(ausencia)"><Icon name="x" :size="14" /></button>
                    </li>
                    <li v-if="!dados.ausencias.length" class="list-group-item text-body-secondary">{{ $t('Sem pedidos.') }}</li>
                </ul>
            </div>
            <div class="card">
                <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('Recibos de vencimento') }}</h2>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 small">
                        <thead><tr><th>{{ $t('Mês') }}</th><th class="text-end">{{ $t('Base') }}</th><th class="text-end">{{ $t('Descontos') }}</th><th class="text-end">{{ $t('Líquido') }}</th></tr></thead>
                        <tbody>
                            <tr v-for="recibo in dados.recibos" :key="recibo.id">
                                <td>{{ recibo.processamento?.referencia }}</td>
                                <td class="text-end">{{ formatMoeda(Number(recibo.salario_base) + Number(recibo.subsidios)) }}</td>
                                <td class="text-end">{{ formatMoeda(Number(recibo.desconto_faltas) + Number(recibo.inss) + Number(recibo.irps) + Number(recibo.outros_descontos)) }}</td>
                                <td class="text-end fw-semibold">{{ formatMoeda(recibo.liquido) }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <EmptyState v-if="!dados.recibos.length" :message="$t('Ainda não há recibos.')" />
                </div>
            </div>
        </div>
    </div>
</template>
