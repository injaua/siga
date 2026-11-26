<script setup>
import { onMounted, ref } from 'vue';
import api from '../../api';
import EmptyState from '../EmptyState.vue';
import Loading from '../Loading.vue';

const props = defineProps({ turmaDisciplinaId: { type: Number, required: true } });
const mapa = ref(null);

onMounted(async () => {
    mapa.value = (await api.get(`/turma-disciplinas/${props.turmaDisciplinaId}/frequencia`)).data.data;
});
</script>

<template>
    <Loading v-if="!mapa" />
    <div v-else class="card">
        <p class="card-header bg-surface small text-body-secondary py-3 mb-0">{{ $t('{n} aulas registadas nesta disciplina.', { n: mapa.total_aulas }) }}</p>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ $t('Nome') }}</th>
                        <th class="text-center">{{ $t('Presenças') }}</th>
                        <th class="text-center">{{ $t('Atrasos') }}</th>
                        <th class="text-center">{{ $t('Faltas') }}</th>
                        <th class="text-center">{{ $t('Justificadas') }}</th>
                        <th>{{ $t('Assiduidade') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="a in mapa.alunos" :key="a.aluno_id">
                        <td class="fw-medium">{{ a.nome }}</td>
                        <td class="text-center">{{ a.presencas }}</td>
                        <td class="text-center">{{ a.atrasos }}</td>
                        <td class="text-center" :class="{ 'fw-semibold text-danger': a.faltas }">{{ a.faltas }}</td>
                        <td class="text-center">{{ a.faltas_justificadas }}</td>
                        <td style="min-width: 10rem">
                            <div v-if="a.taxa_presenca !== null" class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height: 0.5rem">
                                    <div class="progress-bar" :class="a.taxa_presenca >= 75 ? 'bg-success' : 'bg-warning'" :style="{ width: a.taxa_presenca + '%' }" />
                                </div>
                                <span class="text-xs text-end" style="width: 3rem">{{ a.taxa_presenca }}%</span>
                            </div>
                            <span v-else class="text-xs text-body-tertiary">{{ $t('Sem registos') }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <EmptyState v-if="!mapa.alunos.length" :message="$t('Não há alunos matriculados.')" />
    </div>
</template>
