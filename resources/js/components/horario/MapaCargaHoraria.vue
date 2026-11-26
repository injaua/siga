<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../../api';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import EmptyState from '../EmptyState.vue';
import Icon from '../Icon.vue';
import Loading from '../Loading.vue';
import StatCard from '../StatCard.vue';

/**
 * Levantamento da carga horária lectiva por docente e por disciplina (Mapas 1.3 e 2.3).
 */
const emit = defineEmits(['ver-professor']);

const dados = ref(null);
const vista = ref('docentes');
const expandido = ref(null);
const filtro = ref('');
const vistas = computed(() => [
    { value: 'docentes', label: t('Por docente (Mapa 1.3)') },
    { value: 'disciplinas', label: t('Por disciplina (Mapa 2.3)') },
]);

function imprimir() {
    window.print();
}

onMounted(async () => {
    dados.value = (await api.get('/relatorios/carga-horaria')).data.data;
});

const docentes = computed(() => {
    const termo = filtro.value.trim().toLowerCase();
    return (dados.value?.docentes ?? []).filter((d) => !termo || d.nome.toLowerCase().includes(termo) || d.disciplinas.some((nome) => nome.toLowerCase().includes(termo)));
});

const totais = computed(() => {
    const lista = dados.value?.docentes ?? [];
    return {
        docentes: lista.length,
        tempos: lista.reduce((soma, d) => soma + d.total_tempos, 0),
        extra: lista.reduce((soma, d) => soma + d.horas_extra, 0),
        emFalta: lista.filter((d) => d.tempos_em_falta > 0).length,
    };
});

function percentagem(docente) {
    return Math.min(100, (docente.total_tempos / Math.max(1, dados.value.carga_lectiva_obrigatoria)) * 100);
}
</script>

