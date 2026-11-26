<script setup>
import { onMounted, ref } from 'vue';
import api from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import { formatDate, rotulo } from '../../utils';

/**
 * Ensino à distância do aluno (CAA): módulos recebidos, próximas tutorias e resultados.
 */
const dados = ref(null);
onMounted(async () => {
    dados.value = (await api.get('/caa/aluno').catch(() => ({ data: { data: { modulos: [], tutorias: [], resultados: [] } } }))).data.data;
});
</script>

<template>
    <PageHeader :title="$t('Ensino à distância')" :subtitle="$t('Módulos, tutorias e resultados do Centro de Apoio à Aprendizagem.')" />
    <Loading v-if="!dados" />
    <div v-else class="row g-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('Módulos recebidos') }}</h2>
                <EmptyState v-if="!dados.modulos.length" :message="$t('Ainda não recebeu módulos.')" />
                <ul v-else class="list-group list-group-flush small">
                    <li v-for="(m, i) in dados.modulos" :key="i" class="list-group-item d-flex gap-2"><span class="flex-grow-1">{{ m.disciplina }} · {{ $t('Módulo') }} {{ m.numero }}: {{ m.titulo }}</span><span class="text-body-secondary">{{ formatDate(m.entregue_em) }}</span></li>
                </ul>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card mb-4">
                <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('Próximas tutorias e encontros') }}</h2>
                <EmptyState v-if="!dados.tutorias.length" :message="$t('Nada previsto.')" />
                <ul v-else class="list-group list-group-flush small">
                    <li v-for="x in dados.tutorias" :key="x.id" class="list-group-item">
                        <strong>{{ formatDate(x.data) }} {{ x.hora_inicio?.slice(0, 5) ?? '' }}</strong> · {{ rotulo(x.tipo) }}: {{ x.tema }} <span class="text-body-secondary">{{ x.local ?? '' }} {{ x.disciplina?.nome ?? '' }}</span>
                    </li>
                </ul>
            </div>
            <div class="card">
                <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('Resultados') }}</h2>
                <EmptyState v-if="!dados.resultados.length" :message="$t('Ainda não há resultados entregues.')" />
                <div v-else class="table-responsive">
                    <table class="table table-sm mb-0 small">
                        <tbody><tr v-for="(r, i) in dados.resultados" :key="i"><td>{{ r.disciplina }} · {{ r.modulo }}</td><td class="text-nowrap">{{ formatDate(r.data) }}</td><td class="text-end fw-semibold">{{ r.nota }}</td></tr></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</template>
