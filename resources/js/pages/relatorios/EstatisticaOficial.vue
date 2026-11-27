<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import api, { parseError } from '../../api';
import BotaoExportar from '../../components/BotaoExportar.vue';
import Field from '../../components/Field.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import Tabs from '../../components/Tabs.vue';
import { t } from '../../i18n';

/**
 * Mapas estatísticos da escola: efectivos (levantamento de 3 de Março) e aproveitamento do ano,
 * prontos a exportar para Excel ou imprimir.
 */
const tab = ref('efectivos');
const tabs = [{ value: 'efectivos', label: t('Efectivos escolares') }, { value: 'aproveitamento', label: t('Aproveitamento') }];
const anos = ref([]);
const anoId = ref(null);
const dados = ref(null);
const erro = ref(null);

onMounted(async () => {
    try {
        anos.value = (await api.get('/anos-lectivos')).data.data;
        anoId.value = anos.value.find((a) => a.activo)?.id ?? anos.value[0]?.id ?? null;
    } catch (error) {
        erro.value = parseError(error).message;
    }
});

/** Sem acesso (ex.: um âmbito pedagógico) ou com falha, mostra a mensagem em vez de ficar a carregar. */
async function carregar() {
    dados.value = null;
    erro.value = null;
    if (!anoId.value) return;
    try {
        dados.value = (await api.get(`/relatorios/estatistica-oficial/${tab.value}`, { params: { ano_lectivo_id: anoId.value } })).data.data;
    } catch (error) {
        erro.value = parseError(error).message;
    }
}
watch([tab, anoId], carregar);

const tabelas = computed(() => {
    if (!dados.value) return [];
    if (tab.value === 'efectivos') {
        const d = dados.value;
        return [
            {
                titulo: t('Alunos matriculados por classe ({data})', { data: d.data_referencia }),
                colunas: [t('Classe'), t('Turmas'), 'HM', 'M', t('Repetentes HM'), t('Repetentes M')],
                linhas: [...d.por_classe.map((l) => [`${l.classe}.ª`, l.turmas, l.hm, l.m, l.repetentes_hm, l.repetentes_m]), [t('Total'), d.totais.turmas, d.totais.hm, d.totais.m, d.totais.repetentes_hm, d.totais.repetentes_m]],
            },
            {
                titulo: t('Alunos por idade e classe'),
                colunas: [t('Classe'), ...d.idades.map((i) => `${i} ${t('anos')}`), t('Sem data')],
                linhas: d.por_idade.map((l) => [`${l.classe}.ª`, ...d.idades.map((i) => l[i] ?? 0), l.sem_data]),
            },
            { titulo: t('Professores'), colunas: ['HM', 'M'], linhas: [[d.professores.hm, d.professores.m]] },
        ];
    }
    const d = dados.value;
    const linha = (l, rotulo) => [rotulo, l.matriculados_hm, l.matriculados_m, l.desistentes, l.transferidos, l.avaliados_hm, l.aprovados_hm, l.aprovados_m, l.reprovados_hm, l.sem_situacao, l.taxa_aprovacao === null ? '—' : `${l.taxa_aprovacao}%`];
    return [{
        titulo: t('Mapa de aproveitamento {ano}', { ano: d.ano }),
        colunas: [t('Classe'), t('Matric. HM'), t('Matric. M'), t('Desistentes'), t('Transferidos'), t('Avaliados'), t('Aprovados HM'), t('Aprovados M'), t('Reprovados'), t('Sem situação'), t('Taxa de aprovação')],
        linhas: [...d.por_classe.map((l) => linha(l, `${l.classe}.ª`)), linha(d.totais, t('Total'))],
    }];
});
</script>

<template>
    <PageHeader :title="$t('Estatística oficial')" :subtitle="$t('Mapas para os levantamentos escolares. Confirme o formato pedido pela sua direcção distrital ou provincial.')" />
    <div class="d-flex flex-wrap gap-2 align-items-end mb-3">
        <div style="min-width: 12rem"><Field v-model="anoId" :label="$t('Ano lectivo')" :options="anos.map((a) => ({ value: a.id, label: String(a.ano) }))" /></div>
    </div>
    <Tabs v-model="tab" :tabs="tabs" />
    <div v-if="erro" class="alert alert-warning" role="alert">{{ erro }}</div>
    <Loading v-else-if="!dados" />
    <div v-for="tabela in tabelas" v-else :key="tabela.titulo" class="card mb-3">
        <div class="card-header bg-surface d-flex flex-wrap align-items-center gap-2 py-3">
            <h2 class="h6 fw-semibold mb-0 flex-grow-1">{{ tabela.titulo }}</h2>
            <BotaoExportar :titulo="tabela.titulo" :obter="async () => tabela" />
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-bordered align-middle mb-0 small text-center">
                <thead class="table-light"><tr><th v-for="c in tabela.colunas" :key="c">{{ c }}</th></tr></thead>
                <tbody><tr v-for="(l, i) in tabela.linhas" :key="i" :class="{ 'fw-semibold': l[0] === $t('Total') }"><td v-for="(v, j) in l" :key="j">{{ v }}</td></tr></tbody>
            </table>
        </div>
    </div>
    <p class="text-xs text-body-secondary">{{ $t('HM = homens e mulheres; M = mulheres. Idade em 3 de Março do ano lectivo. Repetente: aluno que já esteve matriculado na mesma classe num ano anterior.') }}</p>
</template>
