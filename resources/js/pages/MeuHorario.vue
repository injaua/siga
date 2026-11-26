<script setup>
import { computed, onMounted, ref } from 'vue';
import api, { parseError } from '../api';
import EmptyState from '../components/EmptyState.vue';
import Icon from '../components/Icon.vue';
import Loading from '../components/Loading.vue';
import PageHeader from '../components/PageHeader.vue';
import HorarioProfessor from '../components/horario/HorarioProfessor.vue';
import HorarioTurma from '../components/horario/HorarioTurma.vue';
import { t } from '../i18n';
import { auth } from '../stores/auth';
import { minutos } from '../utils';

const dados = ref(null);
const erro = ref('');

onMounted(async () => {
    try {
        dados.value = (await api.get('/horario')).data.data;
    } catch (error) {
        erro.value = parseError(error).message;
    }
});

const subtitulo = computed(() => {
    if (!dados.value) return '';
    return dados.value.tipo === 'professor'
        ? t('{n} tempos lectivos por semana', { n: dados.value.total_tempos })
        : [t('Turma {nome}', { nome: dados.value.turma.nome }), dados.value.turma.turno ? t(dados.value.turma.turno) : null, dados.value.turma.sala]
              .filter(Boolean)
              .join(' · ');
});

/**
 * Aulas de hoje por ordem, assinalando a que está a decorrer e a próxima.
 */
const hoje = computed(() => {
    if (!dados.value) return [];
    const dia = new Date().getDay();
    const agora = new Date().getHours() * 60 + new Date().getMinutes();
    const tempos = new Map(dados.value.tempos.map((tempo) => [tempo.id, tempo]));
    const disciplinas = new Map((dados.value.disciplinas ?? []).map((td) => [td.id, td]));

    const lista = dados.value.aulas
        .filter((aula) => aula.dia_semana === dia && tempos.has(aula.tempo_lectivo_id))
        .map((aula) => {
            const tempo = tempos.get(aula.tempo_lectivo_id);
            const td = disciplinas.get(aula.turma_disciplina_id);
            return {
                id: aula.id,
                tempo,
                titulo: aula.disciplina ?? td?.disciplina.nome,
                detalhe: aula.turma ? t('Turma {nome}', { nome: aula.turma }) : td?.professor?.name,
                sala: aula.sala_efectiva ?? aula.sala ?? dados.value.turma?.sala,
                estado: agora >= minutos(tempo.hora_fim) ? 'passada' : agora >= minutos(tempo.hora_inicio) ? 'agora' : 'futura',
            };
        })
        .sort((a, b) => minutos(a.tempo.hora_inicio) - minutos(b.tempo.hora_inicio));

    const proxima = lista.find((aula) => aula.estado === 'futura');
    if (proxima && !lista.some((aula) => aula.estado === 'agora')) proxima.estado = 'proxima';
    return lista;
});

function imprimir() {
    window.print();
}
</script>

<template>
    <PageHeader :title="auth.isEncarregado ? $t('Horário do educando') : $t('Meu horário')" :subtitle="subtitulo">
        <button v-if="dados" class="btn btn-outline-secondary" @click="imprimir"><Icon name="print" :size="16" /> {{ $t('Imprimir') }}</button>
    </PageHeader>

    <div v-if="erro" class="card"><EmptyState :message="erro" /></div>
    <Loading v-else-if="!dados" />
    <div v-else class="row g-3">
        <section class="col-xl-9">
            <div class="card card-body p-2">
                <template v-if="dados.tempos.length && dados.aulas.length">
                    <HorarioProfessor v-if="dados.tipo === 'professor'" :dados="dados" />
                    <HorarioTurma v-else :dados="dados" />
                </template>
                <EmptyState v-else :message="$t('O horário ainda não foi publicado pela secretaria.')" />
            </div>
        </section>

        <aside class="col-xl-3 no-print">
            <div class="card">
                <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('Hoje') }}</h2>
                <ul v-if="hoje.length" class="list-group list-group-flush">
                    <li
                        v-for="aula in hoje"
                        :key="aula.id"
                        class="list-group-item d-flex align-items-center gap-2 py-2"
                        :class="{ 'opacity-50': aula.estado === 'passada', 'bg-brand-50': aula.estado === 'agora' }"
                    >
                        <div class="text-xs text-body-secondary" style="width: 3rem">
                            <p class="fw-semibold text-body-emphasis mb-0">{{ aula.tempo.hora_inicio }}</p>
                            <p class="mb-0">{{ aula.tempo.hora_fim }}</p>
                        </div>
                        <div class="min-w-0 flex-grow-1">
                            <p class="small fw-medium text-truncate mb-0">{{ aula.titulo }}</p>
                            <p class="text-xs text-body-secondary text-truncate mb-0">{{ [aula.detalhe, aula.sala].filter(Boolean).join(' · ') }}</p>
                        </div>
                        <span v-if="aula.estado === 'agora'" class="badge text-bg-primary">{{ $t('Agora') }}</span>
                        <span v-else-if="aula.estado === 'proxima'" class="badge text-bg-warning">{{ $t('A seguir') }}</span>
                    </li>
                </ul>
                <EmptyState v-else :message="$t('Sem aulas hoje.')" />
            </div>
        </aside>
    </div>
</template>
