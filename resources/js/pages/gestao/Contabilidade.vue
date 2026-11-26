<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import api from '../../api';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import RecursoCrud from '../../components/RecursoCrud.vue';
import Spinner from '../../components/Spinner.vue';
import Tabs from '../../components/Tabs.vue';
import { useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { formatMoeda, hoje, opcoesDe, rotulo } from '../../utils';

/**
 * Contabilidade (partidas dobradas): plano de contas, lançamentos, balancete e demonstração de
 * resultados. Os movimentos de caixa e banco são lançados automaticamente.
 */
const tab = ref('balancete');
const tabs = [
    { value: 'balancete', label: t('Balancete') },
    { value: 'resultados', label: t('Resultados') },
    { value: 'lancamentos', label: t('Lançamentos') },
    { value: 'contas', label: t('Plano de contas') },
];
const periodo = ref({ inicio: `${new Date().getFullYear()}-01-01`, fim: hoje() });
const balancete = ref(null);
const resultados = ref(null);
const contas = ref([]);
const lancamentosRef = ref(null);
const modal = ref(false);
const { campos, errors, processing, reset, submit } = useForm();

const podeGerir = computed(() => auth.pode('contabilidade.gerir'));
const opcoesConta = computed(() => contas.value.map((conta) => ({ value: conta.id, label: `${conta.codigo} · ${conta.nome}` })));
const totalDebito = computed(() => (campos.linhas ?? []).reduce((soma, linha) => soma + Number(linha.debito || 0), 0));
const totalCredito = computed(() => (campos.linhas ?? []).reduce((soma, linha) => soma + Number(linha.credito || 0), 0));

async function carregar() {
    const params = periodo.value;
    if (tab.value === 'balancete') balancete.value = (await api.get('/contabilidade/balancete', { params })).data.data;
    if (tab.value === 'resultados') resultados.value = (await api.get('/contabilidade/resultados', { params })).data.data;
}

async function carregarContas() {
    contas.value = (await api.get('/contabilidade/contas')).data.data;
}

onMounted(() => {
    carregar();
    carregarContas();
});
watch([tab, () => periodo.value.inicio, () => periodo.value.fim], carregar);

function novoLancamento() {
    reset({ data: hoje(), descricao: '', linhas: [{ conta_id: null, debito: null, credito: null }, { conta_id: null, debito: null, credito: null }] });
    modal.value = true;
}

async function guardar() {
    if (await submit((dados) => api.post('/contabilidade/lancamentos', dados), t('Lançamento registado.'))) {
        modal.value = false;
        lancamentosRef.value?.recarregar();
    }
}
</script>

<template>
    <PageHeader :title="$t('Contabilidade')" :subtitle="$t('Plano de contas simplificado (PGC-NIRF), lançamentos em partidas dobradas e relatórios.')" />
    <Tabs v-model="tab" :tabs="tabs" />

    <div v-if="['balancete', 'resultados'].includes(tab)" class="card">
        <div class="card-header bg-surface d-flex flex-wrap gap-2 py-3">
            <input v-model="periodo.inicio" type="date" class="form-control" style="max-width: 11rem" />
            <input v-model="periodo.fim" type="date" class="form-control" style="max-width: 11rem" />
        </div>
        <template v-if="tab === 'balancete'">
            <Loading v-if="!balancete" />
            <div v-else class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 small">
                    <thead><tr><th>{{ $t('Conta') }}</th><th>{{ $t('Tipo') }}</th><th class="text-end">{{ $t('Débito') }}</th><th class="text-end">{{ $t('Crédito') }}</th><th class="text-end">{{ $t('Saldo') }}</th></tr></thead>
                    <tbody>
                        <tr v-for="linha in balancete.filter((l) => l.debito || l.credito)" :key="linha.conta_id">
                            <td>{{ linha.codigo }} · {{ linha.nome }}</td>
                            <td>{{ rotulo(linha.tipo) }}</td>
                            <td class="text-end">{{ formatMoeda(linha.debito) }}</td>
                            <td class="text-end">{{ formatMoeda(linha.credito) }}</td>
                            <td class="text-end fw-semibold">{{ formatMoeda(linha.saldo) }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="fw-semibold">
                            <td colspan="2">{{ $t('Totais') }}</td>
                            <td class="text-end">{{ formatMoeda(balancete.reduce((s, l) => s + l.debito, 0)) }}</td>
                            <td class="text-end">{{ formatMoeda(balancete.reduce((s, l) => s + l.credito, 0)) }}</td>
                            <td />
                        </tr>
                    </tfoot>
                </table>
            </div>
        </template>
        <template v-else>
            <Loading v-if="!resultados" />
            <div v-else class="card-body row g-4">
                <div v-for="[titulo, linhas, total] in [[$t('Rendimentos'), resultados.rendimentos, resultados.total_rendimentos], [$t('Gastos'), resultados.gastos, resultados.total_gastos]]" :key="titulo" class="col-md-6">
                    <h2 class="h6 fw-semibold">{{ titulo }}</h2>
                    <ul class="list-group small">
                        <li v-for="linha in linhas" :key="linha.conta_id" class="list-group-item d-flex justify-content-between"><span>{{ linha.codigo }} · {{ linha.nome }}</span><span>{{ formatMoeda(linha.saldo) }}</span></li>
                        <li class="list-group-item d-flex justify-content-between fw-semibold bg-body-tertiary"><span>{{ $t('Total') }}</span><span>{{ formatMoeda(total) }}</span></li>
                    </ul>
                </div>
                <div class="col-12">
                    <div class="alert mb-0" :class="resultados.resultado >= 0 ? 'alert-success' : 'alert-danger'">
                        {{ $t('Resultado líquido do período') }}: <strong>{{ formatMoeda(resultados.resultado) }}</strong>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <RecursoCrud
        v-else-if="tab === 'lancamentos'"
        ref="lancamentosRef"
        endpoint="/contabilidade/lancamentos"
        :colunas="[
            { chave: 'numero', label: 'Nº' },
            { chave: 'data', label: $t('Data'), formato: 'data' },
            { chave: 'descricao', label: $t('Descrição') },
            { chave: 'linhas', label: $t('Movimento'), valor: (l) => l.linhas.map((x) => `${x.conta.codigo} ${Number(x.debito) ? 'D ' + formatMoeda(x.debito) : 'C ' + formatMoeda(x.credito)}`).join(' · ') },
        ]"
    >
        <template #topo>
            <button v-if="podeGerir" class="btn btn-primary" @click="novoLancamento"><Icon name="plus" :size="16" /> {{ $t('Lançamento manual') }}</button>
        </template>
    </RecursoCrud>

    <RecursoCrud
        v-else
        endpoint="/contabilidade/contas"
        :titulo="$t('conta')"
        :pode-gerir="podeGerir"
        :pesquisa="false"
        :padrao="{ tipo: 'gasto' }"
        :colunas="[
            { chave: 'codigo', label: $t('Código') },
            { chave: 'nome', label: $t('Nome') },
            { chave: 'tipo', label: $t('Tipo'), valor: (c) => rotulo(c.tipo) },
            { chave: 'sistema', label: $t('Plano base'), formato: 'sim_nao' },
        ]"
        :campos="[
            { chave: 'codigo', label: $t('Código'), obrigatorio: true },
            { chave: 'tipo', label: $t('Tipo'), tipo: 'select', opcoes: opcoesDe(['activo', 'passivo', 'capital', 'rendimento', 'gasto']), obrigatorio: true },
            { chave: 'nome', label: $t('Nome'), obrigatorio: true, col: 'col-12' },
        ]"
        @alterado="carregarContas"
    />

    <Modal v-if="modal" :title="$t('Lançamento manual')" size="lg" @close="modal = false">
        <form id="form-lancamento" class="d-grid gap-3" @submit.prevent="guardar">
            <div class="row g-3">
                <div class="col-md-4"><Field v-model="campos.data" type="date" :label="$t('Data')" required /></div>
                <div class="col-md-8"><Field v-model="campos.descricao" :label="$t('Descrição')" :error="errors.descricao" required /></div>
            </div>
            <div v-for="(linha, indice) in campos.linhas" :key="indice" class="row g-2 align-items-end">
                <div class="col-md-6"><Field v-model="linha.conta_id" :label="indice === 0 ? $t('Conta') : ''" :options="opcoesConta" required /></div>
                <div class="col-md-2"><Field v-model="linha.debito" type="number" :label="indice === 0 ? $t('Débito') : ''" /></div>
                <div class="col-md-2"><Field v-model="linha.credito" type="number" :label="indice === 0 ? $t('Crédito') : ''" /></div>
                <div class="col-md-2"><button v-if="campos.linhas.length > 2" type="button" class="btn btn-light text-danger" @click="campos.linhas.splice(indice, 1)"><Icon name="trash" :size="16" /></button></div>
            </div>
            <div class="d-flex align-items-center gap-3 small">
                <button type="button" class="btn btn-sm btn-outline-secondary" @click="campos.linhas.push({ conta_id: null, debito: null, credito: null })"><Icon name="plus" :size="14" /> {{ $t('Linha') }}</button>
                <span :class="totalDebito.toFixed(2) === totalCredito.toFixed(2) && totalDebito > 0 ? 'text-success' : 'text-danger'">
                    {{ $t('Débito') }} {{ formatMoeda(totalDebito) }} · {{ $t('Crédito') }} {{ formatMoeda(totalCredito) }}
                </span>
            </div>
            <div v-if="errors.linhas" class="small text-danger">{{ errors.linhas }}</div>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = false">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-lancamento" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Lançar') }}</button>
        </template>
    </Modal>
</template>
