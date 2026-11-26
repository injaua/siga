<script setup>
import { onMounted, ref } from 'vue';
import api from '../api';
import EmptyState from '../components/EmptyState.vue';
import Loading from '../components/Loading.vue';
import PageHeader from '../components/PageHeader.vue';
import Pagination from '../components/Pagination.vue';
import { auth } from '../stores/auth';
import { formatDataHora } from '../utils';

/**
 * Caixa de mensagens: comunicações recebidas na plataforma.
 */
const mensagens = ref(null);
const meta = ref(null);
const aberta = ref(null);

async function carregar(pagina = 1) {
    const { data } = await api.get('/mensagens', { params: { page: pagina } });
    mensagens.value = data.data;
    meta.value = data.meta;
    auth.mensagensPorLer = data.nao_lidas;
}

onMounted(carregar);

async function abrir(mensagem) {
    aberta.value = aberta.value?.id === mensagem.id ? null : mensagem;
    if (!mensagem.lido_em) {
        await api.post(`/mensagens/${mensagem.id}/lida`);
        mensagem.lido_em = new Date().toISOString();
        auth.mensagensPorLer = Math.max(0, (auth.mensagensPorLer ?? 1) - 1);
    }
}
</script>

<template>
    <PageHeader :title="$t('Mensagens')" :subtitle="$t('Comunicações recebidas da escola.')" />
    <Loading v-if="!mensagens" />
    <div v-else class="card">
        <div class="list-group list-group-flush">
            <button v-for="m in mensagens" :key="m.id" type="button" class="list-group-item list-group-item-action text-start" @click="abrir(m)">
                <div class="d-flex align-items-center gap-2">
                    <span v-if="!m.lido_em" class="badge rounded-pill text-bg-primary">{{ $t('Nova') }}</span>
                    <span class="fw-medium flex-grow-1" :class="{ 'fw-semibold': !m.lido_em }">{{ m.comunicacao?.assunto }}</span>
                    <span class="text-xs text-body-secondary">{{ m.comunicacao?.autor?.name }} · {{ formatDataHora(m.enviado_em) }}</span>
                </div>
                <p v-if="aberta?.id === m.id" class="small mt-2 mb-0" style="white-space: pre-wrap">{{ m.comunicacao?.mensagem }}</p>
            </button>
        </div>
        <EmptyState v-if="!mensagens.length" :message="$t('Não tem mensagens.')" />
        <Pagination :meta="meta" @page="carregar" />
    </div>
</template>
