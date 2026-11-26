<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { CORES_SERIE, GRELHA, escala, formatarCompacto, formatarValor } from './cores';

/**
 * Gráfico de colunas (valores por período) ou de linhas (evolução de várias séries no tempo),
 * com uma única escala, grelha discreta, legenda para duas ou mais séries, rótulo do valor mais
 * alto, tooltip ao passar o rato ou focar, e vista em tabela.
 */
const props = defineProps({
    grafico: { type: Object, required: true },
});

const ALTURA = 150;
const MARGEM = { topo: 14, direita: 8, baixo: 22, esquerda: 52 };

const contentor = ref(null);
const largura = ref(320);
const foco = ref(null);
const verTabela = ref(false);
let observador;

onMounted(() => {
    observador = new ResizeObserver(([entrada]) => (largura.value = Math.max(220, entrada.contentRect.width)));
    observador.observe(contentor.value);
});
onBeforeUnmount(() => observador?.disconnect());

const series = computed(() => props.grafico.series ?? []);
const categorias = computed(() => props.grafico.categorias ?? []);
const vazio = computed(() => series.value.every((serie) => serie.valores.every((valor) => !valor)));
const eixo = computed(() => escala(Math.max(0, ...series.value.flatMap((serie) => serie.valores))));
const areaLargura = computed(() => largura.value - MARGEM.esquerda - MARGEM.direita);
const areaAltura = ALTURA - MARGEM.topo - MARGEM.baixo;
const banda = computed(() => areaLargura.value / Math.max(1, categorias.value.length));
const y = (valor) => MARGEM.topo + areaAltura - (valor / eixo.value.topo) * areaAltura;
const xCentro = (indice) => MARGEM.esquerda + banda.value * indice + banda.value / 2;

// Colunas: no máximo 24px cada, com 2px entre colunas do mesmo grupo.
const larguraColuna = computed(() => Math.min(24, (banda.value * 0.7 - 2 * (series.value.length - 1)) / series.value.length));

function coluna(indiceSerie, indiceCategoria, valor) {
    const grupo = larguraColuna.value * series.value.length + 2 * (series.value.length - 1);
    const x = xCentro(indiceCategoria) - grupo / 2 + indiceSerie * (larguraColuna.value + 2);
    const topo = y(valor);
    const altura = Math.max(0, MARGEM.topo + areaAltura - topo);
    const r = Math.min(4, altura, larguraColuna.value / 2);
    const base = MARGEM.topo + areaAltura;
    // Extremidade arredondada (4px) e base recta, assente na linha de base.
    return altura <= 0 ? '' : `M${x},${base} V${topo + r} Q${x},${topo} ${x + r},${topo} H${x + larguraColuna.value - r} Q${x + larguraColuna.value},${topo} ${x + larguraColuna.value},${topo + r} V${base} Z`;
}

function linha(valores) {
    return valores.map((valor, indice) => `${indice ? 'L' : 'M'}${xCentro(indice)},${y(valor)}`).join(' ');
}

function area(valores) {
    const base = MARGEM.topo + areaAltura;
    return `${linha(valores)} L${xCentro(valores.length - 1)},${base} L${xCentro(0)},${base} Z`;
}

// Rótulo directo apenas no valor mais alto de cada série (nunca em todos os pontos).
function indiceMaximo(valores) {
    const maximo = Math.max(...valores);
    return maximo > 0 ? valores.indexOf(maximo) : -1;
}

const tooltip = computed(() => {
    if (foco.value === null) return null;
    const x = xCentro(foco.value);
    return { x: Math.min(Math.max(x, 70), largura.value - 70), categoria: categorias.value[foco.value], valores: series.value.map((serie) => serie.valores[foco.value]) };
});
</script>

