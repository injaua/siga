<script setup>
import { onMounted, ref } from 'vue';
import api from '../../api';
import BoletimTabela from '../../components/BoletimTabela.vue';
import EmptyState from '../../components/EmptyState.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import { auth } from '../../stores/auth';

const boletim = ref(undefined);

onMounted(async () => {
    boletim.value = (await api.get('/boletim')).data.data;
});

function imprimir() {
    window.print();
}
</script>

<template>
    <PageHeader :title="$t('Notas e faltas')" :subtitle="$t('Médias trimestrais, média final por disciplina e faltas.')">
        <button class="btn btn-outline-secondary" :disabled="!boletim" @click="imprimir"><Icon name="print" :size="16" /> {{ $t('Imprimir') }}</button>
    </PageHeader>

    <Loading v-if="boletim === undefined" />
    <div v-else-if="!boletim" class="card">
        <EmptyState
            :message="auth.isEncarregado
                ? $t('O educando seleccionado não está matriculado numa turma do ano lectivo activo.')
                : $t('Não tem matrícula activa no ano lectivo corrente.')"
        />
    </div>
    <BoletimTabela v-else :boletim="boletim" />
</template>
