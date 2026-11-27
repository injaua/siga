<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import api from '../../api';
import { TRIMESTRES, usePlanificacao } from '../../composables/usePlanificacao';
import { t } from '../../i18n';
import { formatDate } from '../../utils';
import Field from '../Field.vue';

/**
 * Dependência e dados de um documento do arquivo da planificação:
 * - programa de ensino: classe;
 * - plano analítico: o programa de que depende (de que herda a classe), a disciplina, o ano
 *   lectivo e o trimestre;
 * - plano quinzenal: o plano analítico de que depende e o período (início e fim, até 2 semanas).
 */
const props = defineProps({
    tipo: { type: String, required: true },
    erros: { type: Object, default: () => ({}) },
});
const dados = defineModel({ type: Object, required: true });

const { carregar, anos, classesPermitidas, disciplinasPermitidas } = usePlanificacao();
const TIPO_PAI = { analitico: 'programa', quinzenal: 'analitico' };
const tipoPai = computed(() => TIPO_PAI[props.tipo] ?? null);
const pais = ref([]);
const opcoesClasses = ref([]);

onMounted(async () => {
    await carregar();
    opcoesClasses.value = classesPermitidas().map((c) => ({ value: c, label: t('{n}.ª classe', { n: c }) }));
    if (tipoPai.value) pais.value = (await api.get(`/planificacao/arquivo/${tipoPai.value}/documentos`)).data.data;
    if (props.tipo === 'analitico' && !dados.value.ano_lectivo_id) dados.value.ano_lectivo_id = anos.value.find((a) => a.activo)?.value ?? null;
});

/** Ex.: "Programa de Biologia — 10.ª classe · Biologia · 2026, 2.º trimestre". */
function descrever(documento) {
    const partes = [t('{n}.ª classe', { n: documento.classe }), documento.disciplina?.nome];
    if (documento.ano_lectivo) partes.push(`${documento.ano_lectivo.ano}${documento.trimestre ? `, ${t('{n}.º trimestre', { n: documento.trimestre })}` : ''}`);
    return `${documento.titulo} — ${partes.filter(Boolean).join(' · ')}`;
}

const opcoesPais = computed(() => pais.value.map((d) => ({ value: d.id, label: descrever(d) })));
const paiEscolhido = computed(() => pais.value.find((d) => d.id === dados.value.documento_pai_id) ?? null);
// Plano analítico: as disciplinas da classe do programa escolhido.
const opcoesDisciplinas = computed(() => disciplinasPermitidas(paiEscolhido.value?.classe ?? null));
const trimestres = computed(() => TRIMESTRES.map((o) => ({ value: o.value, label: t('{n}.º trimestre', { n: o.value }) })));
/** Plano quinzenal: por omissão, duas semanas lectivas (de segunda a sexta da semana seguinte). */
watch(() => dados.value.data_inicio, (inicio) => {
    if (props.tipo !== 'quinzenal' || !inicio) return;
    const fim = new Date(`${inicio}T00:00:00`);
    fim.setDate(fim.getDate() + 11);
    const dias = dados.value.data_fim ? (new Date(`${dados.value.data_fim}T00:00:00`) - new Date(`${inicio}T00:00:00`)) / 86400000 : -1;
    // Data local (toISOString converteria para UTC e podia recuar um dia).
    if (dias < 0 || dias > 13) dados.value.data_fim = `${fim.getFullYear()}-${String(fim.getMonth() + 1).padStart(2, '0')}-${String(fim.getDate()).padStart(2, '0')}`;
});
</script>

<template>
    <template v-if="tipo === 'programa'">
        <div class="col-md-6"><Field v-model="dados.classe" :label="$t('Classe')" :options="opcoesClasses" :error="erros.classe" required /></div>
    </template>
    <template v-else-if="tipoPai">
        <div class="col-12">
            <Field v-model="dados.documento_pai_id" :label="tipo === 'analitico' ? $t('Programa de ensino') : $t('Plano analítico')" :options="opcoesPais" :error="erros.documento_pai_id" required />
            <p v-if="!pais.length" class="small text-warning-emphasis mt-1 mb-0">
                {{ tipo === 'analitico' ? $t('Ainda não há programas de ensino. Carregue primeiro o programa.') : $t('Ainda não há planos analíticos. Carregue primeiro o plano analítico.') }}
            </p>
            <p v-else-if="paiEscolhido && tipo === 'quinzenal'" class="small text-body-secondary mt-1 mb-0">{{ $t('Herda a classe, a disciplina, o ano e o trimestre do plano analítico.') }}</p>
            <p v-else-if="paiEscolhido" class="small text-body-secondary mt-1 mb-0">{{ $t('Herda a classe do programa de ensino.') }}</p>
        </div>
        <template v-if="tipo === 'analitico'">
            <div class="col-md-6"><Field v-model="dados.disciplina_id" :label="$t('Disciplina')" :options="opcoesDisciplinas" :error="erros.disciplina_id" required /></div>
            <div class="col-md-6"><Field v-model="dados.ano_lectivo_id" :label="$t('Ano lectivo')" :options="anos" :error="erros.ano_lectivo_id" required /></div>
            <div class="col-12 col-md-6"><Field v-model="dados.trimestre" :label="$t('Trimestre')" :options="trimestres" :error="erros.trimestre" required /></div>
        </template>
        <template v-else>
            <div class="col-md-6"><Field v-model="dados.data_inicio" type="date" :label="$t('Início')" :error="erros.data_inicio" required /></div>
            <div class="col-md-6">
                <Field v-model="dados.data_fim" type="date" :label="$t('Fim')" :error="erros.data_fim" :hint="$t('Até duas semanas.')" required />
            </div>
            <p v-if="dados.data_inicio && dados.data_fim" class="col-12 small text-body-secondary mb-0">{{ $t('Período: {inicio} a {fim}', { inicio: formatDate(dados.data_inicio), fim: formatDate(dados.data_fim) }) }}</p>
        </template>
    </template>
</template>
