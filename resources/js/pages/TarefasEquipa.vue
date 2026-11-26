<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../api';
import Icon from '../components/Icon.vue';
import PageHeader from '../components/PageHeader.vue';
import RecursoCrud from '../components/RecursoCrud.vue';
import { t } from '../i18n';
import { auth } from '../stores/auth';
import { notify } from '../stores/toast';
import { opcoesDe, rotulo } from '../utils';

/**
 * Tarefas da equipa: as atribuídas a si e as que criou; quem gere atribui tarefas a toda a equipa.
 */
const podeGerir = computed(() => auth.pode('tarefas_internas.gerir'));
const equipa = ref([]);
const minhas = ref(!podeGerir.value);
const PRIORIDADES = opcoesDe(['baixa', 'normal', 'alta', 'urgente']);
const ESTADOS = opcoesDe(['pendente', 'em_curso', 'concluida', 'cancelada']);
const CORES = { baixa: 'text-bg-light border', normal: 'text-bg-secondary', alta: 'text-bg-warning', urgente: 'text-bg-danger' };
const hojeIso = new Date().toISOString().slice(0, 10);

onMounted(async () => {
    equipa.value = (await api.get('/tarefas-equipa/equipa')).data.data.map((u) => ({ value: u.id, label: u.name }));
});

async function mudarEstado(item, estado, recarregar) {
    const corpo = item.criado_por === auth.user.id || podeGerir.value
        ? { titulo: item.titulo, descricao: item.descricao, responsavel_id: item.responsavel_id, prioridade: item.prioridade, prazo: item.prazo, notas: item.notas, estado }
        : { estado, notas: item.notas };
    await api.put(`/tarefas-equipa/${item.id}`, corpo);
    notify(t('Tarefa actualizada.'));
    recarregar();
}

function podeEditar(item) {
    return podeGerir.value || item.criado_por === auth.user.id;
}
</script>

<template>
    <PageHeader :title="$t('Tarefas da equipa')" :subtitle="$t('Tarefas atribuídas aos funcionários e professores da escola.')" />
    <label v-if="podeGerir" class="form-check form-switch mb-3">
        <input v-model="minhas" type="checkbox" class="form-check-input" />
        <span class="form-check-label small">{{ $t('Apenas as minhas tarefas') }}</span>
    </label>
    <RecursoCrud
        endpoint="/tarefas-equipa"
        :titulo="$t('tarefa')"
        pode-gerir
        :pode-eliminar="podeGerir"
        :parametros="{ minhas: minhas ? 1 : null }"
        :padrao="{ prioridade: 'normal', responsavel_id: auth.user.id, estado: 'pendente' }"
        :filtros="[{ chave: 'estado', label: $t('Todos os estados'), opcoes: [{ value: 'abertas', label: $t('Por concluir') }, ...ESTADOS] }, ...(podeGerir ? [{ chave: 'responsavel_id', label: $t('Toda a equipa'), opcoes: equipa }] : [])]"
        :colunas="[
            { chave: 'titulo', label: $t('Tarefa') },
            { chave: 'responsavel', label: $t('Responsável'), valor: (x) => x.responsavel?.name },
            { chave: 'prazo', label: $t('Prazo'), formato: 'data' },
            { chave: 'estado', label: $t('Estado'), valor: (x) => rotulo(x.estado) },
            { chave: 'autor', label: $t('Atribuída por'), valor: (x) => x.autor?.name },
        ]"
        :campos="[
            { chave: 'titulo', label: $t('Tarefa'), obrigatorio: true, col: 'col-12' },
            { chave: 'descricao', label: $t('Descrição'), tipo: 'textarea', col: 'col-12' },
            { chave: 'responsavel_id', label: $t('Responsável'), tipo: 'select', opcoes: podeGerir ? equipa : equipa.filter((u) => u.value === auth.user.id), obrigatorio: true },
            { chave: 'prioridade', label: $t('Prioridade'), tipo: 'select', opcoes: PRIORIDADES, obrigatorio: true, col: 'col-md-3' },
            { chave: 'prazo', label: $t('Prazo'), tipo: 'date', col: 'col-md-3' },
            { chave: 'estado', label: $t('Estado'), tipo: 'select', opcoes: ESTADOS, col: 'col-md-4' },
            { chave: 'notas', label: $t('Notas'), tipo: 'textarea', col: 'col-12' },
        ]"
    >
        <template #accoes="{ item, recarregar }">
            <span class="badge me-1" :class="CORES[item.prioridade]">{{ rotulo(item.prioridade) }}</span>
            <span v-if="item.prazo && item.prazo < hojeIso && ['pendente', 'em_curso'].includes(item.estado)" class="badge text-bg-danger me-1">{{ $t('Atrasada') }}</span>
            <button v-if="item.estado === 'pendente'" class="btn btn-sm btn-outline-primary" @click="mudarEstado(item, 'em_curso', recarregar)">{{ $t('Iniciar') }}</button>
            <button v-if="['pendente', 'em_curso'].includes(item.estado)" class="btn btn-sm btn-outline-success" @click="mudarEstado(item, 'concluida', recarregar)"><Icon name="check" :size="14" /></button>
            <span v-if="!podeEditar(item)" class="d-none" />
        </template>
    </RecursoCrud>
</template>
