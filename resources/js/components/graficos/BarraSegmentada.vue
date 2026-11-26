<script setup>
import { computed, ref } from 'vue';
import { CORES_SERIE, formatarValor } from './cores';

/**
 * Divisão de um todo em até seis partes: barra segmentada de 28px, cada parte com a sua
 * percentagem (quando cabe), legenda com os nomes pela mesma ordem e vista em tabela.
 */
const props = defineProps({ segmentos: { type: Object, required: true } });
const verTabela = ref(false);

const total = computed(() => props.segmentos.partes.reduce((soma, parte) => soma + Number(parte.valor), 0));
const partes = computed(() => props.segmentos.partes.map((parte, indice) => {
    const quota = total.value ? Number(parte.valor) / total.value : 0;
    return { ...parte, cor: CORES_SERIE[indice % CORES_SERIE.length], quota, percentagem: `${Math.round(quota * 100)}%` };
}));
// Texto escuro sobre os tons claros (amarelo, magenta, verde-água), branco sobre os restantes.
const ESCURO = new Set(['#f2a600', '#ee7fac', '#00b894', '#f47230']);
</script>

<template>
    <figure class="mb-0">
        <figcaption class="d-flex align-items-center gap-2 mb-1">
            <span class="text-xs fw-medium text-body-secondary flex-grow-1">{{ segmentos.titulo }}</span>
            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-xs" :aria-pressed="verTabela" @click="verTabela = !verTabela">{{ verTabela ? $t('Gráfico') : $t('Tabela') }}</button>
        </figcaption>
        <template v-if="!verTabela">
            <div class="d-flex" style="height: 28px; gap: 2px" role="img" :aria-label="`${segmentos.titulo}: ${partes.map((p) => `${p.label} ${formatarValor(p.valor, segmentos.formato)} (${p.percentagem})`).join(', ')}`">
                <div
                    v-for="parte in partes"
                    :key="parte.label"
                    class="d-flex align-items-center px-1 text-xs fw-semibold overflow-hidden"
                    :style="{ flex: `${parte.quota} 1 0`, background: parte.cor, borderRadius: '4px', color: ESCURO.has(parte.cor) ? '#191919' : '#fff', minWidth: '4px' }"
                    :title="`${parte.label}: ${formatarValor(parte.valor, segmentos.formato)} (${parte.percentagem})`"
                    tabindex="0"
                >
                    <span v-if="parte.quota >= 0.1">{{ parte.percentagem }}</span>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-3 text-xs text-body-secondary mt-1">
                <span v-for="parte in partes" :key="parte.label" class="d-inline-flex align-items-center gap-1">
                    <span class="d-inline-block rounded-1" :style="{ width: '10px', height: '10px', background: parte.cor }" />{{ parte.label }}<template v-if="parte.quota < 0.1"> ({{ parte.percentagem }})</template>
                </span>
            </div>
        </template>
        <table v-else class="table table-sm small mb-0">
            <tbody>
                <tr v-for="parte in partes" :key="parte.label"><td>{{ parte.label }}</td><td class="text-end">{{ formatarValor(parte.valor, segmentos.formato) }}</td><td class="text-end text-body-secondary">{{ parte.percentagem }}</td></tr>
            </tbody>
        </table>
    </figure>
</template>
