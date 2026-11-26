<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import api from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import Tabs from '../../components/Tabs.vue';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { formatDate, formatNota, notaClass } from '../../utils';

const route = useRoute();
const turmas = ref([]);
const turmaId = ref(route.query.turma ? Number(route.query.turma) : null);
const tipo = ref('desempenho');
const trimestre = ref(auth.opcoes?.trimestre_actual ?? 1);
const dados = ref(null);
const carregando = ref(false);

const caminhos = { lista: 'lista-nominal', desempenho: 'desempenho', frequencia: 'frequencia' };

async function carregar() {
    if (!turmaId.value) return;
    carregando.value = true;
    dados.value = null;
    try {
        const { data } = await api.get(`/relatorios/turmas/${turmaId.value}/${caminhos[tipo.value]}`, { params: { trimestre: trimestre.value } });
        dados.value = data.data;
    } finally {
        carregando.value = false;
    }
}

watch([turmaId, tipo, trimestre], carregar);

onMounted(async () => {
    turmas.value = (await api.get('/turmas')).data.data;
    if (!turmaId.value && turmas.value.length) turmaId.value = turmas.value[0].id;
    else carregar();
});

function imprimir() {
    window.print();
}

const titulos = { lista: 'Lista nominal', desempenho: 'Mapa de aproveitamento', frequencia: 'Mapa de frequência (faltas)' };
const separadores = computed(() => [
    { value: 'desempenho', label: t('Desempenho') },
    { value: 'frequencia', label: t('Frequência') },
    { value: 'lista', label: t('Lista nominal') },
]);
</script>

