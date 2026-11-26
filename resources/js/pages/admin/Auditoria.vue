<script setup>
import { onMounted, ref, watch } from 'vue';
import api from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import Pagination from '../../components/Pagination.vue';
import { useLista } from '../../composables/useForm';
import { formatDateTime } from '../../utils';

/**
 * Histórico de auditoria das operações de administração no âmbito do utilizador.
 */
const ACCOES = [
    { value: 'entidade.', label: 'Estrutura organizacional' },
    { value: 'utilizador.', label: 'Utilizadores' },
    { value: 'perfil.', label: 'Perfis e permissões' },
];

const { itens, meta, carregando, carregar } = useLista();
const filtros = ref({ q: '', accao: null, page: 1 });

function buscar() {
    carregar(() => api.get('/auditoria', { params: filtros.value }));
}

let temporizador;
watch(
    () => [filtros.value.q, filtros.value.accao],
    () => {
        clearTimeout(temporizador);
        temporizador = setTimeout(() => {
            filtros.value.page = 1;
            buscar();
        }, 300);
    },
);

onMounted(buscar);
</script>

<template>
    <PageHeader :title="$t('Auditoria')" :subtitle="$t('Histórico das operações de administração: quem fez, o quê e quando.')" />

    <div class="card">
        <div class="card-header bg-surface d-flex flex-wrap gap-2 py-3">
            <input v-model="filtros.q" type="search" class="form-control" style="max-width: 18rem" :placeholder="$t('Pesquisar descrição…')" />
            <select v-model="filtros.accao" class="form-select" style="max-width: 16rem">
                <option :value="null">{{ $t('Todas as operações') }}</option>
                <option v-for="accao in ACCOES" :key="accao.value" :value="accao.value">{{ $t(accao.label) }}</option>
            </select>
        </div>
        <Loading v-if="carregando" />
        <div v-else class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr>
                        <th>{{ $t('Data') }}</th>
                        <th>{{ $t('Utilizador') }}</th>
                        <th>{{ $t('Entidade') }}</th>
                        <th>{{ $t('Operação') }}</th>
                        <th>{{ $t('Descrição') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="registo in itens" :key="registo.id">
                        <td class="text-nowrap">{{ formatDateTime(registo.created_at) }}</td>
                        <td>{{ registo.user ?? $t('Sistema') }}</td>
                        <td>{{ registo.entidade ?? '—' }}</td>
                        <td><code class="text-xs">{{ registo.accao }}</code></td>
                        <td>
                            {{ registo.descricao }}
                            <p v-if="registo.ip" class="text-xs text-body-tertiary mb-0">IP {{ registo.ip }}</p>
                        </td>
                    </tr>
                </tbody>
            </table>
            <EmptyState v-if="!itens.length" :message="$t('Sem registos de auditoria.')" />
        </div>
        <Pagination :meta="meta" @page="(p) => { filtros.page = p; buscar(); }" />
    </div>
</template>