<template>
    <Loading v-if="!dados" />
    <div v-else class="d-grid gap-3">
        <div class="row g-3">
            <div class="col-sm-6 col-lg-3"><StatCard :label="$t('Docentes com turmas')" :value="totais.docentes" icon="teacher" /></div>
            <div class="col-sm-6 col-lg-3"><StatCard :label="$t('Tempos lectivos semanais')" :value="totais.tempos" icon="clock" /></div>
            <div class="col-sm-6 col-lg-3"><StatCard :label="$t('Horas extraordinárias')" :value="totais.extra" icon="chart" tone="amber" /></div>
            <div class="col-sm-6 col-lg-3"><StatCard :label="$t('Abaixo da carga obrigatória')" :value="totais.emFalta" icon="alert" /></div>
        </div>

        <div v-if="dados.alertas.sem_professor || dados.alertas.sem_carga || dados.alertas.tempos_por_alocar" class="d-flex flex-wrap gap-2 small">
            <span v-if="dados.alertas.sem_professor" class="badge text-bg-warning fw-medium px-2 py-1">
                <Icon name="alert" :size="13" /> {{ $t('{n} disciplina(s) sem professor', { n: dados.alertas.sem_professor }) }}
            </span>
            <span v-if="dados.alertas.sem_carga" class="badge text-bg-warning fw-medium px-2 py-1">
                <Icon name="alert" :size="13" /> {{ $t('{n} sem carga horária definida', { n: dados.alertas.sem_carga }) }}
            </span>
            <span v-if="dados.alertas.tempos_por_alocar" class="badge text-bg-primary fw-medium px-2 py-1">
                <Icon name="clock" :size="13" /> {{ $t('{n} tempos ainda por colocar no horário', { n: dados.alertas.tempos_por_alocar }) }}
            </span>
        </div>

        <div class="card">
            <div class="card-header bg-surface no-print d-flex flex-wrap align-items-center justify-content-between gap-2 py-3">
                <div class="btn-group btn-group-sm" role="group">
                    <button
                        v-for="opcao in vistas"
                        :key="opcao.value"
                        type="button"
                        class="btn"
                        :class="vista === opcao.value ? 'btn-primary' : 'btn-outline-secondary'"
                        @click="vista = opcao.value"
                    >
                        {{ opcao.label }}
                    </button>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <input v-if="vista === 'docentes'" v-model="filtro" type="search" class="form-control form-control-sm campo-filtro" :placeholder="$t('Filtrar docente ou disciplina')" />
                    <button class="btn btn-outline-secondary btn-sm" @click="imprimir"><Icon name="print" :size="14" /> {{ $t('Imprimir') }}</button>
                </div>
            </div>

            <div class="d-none d-print-block px-3 pt-3">
                <p class="small fw-semibold mb-0">{{ auth.opcoes?.escola }} — {{ $t('Levantamento da carga horária lectiva ({ano})', { ano: dados.ano_lectivo }) }}</p>
            </div>

            <div v-if="vista === 'docentes'" class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ $t('Docente') }}</th>
                            <th>{{ $t('Disciplina(s)') }}</th>
                            <th class="text-center">{{ $t('CD') }}</th>
                            <th class="text-center">{{ $t('CN') }}</th>
                            <th style="min-width: 12rem">{{ $t('Total / obrigatória ({n})', { n: dados.carga_lectiva_obrigatoria }) }}</th>
                            <th class="text-center">{{ $t('HE') }}</th>
                            <th class="text-center">{{ $t('No horário') }}</th>
                            <th class="no-print"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template v-for="docente in docentes" :key="docente.professor_id">
                            <tr class="cursor-pointer" @click="expandido = expandido === docente.professor_id ? null : docente.professor_id">
                                <td class="fw-medium">
                                    <Icon name="arrow" :size="12" class="no-print text-body-tertiary me-1" :style="{ transform: expandido === docente.professor_id ? 'rotate(90deg)' : 'none', transition: 'transform .15s' }" />
                                    {{ docente.nome }}
                                </td>
                                <td class="text-xs text-body-secondary">{{ docente.disciplinas.join(', ') }}</td>
                                <td class="text-center">{{ docente.tempos_diurno }}</td>
                                <td class="text-center">{{ docente.tempos_nocturno }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height: 0.5rem">
                                            <div
                                                class="progress-bar"
                                                :class="docente.horas_extra ? 'bg-danger' : docente.tempos_em_falta ? 'bg-warning' : 'bg-success'"
                                                :style="{ width: `${percentagem(docente)}%` }"
                                            />
                                        </div>
                                        <span class="text-xs fw-semibold text-end" style="width: 3.5rem">{{ docente.total_tempos }}/{{ dados.carga_lectiva_obrigatoria }}</span>
                                    </div>
                                    <p v-if="docente.tempos_em_falta" class="text-xxs text-warning-emphasis mt-1 mb-0">
                                        {{ $t('Faltam {n} tempos para a carga obrigatória', { n: docente.tempos_em_falta }) }}
                                    </p>
                                </td>
                                <td class="text-center" :class="docente.horas_extra ? 'fw-semibold text-danger' : 'text-body-tertiary'">{{ docente.horas_extra || '—' }}</td>
                                <td class="text-center">
                                    <span class="badge" :class="docente.tempos_alocados >= docente.total_tempos ? 'text-bg-success' : 'text-bg-warning'">
                                        {{ docente.tempos_alocados }}/{{ docente.total_tempos }}
                                    </span>
                                </td>
                                <td class="no-print text-end">
                                    <button class="btn btn-sm btn-light" @click.stop="emit('ver-professor', docente.professor_id)"><Icon name="calendar" :size="14" /> {{ $t('Horário') }}</button>
                                </td>
                            </tr>
                            <tr v-if="expandido === docente.professor_id" class="table-light">
                                <td colspan="8" class="px-4 py-2">
                                    <div class="d-flex flex-wrap gap-2">
                                        <span v-for="(linha, i) in docente.turmas" :key="i" class="rounded-3 border bg-surface px-2 py-1 text-xs">
                                            <strong>{{ linha.turma }}</strong> · {{ linha.disciplina }} · {{ linha.turno ? $t(linha.turno) : '—' }} ·
                                            <span :class="{ 'text-warning-emphasis': linha.carga_horaria === null }">{{ $t('{n} tempos', { n: linha.carga_horaria ?? '?' }) }}</span>
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <EmptyState v-if="!docentes.length" :message="$t('Nenhum docente encontrado.')" />
            </div>

            <div v-else class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead>
                        <tr>
                            <th rowspan="2">{{ $t('Disciplina') }}</th>
                            <th colspan="3" class="text-center">{{ $t('Curso diurno') }}</th>
                            <th colspan="3" class="text-center">{{ $t('Curso nocturno') }}</th>
                            <th colspan="2" class="text-center">{{ $t('Total') }}</th>
                        </tr>
                        <tr>
                            <th class="text-center">{{ $t('Turmas') }}</th>
                            <th class="text-center">{{ $t('Tempos') }}</th>
                            <th class="text-center">{{ $t('Docentes') }}</th>
                            <th class="text-center">{{ $t('Turmas') }}</th>
                            <th class="text-center">{{ $t('Tempos') }}</th>
                            <th class="text-center">{{ $t('Docentes') }}</th>
                            <th class="text-center">{{ $t('Tempos') }}</th>
                            <th class="text-center">{{ $t('Sem prof.') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="linha in dados.disciplinas" :key="linha.disciplina_id">
                            <td class="fw-medium">{{ linha.disciplina }}</td>
                            <td class="text-center">{{ linha.diurno.turmas }}</td>
                            <td class="text-center">{{ linha.diurno.carga_semanal }}</td>
                            <td class="text-center">{{ linha.diurno.docentes }}</td>
                            <td class="text-center">{{ linha.nocturno.turmas }}</td>
                            <td class="text-center">{{ linha.nocturno.carga_semanal }}</td>
                            <td class="text-center">{{ linha.nocturno.docentes }}</td>
                            <td class="text-center fw-semibold">{{ linha.total.carga_semanal }}</td>
                            <td class="text-center" :class="linha.total.sem_professor ? 'fw-semibold text-warning-emphasis' : 'text-body-tertiary'">{{ linha.total.sem_professor || '—' }}</td>
                        </tr>
                    </tbody>
                </table>
                <EmptyState v-if="!dados.disciplinas.length" :message="$t('Sem disciplinas nas turmas deste ano lectivo.')" />
            </div>
            <div class="card-footer bg-surface text-xxs text-body-secondary py-2">
                {{ $t('CD — Curso Diurno · CN — Curso Nocturno · HE — Horas extraordinárias (acima de {n} tempos, Estatuto do Professor, art. 23.º).', { n: dados.carga_lectiva_obrigatoria }) }}
            </div>
        </div>
    </div>
</template>
