<script setup>
import { rotuloClasse, rotuloEnsino } from '../ensino';
import { formatNota, notaClass } from '../utils';

/**
 * Boletim: MT por trimestre, MFD, classificação qualitativa e faltas por disciplina.
 */
defineProps({ boletim: { type: Object, required: true } });

function notasDo(trimestre, tipo) {
    return trimestre.notas.filter((n) => n.tipo === tipo).sort((a, b) => a.numero - b.numero);
}
</script>

<template>
    <div class="d-grid gap-3">
        <div class="d-flex flex-wrap gap-2 small">
            <div v-if="boletim.aluno" class="card px-3 py-2">
                <p class="text-body-secondary mb-0">{{ $t('Aluno') }}</p>
                <p class="fw-semibold mb-0">{{ boletim.aluno }}</p>
            </div>
            <div class="card px-3 py-2">
                <p class="text-body-secondary mb-0">{{ $t('Turma') }}</p>
                <p class="fw-semibold mb-0">{{ boletim.turma }} · {{ boletim.ano_lectivo }}</p>
                <p v-if="rotuloEnsino(boletim.classe)" class="text-xs text-body-secondary mb-0">{{ rotuloClasse(boletim.classe) }}</p>
            </div>
            <div class="card px-3 py-2">
                <p class="text-body-secondary mb-0">{{ $t('Média global') }}</p>
                <p class="fw-semibold mb-0" :class="notaClass(boletim.media_global)">{{ formatNota(boletim.media_global) }}</p>
            </div>
            <div class="card px-3 py-2">
                <p class="text-body-secondary mb-0">{{ $t('Faltas') }}</p>
                <p class="fw-semibold mb-0">
                    {{ boletim.total_faltas }}
                    <span class="text-xs fw-normal text-body-secondary">({{ $t('{n} injustificadas', { n: boletim.faltas_injustificadas }) }})</span>
                </p>
            </div>
            <div class="card px-3 py-2">
                <p class="text-body-secondary mb-0">{{ $t('Situação') }}</p>
                <p class="fw-semibold mb-0" :class="boletim.situacao === 'Transita' ? 'text-success' : boletim.situacao ? 'text-danger' : 'text-body-tertiary'">
                    {{ boletim.situacao ? $t(boletim.situacao) : $t('Por determinar') }}
                </p>
            </div>
        </div>

        <div class="card">
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead>
                        <tr>
                            <th rowspan="2" class="align-bottom">{{ $t('Disciplina') }}</th>
                            <th v-for="n in [1, 2, 3]" :key="n" colspan="2" class="text-center">{{ $t('{n}.º Trimestre', { n }) }}</th>
                            <th rowspan="2" class="text-center align-bottom">{{ $t('MFD') }}</th>
                            <th rowspan="2" class="text-center align-bottom">{{ $t('Classif.') }}</th>
                            <th rowspan="2" class="text-center align-bottom">{{ $t('Faltas') }}</th>
                        </tr>
                        <tr>
                            <template v-for="n in [1, 2, 3]" :key="n">
                                <th class="text-center text-none fw-normal">{{ $t('ACS / AT') }}</th>
                                <th class="text-center">{{ $t('MT') }}</th>
                            </template>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="d in boletim.disciplinas" :key="d.turma_disciplina_id">
                            <td>
                                <p class="fw-medium mb-0">{{ d.disciplina }}</p>
                                <p class="text-xs text-body-secondary mb-0">{{ d.professor ?? '—' }}</p>
                            </td>
                            <template v-for="n in [1, 2, 3]" :key="n">
                                <td class="text-center text-xs text-nowrap text-body-secondary">
                                    <template v-if="d.trimestres[n].notas.length">
                                        {{ [...notasDo(d.trimestres[n], 'ACS'), ...notasDo(d.trimestres[n], 'ACP')].map((nota) => formatNota(nota.valor)).join(' · ') || '—' }}
                                        / {{ formatNota(notasDo(d.trimestres[n], 'AT')[0]?.valor) }}
                                    </template>
                                    <template v-else>—</template>
                                </td>
                                <td class="text-center" :class="notaClass(d.trimestres[n].mt_arredondada)">{{ formatNota(d.trimestres[n].mt_arredondada) }}</td>
                            </template>
                            <td class="text-center fs-6" :class="notaClass(d.mfd_arredondada)">{{ formatNota(d.mfd_arredondada) }}</td>
                            <td class="text-center">
                                <span
                                    v-if="d.classificacao"
                                    class="badge"
                                    :class="d.classificacao.sigla === 'NS' ? 'text-bg-danger' : 'text-bg-success'"
                                    :title="$t(d.classificacao.descricao)"
                                >
                                    {{ d.classificacao.sigla }}
                                </span>
                            </td>
                            <td class="text-center">{{ (d.frequencia?.faltas ?? 0) + (d.frequencia?.faltas_justificadas ?? 0) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <p class="text-xs text-body-secondary mb-0">
            {{ $t('MT = (2 × média das ACS + AT) ÷ 3 · MFD = média das MT · Classificação: E (19–20), MB (17–18), B (14–16), S (10–13), NS (0–9).') }}
        </p>
    </div>
</template>
