<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { corDisciplina, minutos } from '../../utils';
import Icon from '../Icon.vue';

/**
 * Grelha semanal (tempos × dias). Cada aula: { id, dia_semana, tempo_lectivo_id, titulo, subtitulo?, detalhe?, cor }.
 * Em modo editável as células aceitam arrastar-e-largar e as aulas podem ser arrastadas ou retiradas.
 */
const props = defineProps({
    dias: { type: Array, required: true },
    tempos: { type: Array, required: true },
    aulas: { type: Array, required: true },
    editavel: { type: Boolean, default: false },
    aProcessar: { type: [String, null], default: null },
    destaque: { type: [Number, null], default: null },
});

const emit = defineEmits(['celula', 'largar', 'remover']);

const agora = ref(new Date());
let relogio = null;
onMounted(() => (relogio = setInterval(() => (agora.value = new Date()), 60000)));
onBeforeUnmount(() => clearInterval(relogio));

const diaHoje = computed(() => agora.value.getDay() || null);
const minutoActual = computed(() => agora.value.getHours() * 60 + agora.value.getMinutes());

/**
 * Linhas da grelha: tempos (com as células de cada dia) e uma linha de "Intervalo"
 * quando a pausa entre tempos é de 15 minutos ou mais.
 */
const linhas = computed(() => {
    const porCelula = new Map(props.aulas.map((aula) => [`${aula.dia_semana}-${aula.tempo_lectivo_id}`, aula]));
    const resultado = [];

    props.tempos.forEach((tempo, indice) => {
        const anterior = props.tempos[indice - 1];
        if (anterior && minutos(tempo.hora_inicio) - minutos(anterior.hora_fim) >= 15) {
            resultado.push({ intervalo: true, key: `i-${tempo.id}`, de: anterior.hora_fim, ate: tempo.hora_inicio });
        }

        const emCurso = minutoActual.value >= minutos(tempo.hora_inicio) && minutoActual.value < minutos(tempo.hora_fim);

        resultado.push({
            intervalo: false,
            key: `t-${tempo.id}`,
            tempo,
            emCurso,
            celulas: props.dias.map((dia) => {
                const chave = `${dia.value}-${tempo.id}`;
                return { chave, dia, aula: porCelula.get(chave) ?? null, agora: emCurso && dia.value === diaHoje.value };
            }),
        });
    });

    return resultado;
});

const alvo = ref(null);

function arrastarAula(event, aula) {
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('application/x-siga', JSON.stringify({ tipo: 'aula', id: aula.id }));
}

function permitir(event, chave) {
    if (!props.editavel) return;
    event.preventDefault();
    alvo.value = chave;
}

function largar(event, celula, tempo) {
    alvo.value = null;
    if (!props.editavel) return;
    try {
        const dados = JSON.parse(event.dataTransfer.getData('application/x-siga'));
        emit('largar', { dia: celula.dia, tempo, dados, aula: celula.aula });
    } catch {
        // Conteúdo arrastado que não pertence à grelha.
    }
}

function descricao(aula) {
    return [aula.titulo, aula.subtitulo, aula.detalhe].filter(Boolean).join(' · ');
}
</script>

<template>
    <div class="table-responsive">
        <table class="grelha w-100 small">
            <thead>
                <tr>
                    <th class="text-xs text-uppercase ls-wide text-body-secondary fw-semibold px-2 py-1" style="width: 6rem">{{ $t('Tempo') }}</th>
                    <th
                        v-for="dia in dias"
                        :key="dia.value"
                        class="text-center text-xs text-uppercase ls-wide fw-semibold rounded-2 px-2 py-1"
                        :class="dia.value === diaHoje ? 'bg-brand text-white' : 'text-body-secondary'"
                    >
                        <span class="d-none d-sm-inline">{{ dia.label }}</span>
                        <span class="d-sm-none">{{ dia.abreviatura }}</span>
                    </th>
                </tr>
            </thead>
            <tbody>
                <template v-for="linha in linhas" :key="linha.key">
                    <tr v-if="linha.intervalo">
                        <td :colspan="dias.length + 1" class="text-center text-xxs text-uppercase ls-wide text-body-tertiary bg-body-tertiary rounded-2 py-1">
                            {{ $t('Intervalo') }} · {{ linha.de }}–{{ linha.ate }}
                        </td>
                    </tr>
                    <tr v-else>
                        <td class="rounded-2 px-2 py-1 align-middle" :class="{ 'bg-brand-50': linha.emCurso && diaHoje }">
                            <p class="text-xs fw-semibold mb-0">{{ linha.tempo.numero }}.º</p>
                            <p class="text-xxs text-body-tertiary text-nowrap mb-0">{{ linha.tempo.hora_inicio }}–{{ linha.tempo.hora_fim }}</p>
                        </td>
                        <td
                            v-for="celula in linha.celulas"
                            :key="celula.chave"
                            class="celula"
                            :class="{
                                alvo: alvo === celula.chave,
                                agora: celula.agora,
                                'vazia-editavel': editavel && !celula.aula,
                                'cursor-pointer': editavel && celula.aula,
                            }"
                            @dragover="permitir($event, celula.chave)"
                            @dragleave="alvo = null"
                            @drop="largar($event, celula, linha.tempo)"
                            @click="emit('celula', { dia: celula.dia, tempo: linha.tempo, aula: celula.aula })"
                        >
                            <div v-if="aProcessar === celula.chave" class="d-flex h-100 align-items-center justify-content-center text-primary">
                                <span class="spinner-border spinner-border-sm" aria-hidden="true" />
                            </div>
                            <div
                                v-else-if="celula.aula"
                                class="aula"
                                :class="[editavel ? 'cursor-grab' : '', destaque !== null && celula.aula.cor !== destaque ? 'opacity-25' : '']"
                                :style="corDisciplina(celula.aula.cor)"
                                :draggable="editavel"
                                :title="descricao(celula.aula)"
                                @dragstart="arrastarAula($event, celula.aula)"
                            >
                                <p class="text-xs fw-semibold text-truncate mb-0">{{ celula.aula.titulo }}</p>
                                <p v-if="celula.aula.subtitulo" class="text-xxs text-truncate opacity-75 mb-0">{{ celula.aula.subtitulo }}</p>
                                <p v-if="celula.aula.detalhe" class="text-xxs text-truncate opacity-75 mb-0">{{ celula.aula.detalhe }}</p>
                                <button
                                    v-if="editavel"
                                    type="button"
                                    class="retirar no-print"
                                    :aria-label="$t('Retirar {disciplina}', { disciplina: celula.aula.titulo })"
                                    @click.stop="emit('remover', celula.aula)"
                                >
                                    <Icon name="x" :size="12" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>
</template>
