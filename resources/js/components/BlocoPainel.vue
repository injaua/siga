<script setup>
import { computed } from 'vue';
import { formatMoeda } from '../utils';
import BarraSegmentada from './graficos/BarraSegmentada.vue';
import GraficoSerie from './graficos/GraficoSerie.vue';
import MedidorLista from './graficos/MedidorLista.vue';
import Icon from './Icon.vue';

/**
 * Bloco do painel de um perfil: indicadores, gráfico (colunas ou linhas), barra segmentada,
 * medidores, barras ordenadas, tabela e lista, conforme os dados que o bloco trouxer.
 */
const props = defineProps({ bloco: { type: Object, required: true } });

const TONS = {
    brand: 'text-primary', green: 'text-success', amber: 'text-warning-emphasis', red: 'text-danger', slate: 'text-body-secondary',
};
const BADGES = { brand: 'text-bg-primary', green: 'text-bg-success', amber: 'text-bg-warning', red: 'text-bg-danger' };

const maximo = computed(() => Math.max(1, ...(props.bloco.barras?.itens ?? []).map((item) => item.valor)));
// Barras ordenadas da maior para a menor (comparação de partes).
const barrasOrdenadas = computed(() => [...(props.bloco.barras?.itens ?? [])].sort((a, b) => b.valor - a.valor));

function celula(coluna, linha) {
    const conteudo = linha[coluna.chave];
    if (coluna.formato === 'moeda') return formatMoeda(conteudo);
    return conteudo ?? '—';
}

function valor(indicador) {
    if (indicador.formato === 'moeda') return formatMoeda(indicador.valor);
    return indicador.valor ?? '—';
}
</script>

<template>
    <div class="card h-100">
        <div class="card-header bg-surface d-flex align-items-center gap-2 py-3">
            <Icon :name="bloco.icon" :size="18" class="text-primary" />
            <h2 class="h6 fw-semibold mb-0 flex-grow-1">{{ bloco.titulo }}</h2>
            <RouterLink v-if="bloco.rota" :to="{ name: bloco.rota, params: bloco.params ?? {}, query: bloco.query ?? {} }" class="small text-decoration-none">{{ $t('Abrir') }} →</RouterLink>
        </div>
        <div class="card-body d-grid gap-3 align-content-start">
            <div v-if="bloco.indicadores?.length" class="row g-2">
                <div v-for="indicador in bloco.indicadores" :key="indicador.label" :class="bloco.indicadores.length > 2 ? 'col-6' : 'col'">
                    <div class="border rounded-3 p-2 h-100">
                        <p class="text-xs text-body-secondary mb-0">{{ indicador.label }}</p>
                        <p class="fw-semibold mb-0 text-truncate" :class="[TONS[indicador.tom], String(valor(indicador)).length > 12 ? 'small' : 'fs-5']" :title="String(valor(indicador))">{{ valor(indicador) }}</p>
                        <p v-if="indicador.dica" class="text-xxs text-body-secondary text-truncate mb-0" :title="indicador.dica">{{ indicador.dica }}</p>
                    </div>
                </div>
            </div>

            <GraficoSerie v-if="bloco.grafico" :grafico="bloco.grafico" />
            <BarraSegmentada v-if="bloco.segmentos" :segmentos="bloco.segmentos" />
            <MedidorLista v-if="bloco.medidores?.itens?.length" :medidores="bloco.medidores" />

            <div v-if="bloco.barras?.itens?.length">
                <p class="text-xs fw-medium text-body-secondary mb-2">{{ bloco.barras.titulo }}</p>
                <div v-for="item in barrasOrdenadas" :key="item.label" class="d-flex align-items-center gap-2 small mb-1">
                    <span class="text-body-secondary text-truncate flex-shrink-0" style="width: 7rem">{{ item.label }}</span>
                    <div class="flex-grow-1" style="height: 10px"><div class="h-100" :style="{ width: `${Math.max(1, (item.valor / maximo) * 100)}%`, background: '#257de0', borderRadius: '0 4px 4px 0' }" :title="`${item.label}: ${item.valor}`" /></div>
                    <span class="text-nowrap text-end" style="min-width: 4rem">{{ bloco.barras.formato === 'moeda' ? formatMoeda(item.valor) : item.valor }}</span>
                </div>
            </div>

            <figure v-if="bloco.tabela" class="mb-0">
                <figcaption class="text-xs fw-medium text-body-secondary mb-1">{{ bloco.tabela.titulo }}</figcaption>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle small mb-0">
                        <thead>
                            <tr><th v-for="coluna in bloco.tabela.colunas" :key="coluna.chave" class="text-body-secondary fw-medium text-nowrap" :class="{ 'text-end': coluna.alinhar === 'end' }">{{ coluna.label }}</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="(linha, indice) in bloco.tabela.linhas" :key="indice">
                                <td v-for="(coluna, c) in bloco.tabela.colunas" :key="coluna.chave" :class="{ 'text-end text-nowrap': coluna.alinhar === 'end', 'text-danger': linha.alerta && c === 0 }">
                                    <Icon v-if="linha.alerta && c === 0" name="alert" :size="12" class="me-1" :aria-label="$t('Atenção')" />{{ celula(coluna, linha) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </figure>

            <div v-if="bloco.lista">
                <p v-if="bloco.lista.titulo" class="text-xs fw-medium text-body-secondary mb-2">{{ bloco.lista.titulo }}</p>
                <ul v-if="bloco.lista.itens.length" class="list-unstyled small mb-0 d-grid gap-2">
                    <li v-for="(item, indice) in bloco.lista.itens" :key="indice" class="d-flex align-items-start gap-2">
                        <div class="min-w-0 flex-grow-1">
                            <p class="mb-0 text-truncate" :title="item.titulo">{{ item.titulo }}</p>
                            <p v-if="item.subtitulo" class="text-xs text-body-secondary mb-0 text-truncate" :title="item.subtitulo">{{ item.subtitulo }}</p>
                        </div>
                        <span v-if="item.valor" class="badge text-nowrap" :class="BADGES[item.tom] ?? 'text-bg-light border'">{{ item.valor }}</span>
                    </li>
                </ul>
                <p v-else class="small text-body-secondary mb-0">{{ bloco.lista.vazio }}</p>
            </div>
        </div>
    </div>
</template>
