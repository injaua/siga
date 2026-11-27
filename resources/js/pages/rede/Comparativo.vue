<script setup>
import { computed, onMounted, ref } from 'vue';
import api, { parseError } from '../../api';
import BotaoExportar from '../../components/BotaoExportar.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import { t } from '../../i18n';

/**
 * Comparativo das escolas da rede: um indicador de cada vez em barras ordenadas (com a média da
 * rede como referência), a tabela completa e os alertas das escolas bem abaixo da média.
 */
const dados = ref(null);
const indicador = ref('positivas');

const erro = ref(null);

onMounted(async () => {
    try {
        dados.value = (await api.get('/rede/comparativo')).data.data;
    } catch (error) {
        erro.value = parseError(error).message;
    }
});

const ordenadas = computed(() => [...(dados.value?.escolas ?? [])]
    .filter((e) => e[indicador.value] !== null)
    .sort((a, b) => b[indicador.value] - a[indicador.value]));
const maximo = computed(() => (indicador.value === 'media' ? 20 : 100));
const media = computed(() => dados.value?.medias?.[indicador.value]);
const formatar = (valor) => (valor === null || valor === undefined ? '—' : indicador.value === 'media' ? Number(valor).toFixed(1) : `${Number(valor).toFixed(1)}%`);

const tabela = computed(() => ({
    colunas: [t('Escola'), t('Alunos'), t('Turmas'), t('Professores'), ...Object.values(dados.value?.indicadores ?? {}).map((r) => t(r))],
    linhas: (dados.value?.escolas ?? []).map((e) => [e.nome, e.alunos, e.turmas, e.professores, e.positivas ?? '—', e.media ?? '—', e.assiduidade ?? '—', e.cobranca ?? '—']),
}));
</script>

<template>
    <PageHeader :title="$t('Comparativo da rede')" :subtitle="$t('Indicadores das escolas lado a lado (trimestre actual, últimos 30 dias e propinas do ano).')" />
    <div v-if="erro" class="alert alert-warning" role="alert">{{ erro }}</div>
    <Loading v-else-if="!dados" />
    <template v-else>
        <div v-if="dados.alertas.length" class="alert alert-warning small">
            <p class="fw-semibold mb-1"><Icon name="alert" :size="14" /> {{ $t('Escolas mais de 10 pontos abaixo da média da rede') }}</p>
            <ul class="mb-0"><li v-for="(a, i) in dados.alertas" :key="i">{{ a.escola }}: {{ $t(dados.indicadores[a.indicador]) }} {{ a.valor }}% ({{ $t('média') }} {{ a.media }}%)</li></ul>
        </div>
        <div class="card mb-3">
            <div class="card-header bg-surface d-flex flex-wrap gap-2 align-items-center py-3">
                <h2 class="h6 fw-semibold mb-0 flex-grow-1">{{ $t(dados.indicadores[indicador]) }}</h2>
                <div class="btn-group btn-group-sm" role="group" :aria-label="$t('Indicador')">
                    <button v-for="(rotulo, chave) in dados.indicadores" :key="chave" type="button" class="btn" :class="indicador === chave ? 'btn-primary' : 'btn-outline-secondary'" :aria-pressed="indicador === chave" @click="indicador = chave">{{ $t(rotulo) }}</button>
                </div>
            </div>
            <div class="card-body">
                <p v-if="!ordenadas.length" class="small text-body-secondary mb-0">{{ $t('Sem dados para este indicador.') }}</p>
                <figure v-else class="mb-0" role="img" :aria-label="ordenadas.map((e) => `${e.nome}: ${formatar(e[indicador])}`).join(', ')">
                    <div v-for="e in ordenadas" :key="e.id" class="d-flex align-items-center gap-2 mb-2 small">
                        <span class="text-truncate" style="width: 14rem" :title="e.nome">{{ e.nome }}</span>
                        <div class="flex-grow-1 position-relative" style="height: 14px">
                            <div class="h-100" :style="{ width: `${Math.max(1, (e[indicador] / maximo) * 100)}%`, background: '#257de0', borderRadius: '0 4px 4px 0' }" :title="`${e.nome}: ${formatar(e[indicador])}`" />
                            <div v-if="media !== null" class="position-absolute top-0 h-100" :style="{ left: `${(media / maximo) * 100}%`, borderLeft: '2px solid var(--bs-emphasis-color)' }" />
                        </div>
                        <span class="fw-medium text-end" style="width: 4rem">{{ formatar(e[indicador]) }}</span>
                    </div>
                    <figcaption class="text-xs text-body-secondary mt-2">{{ $t('A linha vertical escura marca a média da rede: {media}.', { media: formatar(media) }) }}</figcaption>
                </figure>
            </div>
        </div>
        <div class="card">
            <div class="card-header bg-surface d-flex flex-wrap align-items-center gap-2 py-3">
                <h2 class="h6 fw-semibold mb-0 flex-grow-1">{{ $t('Todas as escolas') }}</h2>
                <BotaoExportar :titulo="$t('Comparativo da rede')" :obter="async () => tabela" />
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 small">
                    <thead><tr><th v-for="c in tabela.colunas" :key="c" class="text-nowrap">{{ c }}</th></tr></thead>
                    <tbody><tr v-for="(l, i) in tabela.linhas" :key="i"><td v-for="(v, j) in l" :key="j" :class="{ 'text-end': j > 0 }">{{ v }}</td></tr></tbody>
                </table>
            </div>
        </div>
    </template>
</template>