<template>
    <figure class="mb-0">
        <figcaption class="d-flex align-items-center gap-2 mb-1">
            <span class="text-xs fw-medium text-body-secondary flex-grow-1">{{ grafico.titulo }}</span>
            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-xs" :aria-pressed="verTabela" @click="verTabela = !verTabela">{{ verTabela ? $t('Gráfico') : $t('Tabela') }}</button>
        </figcaption>

        <div v-if="series.length > 1 && !verTabela" class="d-flex flex-wrap gap-3 text-xs text-body-secondary mb-1" aria-hidden="true">
            <span v-for="(serie, indice) in series" :key="serie.nome" class="d-inline-flex align-items-center gap-1">
                <span class="d-inline-block rounded-1" :style="{ width: '10px', height: '10px', background: CORES_SERIE[indice] }" />{{ serie.nome }}
            </span>
        </div>

        <div v-show="!verTabela" ref="contentor" class="position-relative">
            <p v-if="vazio" class="small text-body-secondary mb-0 py-4 text-center">{{ $t('Sem dados no período.') }}</p>
            <svg v-else :width="largura" :height="ALTURA" role="img" :aria-label="grafico.titulo" @pointerleave="foco = null">
                <g>
                    <template v-for="marca in eixo.marcas" :key="marca">
                        <line :x1="MARGEM.esquerda" :x2="largura - MARGEM.direita" :y1="y(marca)" :y2="y(marca)" :style="{ stroke: GRELHA }" stroke-width="1" />
                        <text :x="MARGEM.esquerda - 6" :y="y(marca) + 3" text-anchor="end" class="grafico-texto">{{ formatarCompacto(marca, grafico.formato) }}</text>
                    </template>
                    <text v-for="(categoria, indice) in categorias" :key="categoria" :x="xCentro(indice)" :y="ALTURA - 6" text-anchor="middle" class="grafico-texto">{{ categoria }}</text>
                </g>

                <template v-if="grafico.tipo === 'linhas'">
                    <line v-if="foco !== null" :x1="xCentro(foco)" :x2="xCentro(foco)" :y1="MARGEM.topo" :y2="MARGEM.topo + areaAltura" style="stroke: var(--bs-secondary-color)" stroke-width="1" />
                    <template v-for="(serie, s) in series" :key="serie.nome">
                        <path v-if="series.length === 1" :d="area(serie.valores)" :fill="CORES_SERIE[s]" fill-opacity="0.1" />
                        <path :d="linha(serie.valores)" fill="none" :stroke="CORES_SERIE[s]" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />
                        <circle
                            v-for="(valor, c) in serie.valores"
                            v-show="foco === c || c === serie.valores.length - 1"
                            :key="c"
                            :cx="xCentro(c)"
                            :cy="y(valor)"
                            r="4"
                            :fill="CORES_SERIE[s]"
                            style="stroke: var(--bs-body-bg)"
                            stroke-width="2"
                        />
                    </template>
                </template>
                <template v-else>
                    <template v-for="(serie, s) in series" :key="serie.nome">
                        <path v-for="(valor, c) in serie.valores" :key="c" :d="coluna(s, c, valor)" :fill="CORES_SERIE[s]" :opacity="foco === null || foco === c ? 1 : 0.45" />
                        <text
                            v-if="indiceMaximo(serie.valores) >= 0 && series.length === 1"
                            :x="xCentro(indiceMaximo(serie.valores))"
                            :y="y(serie.valores[indiceMaximo(serie.valores)]) - 4"
                            text-anchor="middle"
                            class="grafico-texto fw-semibold"
                        >{{ formatarCompacto(serie.valores[indiceMaximo(serie.valores)], grafico.formato) }}</text>
                    </template>
                </template>

                <!-- Zonas de hover/foco (maiores do que as marcas), uma por período -->
                <rect
                    v-for="(categoria, c) in categorias"
                    :key="`zona-${c}`"
                    :x="MARGEM.esquerda + banda * c"
                    :y="MARGEM.topo"
                    :width="banda"
                    :height="areaAltura"
                    fill="transparent"
                    tabindex="0"
                    :aria-label="`${categoria}: ${series.map((serie) => `${serie.nome} ${formatarValor(serie.valores[c], grafico.formato)}`).join(', ')}`"
                    @pointermove="foco = c"
                    @focus="foco = c"
                    @blur="foco = null"
                />
            </svg>
            <div v-if="tooltip" class="grafico-tooltip" :style="{ left: `${tooltip.x}px` }">
                <p class="mb-1 text-body-secondary">{{ tooltip.categoria }}</p>
                <p v-for="(serie, s) in series" :key="serie.nome" class="mb-0 d-flex align-items-center gap-2">
                    <span class="d-inline-block rounded-1" :style="{ width: '8px', height: '8px', background: CORES_SERIE[s] }" />
                    <strong>{{ formatarValor(tooltip.valores[s], grafico.formato) }}</strong><span class="text-body-secondary">{{ serie.nome }}</span>
                </p>
            </div>
        </div>

        <div v-if="verTabela" class="table-responsive">
            <table class="table table-sm small mb-0">
                <thead><tr><th>{{ $t('Período') }}</th><th v-for="serie in series" :key="serie.nome" class="text-end">{{ serie.nome }}</th></tr></thead>
                <tbody>
                    <tr v-for="(categoria, c) in categorias" :key="categoria">
                        <td>{{ categoria }}</td>
                        <td v-for="serie in series" :key="serie.nome" class="text-end">{{ formatarValor(serie.valores[c], grafico.formato) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </figure>
</template>

<style scoped>
.grafico-texto {
    font-size: 10px;
    fill: var(--bs-secondary-color);
}
.grafico-tooltip {
    position: absolute;
    top: 0;
    transform: translateX(-50%);
    background: var(--bs-body-bg);
    border: 1px solid var(--bs-border-color);
    border-radius: 0.375rem;
    padding: 0.35rem 0.5rem;
    font-size: 0.75rem;
    pointer-events: none;
    white-space: nowrap;
    box-shadow: var(--bs-box-shadow-sm);
}
</style>
