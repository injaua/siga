<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../../api';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import RecursoCrud from '../../components/RecursoCrud.vue';
import Spinner from '../../components/Spinner.vue';
import StatCard from '../../components/StatCard.vue';
import Tabs from '../../components/Tabs.vue';
import { confirmar, useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { opcoesClasse } from '../../ensino';
import { formatDate, formatMoeda, hoje, opcoesDe, rotulo } from '../../utils';

/**
 * Finanças: cobranças (propinas e taxas), pagamentos com recibo e rubricas de cobrança.
 */
const tab = ref('cobrancas');
const resumo = ref(null);
const rubricas = ref([]);
const turmas = ref([]);
const cobrancasRef = ref(null);
const modal = ref(null);
const cobrancaAlvo = ref(null);
const { campos, errors, processing, reset, submit } = useForm();

const podeGerir = computed(() => auth.pode('financas.gerir'));
const podeReceber = computed(() => auth.pode('financas.receber'));
const tabs = computed(() => [
    { value: 'cobrancas', label: t('Cobranças') },
    { value: 'pagamentos', label: t('Pagamentos e recibos') },
    { value: 'rubricas', label: t('Rubricas') },
]);
const METODOS = opcoesDe(['numerario', 'mpesa', 'emola', 'mkesh', 'transferencia', 'deposito', 'cartao', 'cheque']);
const ESTADOS = opcoesDe(['pendente', 'parcial', 'paga', 'anulada', 'vencida']);
const opcoesRubrica = computed(() => rubricas.value.map((rubrica) => ({ value: rubrica.id, label: `${rubrica.nome} · ${formatMoeda(rubrica.valor)}` })));
const CORES = { pendente: 'text-bg-warning', parcial: 'text-bg-info', paga: 'text-bg-success', anulada: 'text-bg-secondary' };

async function carregarResumo() {
    resumo.value = (await api.get('/financas/resumo')).data.data;
}

async function carregarRubricas() {
    rubricas.value = (await api.get('/financas/rubricas', { params: { todos: 1, activo: 1 } })).data.data;
}

onMounted(async () => {
    carregarResumo();
    carregarRubricas();
    turmas.value = (await api.get('/turmas').catch(() => ({ data: { data: [] } }))).data.data.map((turma) => ({ value: turma.id, label: turma.nome }));
});

function emitirEmLote() {
    const mes = hoje().slice(0, 7);
    reset({ rubrica_id: rubricas.value[0]?.id ?? null, referencia: mes, vencimento: `${mes}-10`, classe: null, turma_id: null });
    modal.value = 'lote';
}

function pagar(cobranca) {
    cobrancaAlvo.value = cobranca;
    reset({ valor: Number(cobranca.valor) - Number(cobranca.valor_pago), data: hoje(), metodo: 'numerario', referencia: '' });
    modal.value = 'pagamento';
}

async function guardar() {
    const pedido = modal.value === 'lote'
        ? (dados) => api.post('/financas/cobrancas/gerar', dados).then((resposta) => notify(t('{n} cobranças emitidas.', { n: resposta.data.data.emitidas })))
        : (dados) => api.post(`/financas/cobrancas/${cobrancaAlvo.value.id}/pagamentos`, dados).then((resposta) => notify(t('Pagamento registado. Recibo {recibo}.', { recibo: resposta.data.data.recibo })));
    if (await submit(pedido)) {
        modal.value = null;
        cobrancasRef.value?.recarregar();
        carregarResumo();
    }
}

async function anular(cobranca, recarregar) {
    if (await confirmar(t('Anular a cobrança {descricao}?', { descricao: cobranca.descricao }), () => api.post(`/financas/cobrancas/${cobranca.id}/anular`), t('Cobrança anulada.'))) {
        recarregar();
        carregarResumo();
    }
}
</script>

<template>
    <PageHeader :title="$t('Finanças')" :subtitle="$t('Propinas, taxas, pagamentos e recibos.')" />

    <div v-if="resumo" class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3"><StatCard :label="$t('Emitido')" :value="formatMoeda(resumo.emitido)" icon="file" /></div>
        <div class="col-sm-6 col-xl-3"><StatCard :label="$t('Recebido')" :value="formatMoeda(resumo.recebido)" icon="check" tone="green" /></div>
        <div class="col-sm-6 col-xl-3"><StatCard :label="$t('Em dívida')" :value="formatMoeda(resumo.em_divida)" icon="clock" tone="amber" /></div>
        <div class="col-sm-6 col-xl-3"><StatCard :label="$t('Vencido')" :value="formatMoeda(resumo.vencido)" icon="alert" tone="slate" :hint="$t('{n} cobranças', { n: resumo.cobrancas_vencidas })" /></div>
    </div>

    <Tabs v-model="tab" :tabs="tabs" />

    <RecursoCrud
        v-if="tab === 'cobrancas'"
        ref="cobrancasRef"
        endpoint="/financas/cobrancas"
        :titulo="$t('cobrança')"
        :filtros="[{ chave: 'estado', label: $t('Todos os estados'), opcoes: ESTADOS }, { chave: 'turma_id', label: $t('Todas as turmas'), opcoes: turmas }]"
        :colunas="[
            { chave: 'aluno', label: $t('Aluno'), valor: (c) => `${c.aluno?.user?.name ?? ''} (${c.aluno?.numero_matricula ?? ''})` },
            { chave: 'turma', label: $t('Turma'), valor: (c) => c.aluno?.matricula_actual?.turma?.nome },
            { chave: 'descricao', label: $t('Descrição') },
            { chave: 'vencimento', label: $t('Vencimento'), formato: 'data' },
            { chave: 'valor', label: $t('Valor'), formato: 'moeda', classe: 'text-end' },
            { chave: 'valor_pago', label: $t('Pago'), formato: 'moeda', classe: 'text-end' },
        ]"
    >
        <template #topo>
            <button v-if="podeGerir" class="btn btn-primary" :disabled="!rubricas.length" @click="emitirEmLote"><Icon name="plus" :size="16" /> {{ $t('Emitir cobranças') }}</button>
        </template>
        <template #accoes="{ item, recarregar }">
            <span class="badge me-2" :class="CORES[item.estado]">{{ rotulo(item.estado) }}</span>
            <button v-if="podeReceber && ['pendente', 'parcial'].includes(item.estado)" class="btn btn-sm btn-outline-success" @click="pagar(item)">{{ $t('Receber') }}</button>
            <button v-if="podeGerir && item.estado === 'pendente'" class="btn btn-sm btn-light text-danger" :title="$t('Anular')" @click="anular(item, recarregar)"><Icon name="x" :size="16" /></button>
        </template>
    </RecursoCrud>

    <RecursoCrud
        v-else-if="tab === 'pagamentos'"
        endpoint="/financas/pagamentos"
        :colunas="[
            { chave: 'recibo', label: $t('Recibo') },
            { chave: 'data', label: $t('Data'), formato: 'data' },
            { chave: 'aluno', label: $t('Aluno'), valor: (p) => p.cobranca?.aluno?.user?.name },
            { chave: 'descricao', label: $t('Descrição'), valor: (p) => p.cobranca?.descricao },
            { chave: 'metodo', label: $t('Método'), valor: (p) => rotulo(p.metodo) },
            { chave: 'valor', label: $t('Valor'), formato: 'moeda', classe: 'text-end' },
            { chave: 'user', label: $t('Recebido por'), valor: (p) => p.user?.name },
        ]"
    />

    <RecursoCrud
        v-else
        endpoint="/financas/rubricas"
        :titulo="$t('rubrica')"
        :pode-gerir="podeGerir"
        :padrao="{ tipo: 'propina', periodicidade: 'mensal', activo: true }"
        :filtros="[{ chave: 'tipo', label: $t('Todos os tipos'), opcoes: opcoesDe(['propina', 'matricula', 'taxa', 'exame', 'material', 'multa', 'outro']) }]"
        :colunas="[
            { chave: 'nome', label: $t('Nome') },
            { chave: 'tipo', label: $t('Tipo'), valor: (r) => rotulo(r.tipo) },
            { chave: 'periodicidade', label: $t('Periodicidade'), valor: (r) => rotulo(r.periodicidade) },
            { chave: 'classe', label: $t('Classe'), valor: (r) => (r.classe ? `${r.classe}.ª` : $t('Todas')) },
            { chave: 'valor', label: $t('Valor'), formato: 'moeda', classe: 'text-end' },
            { chave: 'activo', label: $t('Activa'), formato: 'sim_nao' },
        ]"
        :campos="[
            { chave: 'nome', label: $t('Nome'), obrigatorio: true, col: 'col-12' },
            { chave: 'tipo', label: $t('Tipo'), tipo: 'select', opcoes: opcoesDe(['propina', 'matricula', 'taxa', 'exame', 'material', 'multa', 'outro']), obrigatorio: true },
            { chave: 'periodicidade', label: $t('Periodicidade'), tipo: 'select', opcoes: opcoesDe(['unica', 'mensal', 'trimestral', 'anual']), obrigatorio: true },
            { chave: 'valor', label: $t('Valor (MT)'), tipo: 'number', obrigatorio: true },
            { chave: 'classe', label: $t('Classe (vazio = todas)'), tipo: 'select', opcoes: opcoesClasse() },
            { chave: 'activo', label: $t('Activa'), tipo: 'checkbox' },
        ]"
        @alterado="carregarRubricas"
    />

    <Modal v-if="modal" :title="modal === 'lote' ? $t('Emitir cobranças') : $t('Registar pagamento')" @close="modal = null">
        <form id="form-financas" class="d-grid gap-3" @submit.prevent="guardar">
            <template v-if="modal === 'lote'">
                <Field v-model="campos.rubrica_id" :label="$t('Rubrica')" :options="opcoesRubrica" :error="errors.rubrica_id" required />
                <div class="row g-3">
                    <div class="col-6"><Field v-model="campos.referencia" :label="$t('Referência (ex.: 2026-03)')" :error="errors.referencia" required /></div>
                    <div class="col-6"><Field v-model="campos.vencimento" type="date" :label="$t('Vencimento')" :error="errors.vencimento" required /></div>
                    <div class="col-6"><Field v-model="campos.classe" :label="$t('Classe (opcional)')" :options="opcoesClasse()" :vazio="$t('— Todas —')" :error="errors.classe" /></div>
                    <div class="col-6"><Field v-model="campos.turma_id" :label="$t('Turma (opcional)')" :options="turmas" :vazio="$t('— Todas —')" :error="errors.turma_id" /></div>
                </div>
                <p class="text-xs text-body-secondary mb-0">{{ $t('É emitida uma cobrança a cada aluno matriculado no ano corrente; as já emitidas não se repetem.') }}</p>
            </template>
            <template v-else>
                <p class="small mb-0">{{ cobrancaAlvo.descricao }} · {{ cobrancaAlvo.aluno?.user?.name }} · {{ $t('em dívida') }}: <strong>{{ formatMoeda(cobrancaAlvo.valor - cobrancaAlvo.valor_pago) }}</strong> ({{ $t('vence a {data}', { data: formatDate(cobrancaAlvo.vencimento) }) }})</p>
                <div class="row g-3">
                    <div class="col-6"><Field v-model="campos.valor" type="number" :label="$t('Valor (MT)')" :error="errors.valor" required /></div>
                    <div class="col-6"><Field v-model="campos.data" type="date" :label="$t('Data')" :error="errors.data" required /></div>
                    <div class="col-6"><Field v-model="campos.metodo" :label="$t('Método')" :options="METODOS" :error="errors.metodo" required /></div>
                    <div class="col-6"><Field v-model="campos.referencia" :label="$t('Referência da transacção')" :error="errors.referencia" /></div>
                </div>
            </template>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = null">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-financas" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Confirmar') }}</button>
        </template>
    </Modal>
</template>
