<script setup>
import { ref } from 'vue';
import api from '../../api';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import RecursoCrud from '../../components/RecursoCrud.vue';
import Spinner from '../../components/Spinner.vue';
import { useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { abrirImpressao, TIPOS_DOCUMENTO } from '../../utils';

/**
 * Pedidos de documentos à secretaria (aluno ou encarregado) e impressão quando estão prontos.
 */
const ESTADOS = { pendente: t('Pendente'), em_tratamento: t('Em tratamento'), pronto: t('Pronto'), rejeitado: t('Rejeitado'), entregue: t('Entregue') };
const tipos = Object.entries(TIPOS_DOCUMENTO).map(([value, label]) => ({ value, label: t(label) }));
const lista = ref(null);
const modal = ref(false);
const { campos, errors, processing, reset, submit } = useForm();

function novo() {
    reset({ tipo: 'declaracao_matricula', finalidade: '', observacoes: '' });
    modal.value = true;
}

async function guardar() {
    if (await submit((dados) => api.post('/pedidos-documentos', dados), t('Pedido enviado à secretaria.'))) {
        modal.value = false;
        lista.value?.recarregar();
    }
}
</script>

<template>
    <PageHeader :title="$t('Pedidos à secretaria')" :subtitle="$t('Peça declarações, certificados e outros documentos e imprima-os quando estiverem prontos.')" />

    <RecursoCrud
        ref="lista"
        endpoint="/pedidos-documentos"
        :titulo="$t('pedidos')"
        :pesquisa="false"
        :exportavel="false"
        :vazio="$t('Ainda não fez nenhum pedido.')"
        :colunas="[
            { chave: 'created_at', label: $t('Data'), formato: 'data' },
            { chave: 'tipo', label: $t('Documento'), valor: (p) => $t(TIPOS_DOCUMENTO[p.tipo] ?? p.tipo) },
            { chave: 'finalidade', label: $t('Finalidade') },
            { chave: 'estado', label: $t('Estado'), formato: 'badge', opcoes: Object.entries(ESTADOS).map(([value, label]) => ({ value, label })) },
            { chave: 'resposta', label: $t('Resposta da secretaria') },
        ]"
    >
        <template #topo>
            <button class="btn btn-primary" @click="novo"><Icon name="plus" :size="16" /> {{ $t('Novo pedido') }}</button>
        </template>
        <template #accoes="{ item }">
            <button v-if="['pronto', 'entregue'].includes(item.estado) && item.documento?.estado === 'emitido'" class="btn btn-sm btn-primary" @click="abrirImpressao(api, `/documentos-oficiais/${item.documento_oficial_id}/imprimir`)">
                <Icon name="file" :size="14" /> {{ $t('Imprimir') }}
            </button>
        </template>
    </RecursoCrud>

    <Modal v-if="modal" :title="$t('Novo pedido')" @close="modal = false">
        <form id="form-pedido" class="d-grid gap-3" @submit.prevent="guardar">
            <Field v-model="campos.tipo" :label="$t('Documento')" :options="tipos" :error="errors.tipo" required />
            <Field v-model="campos.finalidade" :label="$t('Para que fim?')" :placeholder="$t('ex.: abono de família, bolsa de estudo')" :error="errors.finalidade" />
            <Field v-model="campos.observacoes" type="textarea" :rows="3" :label="$t('Observações')" :error="errors.observacoes" />
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = false">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-pedido" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Enviar pedido') }}</button>
        </template>
    </Modal>
</template>