<template>
    <PageHeader :title="$t('Relatórios')" :subtitle="$t('Lista de alunos, desempenho por turma e frequência.')">
        <button class="btn btn-outline-secondary" :disabled="!dados" @click="imprimir"><Icon name="print" :size="16" /> {{ $t('Imprimir') }}</button>
    </PageHeader>

    <div class="no-print d-flex flex-wrap align-items-center gap-2 mb-3">
        <select v-model="turmaId" class="form-select w-auto">
            <option :value="null">{{ $t('— Seleccione a turma —') }}</option>
            <option v-for="turma in turmas" :key="turma.id" :value="turma.id">{{ $t('{nome} ({classe}.ª classe)', { nome: turma.nome, classe: turma.classe }) }}</option>
        </select>
        <select v-if="tipo === 'desempenho'" v-model="trimestre" class="form-select w-auto">
            <option v-for="n in [1, 2, 3]" :key="n" :value="n">{{ $t('{n}.º trimestre', { n }) }}</option>
            <option :value="0">{{ $t('Anual (MFD)') }}</option>
        </select>
    </div>

    <Tabs v-model="tipo" :tabs="separadores" />

    <div v-if="!turmaId" class="card"><EmptyState :message="$t('Seleccione uma turma.')" /></div>
    <Loading v-else-if="carregando || !dados" />

    <div v-else class="card">
        <div class="d-none d-print-block px-3 pt-3">
            <p class="small fw-semibold mb-0">{{ auth.opcoes?.escola }}</p>
        </div>
        <div class="px-3 py-3">
            <h2 class="h6 fw-semibold mb-0">{{ $t(titulos[tipo]) }} — {{ dados.turma }} · {{ dados.ano_lectivo }}</h2>
            <p v-if="tipo === 'desempenho'" class="small text-body-secondary mb-0">
                {{ trimestre ? $t('{n}.º trimestre (MT)', { n: trimestre }) : $t('Classificação anual (MFD)') }}
            </p>
        </div>

        <div class="table-responsive">
            <!-- Lista nominal -->
            <table v-if="tipo === 'lista'" class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ $t('Nº') }}</th>
                        <th>{{ $t('Nº matrícula') }}</th>
                        <th>{{ $t('Nome completo') }}</th>
                        <th>{{ $t('Sexo') }}</th>
                        <th>{{ $t('Data nasc.') }}</th>
                        <th>{{ $t('Idade') }}</th>
                        <th>{{ $t('Encarregado') }}</th>
                        <th>{{ $t('Contacto') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="a in dados.alunos" :key="a.numero">
                        <td class="text-body-tertiary">{{ a.numero }}</td>
                        <td class="font-monospace text-xs">{{ a.numero_matricula }}</td>
                        <td class="fw-medium">{{ a.nome }}</td>
                        <td>{{ a.sexo ?? '—' }}</td>
                        <td>{{ formatDate(a.data_nascimento) }}</td>
                        <td>{{ a.idade ?? '—' }}</td>
                        <td>{{ a.encarregado_nome ?? '—' }}</td>
                        <td>{{ a.encarregado_contacto ?? '—' }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="8" class="small text-body-secondary py-2">
                            {{ $t('Total: {total} · Homens: {homens} · Mulheres: {mulheres}', { total: dados.total, homens: dados.homens, mulheres: dados.mulheres }) }}
                        </td>
                    </tr>
                </tfoot>
            </table>

            <!-- Desempenho -->
            <template v-else-if="tipo === 'desempenho'">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ $t('Nº') }}</th>
                            <th>{{ $t('Nome') }}</th>
                            <th v-for="d in dados.disciplinas" :key="d.turma_disciplina_id" class="text-center" :title="d.disciplina">{{ d.disciplina.slice(0, 4) }}.</th>
                            <th class="text-center">{{ $t('Média') }}</th>
                            <th class="text-center">{{ $t('Neg.') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(a, i) in dados.alunos" :key="a.aluno_id">
                            <td class="text-body-tertiary">{{ i + 1 }}</td>
                            <td class="fw-medium text-nowrap">{{ a.nome }}</td>
                            <td v-for="d in dados.disciplinas" :key="d.turma_disciplina_id" class="text-center" :class="notaClass(a.notas[d.turma_disciplina_id])">
                                {{ formatNota(a.notas[d.turma_disciplina_id]) }}
                            </td>
                            <td class="text-center fw-semibold" :class="notaClass(a.media)">{{ formatNota(a.media) }}</td>
                            <td class="text-center" :class="a.negativas ? 'text-danger' : 'text-body-tertiary'">{{ a.negativas }}</td>
                        </tr>
                    </tbody>
                </table>

                <h3 class="small fw-semibold px-3 mt-4 mb-2">{{ $t('Aproveitamento por disciplina') }}</h3>
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ $t('Disciplina') }}</th>
                            <th class="text-center">{{ $t('Avaliados') }}</th>
                            <th class="text-center">{{ $t('Positivos') }}</th>
                            <th class="text-center">{{ $t('Avaliadas (F)') }}</th>
                            <th class="text-center">{{ $t('Positivas (F)') }}</th>
                            <th>{{ $t('% Aproveitamento') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="d in dados.disciplinas" :key="d.turma_disciplina_id">
                            <td class="fw-medium">{{ d.disciplina }}</td>
                            <td class="text-center">{{ d.avaliados }}</td>
                            <td class="text-center">{{ d.positivos }}</td>
                            <td class="text-center">{{ d.avaliados_f }}</td>
                            <td class="text-center">{{ d.positivos_f }}</td>
                            <td style="min-width: 12rem">
                                <div v-if="d.aproveitamento !== null" class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height: 0.5rem">
                                        <div class="progress-bar" :class="d.aproveitamento >= 50 ? 'bg-success' : 'bg-danger'" :style="{ width: d.aproveitamento + '%' }" />
                                    </div>
                                    <span class="text-xs text-end" style="width: 3rem">{{ formatNota(d.aproveitamento) }}%</span>
                                </div>
                                <span v-else class="text-xs text-body-tertiary">{{ $t('Sem notas') }}</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </template>

            <!-- Frequência -->
            <table v-else class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ $t('Nº') }}</th>
                        <th>{{ $t('Nome') }}</th>
                        <th v-for="d in dados.disciplinas" :key="d.turma_disciplina_id" class="text-center" :title="d.disciplina">{{ d.disciplina.slice(0, 4) }}.</th>
                        <th class="text-center">{{ $t('Total') }}</th>
                        <th class="text-center">{{ $t('Justif.') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(a, i) in dados.alunos" :key="a.aluno_id">
                        <td class="text-body-tertiary">{{ i + 1 }}</td>
                        <td class="fw-medium text-nowrap">{{ a.nome }}</td>
                        <td
                            v-for="d in dados.disciplinas"
                            :key="d.turma_disciplina_id"
                            class="text-center"
                            :class="a.faltas[d.turma_disciplina_id] ? 'text-warning-emphasis fw-medium' : 'text-body-tertiary'"
                        >
                            {{ a.faltas[d.turma_disciplina_id] ?? 0 }}
                        </td>
                        <td class="text-center fw-semibold">{{ a.total_faltas }}</td>
                        <td class="text-center text-body-secondary">{{ a.total_justificadas }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <EmptyState v-if="!dados.alunos.length" :message="$t('Sem alunos matriculados nesta turma.')" />
    </div>
</template>
