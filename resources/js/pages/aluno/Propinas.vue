<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import Spinner from '../../components/Spinner.vue';
import { useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { formatDate, formatMoeda } from '../../utils';

/**
 * Propinas e taxas do aluno: o que está em dívida, os recibos e o pagamento por M-Pesa ou e-Mola.
 */
const cobrancas = ref(null);
const metodos = ref([]);
const alvo = ref(null);
const { campos, errors, processing, reset, submit } = useForm();
const NOMES = { mpesa: 'M-Pesa', emola: 'e-Mola' };

const emDivida = computed(() => (cobrancas.value ?? []).reduce((soma, c) => soma + Number(c.valor) - Number(c.valor_pago), 0));

async function carregar() {
    const [c, m] = await Promise.allSettled([api.get('/financas/minhas-cobrancas'), api.get('/financas/pagamentos-online/metodos')]);
    cobrancas.value = c.status === 'fulfilled' ? c.value.data.data : [];
    metodos.value = m.status === 'fulfilled' ? m.value.data.data : [];
}

onMounted(carregar);

function pagar(cobranca) {
    alvo.value = cobranca;
    reset({ metodo: metodos.value[0], telefone: auth.user?.telefone ?? '', valor: Number(cobranca.valor) - Number(cobranca.valor_pago) });
}

async function confirmar() {
    let resultado = null;
    const ok = await submit(async (dados) => {
        resultado = (await api.post(`/financas/minhas-cobrancas/${alvo.value.id}/pagar`, dados)).data.data;
    }, null);
    if (!ok) return;
    alvo.value = null;
    if (resultado.estado === 'confirmado') notify(t('Pagamento confirmado. Recibo {recibo}.', { recibo: resultado.pagamento?.recibo ?? '' }));
    else if (resultado.estado === 'pendente') notify(t('Pedido enviado: confirme o pagamento no seu telemóvel. O recibo aparece aqui quando o provedor confirmar.'), 'info');
    else notify(resultado.mensagem || t('O pagamento não foi concluído.'), 'error');
    carregar();
}
</script>

<template>
    <PageHeader :title="$t('Propinas e pagamentos')" :subtitle="$t('Cobranças do aluno, recibos e pagamento por carteira móvel.')" />
    <Loading v-if="cobrancas === null" />
    <template v-else>
        <div class="card card-body mb-3 d-flex flex-row align-items-center gap-3">
            <div class="flex-grow-1">
                <div class="text-xs text-body-secondary">{{ $t('Total em dívida') }}</div>
                <div class="fs-3 fw-semibold">{{ formatMoeda(emDivida) }}</div>
            </div>
            <div v-if="!metodos.length" class="small text-body-secondary">{{ $t('A escola ainda não activou os pagamentos electrónicos: pague na secretaria.') }}</div>
        </div>
        <div class="card">
            <EmptyState v-if="!cobrancas.length" :message="$t('Não há cobranças.')" />
            <div v-else class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>{{ $t('Descrição') }}</th><th>{{ $t('Vencimento') }}</th><th class="text-end">{{ $t('Valor') }}</th><th class="text-end">{{ $t('Pago') }}</th><th>{{ $t('Recibos') }}</th><th class="text-end">{{ $t('Acções') }}</th></tr></thead>
                    <tbody>
                        <tr v-for="c in cobrancas" :key="c.id">
                            <td>{{ c.descricao }}</td>
                            <td :class="{ 'text-danger': c.estado !== 'paga' && c.vencimento < new Date().toISOString().slice(0, 10) }">{{ formatDate(c.vencimento) }}</td>
                            <td class="text-end">{{ formatMoeda(c.valor) }}</td>
                            <td class="text-end">{{ formatMoeda(c.valor_pago) }}</td>
                            <td class="small">{{ (c.pagamentos ?? []).map((p) => p.recibo).join(', ') || '—' }}</td>
                            <td class="text-end">
                                <span v-if="c.estado === 'paga'" class="badge text-bg-success"><Icon name="check" :size="12" /> {{ $t('Paga') }}</span>
                                <button v-else-if="metodos.length && auth.pode('portal.aluno', 'portal.encarregado')" class="btn btn-sm btn-primary" @click="pagar(c)">{{ $t('Pagar') }}</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </template>

    <Modal v-if="alvo" :title="$t('Pagar: {descricao}', { descricao: alvo.descricao })" @close="alvo = null">
        <form id="form-pagar" class="d-grid gap-3" @submit.prevent="confirmar">
            <Field v-model="campos.metodo" :label="$t('Método')" :options="metodos.map((m) => ({ value: m, label: NOMES[m] }))" :error="errors.metodo" required />
            <Field v-model="campos.telefone" :label="$t('Número de telemóvel')" placeholder="84 123 4567" :error="errors.telefone" required />
            <Field v-model="campos.valor" type="number" :label="$t('Valor (MT)')" :error="errors.valor" required />
            <p class="text-xs text-body-secondary mb-0">{{ $t('Vai receber no telemóvel um pedido de confirmação com o seu PIN. Não feche esta página até concluir.') }}</p>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="alvo = null">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-pagar" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Pagar {valor}', { valor: formatMoeda(campos.valor) }) }}</button>
        </template>
    </Modal>
</template>
