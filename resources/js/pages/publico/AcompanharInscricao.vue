<script setup>
import { onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import api, { parseError } from '../../api';
import Loading from '../../components/Loading.vue';
import { t } from '../../i18n';
import { formatDate } from '../../utils';
import PaginaPublica from './PaginaPublica.vue';

/**
 * Acompanhamento público de uma pré-inscrição pelo código.
 */
const route = useRoute();
const dados = ref(null);
const erro = ref(null);
const ESTADOS = {
    submetida: t('Recebida, a aguardar análise'), em_analise: t('Em análise pela escola'), admitida: t('Admitido(a): dirija-se à secretaria para concluir a matrícula'),
    lista_espera: t('Em lista de espera'), rejeitada: t('Não admitido(a)'), matriculada: t('Matriculado(a)'),
};

onMounted(async () => {
    try {
        dados.value = (await api.get(`/publico/pre-inscricoes/${route.params.codigo}`)).data.data;
    } catch (e) {
        erro.value = parseError(e).message;
    }
});
</script>

<template>
    <PaginaPublica :titulo="$t('Acompanhar pré-inscrição')">
        <div v-if="erro" class="alert alert-danger">{{ erro }}</div>
        <Loading v-else-if="!dados" />
        <div v-else class="card card-body">
            <p class="fs-5 fw-semibold">{{ ESTADOS[dados.estado] }}</p>
            <p v-if="dados.posicao_lista_espera" class="mb-3">{{ $t('Posição na lista de espera: {n}.ª', { n: dados.posicao_lista_espera }) }}</p>
            <dl class="row mb-0">
                <dt class="col-sm-4">{{ $t('Número') }}</dt><dd class="col-sm-8">{{ dados.numero }}</dd>
                <dt class="col-sm-4">{{ $t('Candidato') }}</dt><dd class="col-sm-8">{{ dados.nome }}</dd>
                <dt class="col-sm-4">{{ $t('Classe') }}</dt><dd class="col-sm-8">{{ dados.classe }}.ª</dd>
                <dt class="col-sm-4">{{ $t('Escola') }}</dt><dd class="col-sm-8">{{ dados.escola }}</dd>
                <dt class="col-sm-4">{{ $t('Submetida em') }}</dt><dd class="col-sm-8">{{ formatDate(dados.submetida_em) }}</dd>
            </dl>
        </div>
    </PaginaPublica>
</template>
