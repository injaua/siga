<script setup>
import { onMounted, ref } from 'vue';
import api from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import { formatDate, rotulo } from '../../utils';

/**
 * Comportamento e saúde do aluno (o próprio ou o educando): ocorrências e medidas, e a ficha de
 * saúde registada pela escola.
 */
const ocorrencias = ref(null);
const saude = ref(null);

onMounted(async () => {
    const [o, s] = await Promise.allSettled([api.get('/ocorrencias/aluno'), api.get('/saude/aluno')]);
    ocorrencias.value = o.status === 'fulfilled' ? o.value.data.data : [];
    saude.value = s.status === 'fulfilled' ? s.value.data.data : null;
});
</script>

<template>
    <PageHeader :title="$t('Comportamento e saúde')" :subtitle="$t('Ocorrências registadas pela escola e a ficha de saúde do aluno.')" />
    <Loading v-if="ocorrencias === null" />
    <div v-else class="row g-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('Ocorrências') }}</h2>
                <EmptyState v-if="!ocorrencias.length" :message="$t('Não há ocorrências registadas.')" />
                <ul v-else class="list-group list-group-flush">
                    <li v-for="o in ocorrencias" :key="o.id" class="list-group-item">
                        <div class="d-flex gap-2 align-items-center mb-1">
                            <span class="badge" :class="o.tipo === 'positiva' ? 'text-bg-success' : o.tipo === 'infraccao' ? 'text-bg-warning' : 'text-bg-light border'">{{ rotulo(o.tipo) }}</span>
                            <span v-if="o.gravidade" class="text-xs text-body-secondary">{{ rotulo(o.gravidade) }}</span>
                            <span class="text-xs text-body-secondary ms-auto">{{ formatDate(o.data) }}</span>
                        </div>
                        <p class="small mb-1">{{ o.descricao }}</p>
                        <p v-if="o.medida" class="small mb-0"><strong>{{ $t('Medida') }}:</strong> {{ rotulo(o.medida) }}<template v-if="o.medida_inicio"> ({{ formatDate(o.medida_inicio) }}–{{ formatDate(o.medida_fim) }})</template>. {{ o.medida_descricao }}</p>
                    </li>
                </ul>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('Ficha de saúde') }}</h2>
                <div class="card-body small">
                    <p v-if="!saude?.ficha" class="text-body-secondary mb-0">{{ $t('A escola ainda não registou a ficha de saúde. Informe a secretaria de alergias ou doenças do aluno.') }}</p>
                    <dl v-else class="row mb-0">
                        <dt class="col-5">{{ $t('Grupo sanguíneo') }}</dt><dd class="col-7">{{ saude.ficha.grupo_sanguineo || '—' }}</dd>
                        <dt class="col-5">{{ $t('Alergias') }}</dt><dd class="col-7">{{ saude.ficha.alergias || '—' }}</dd>
                        <dt class="col-5">{{ $t('Doenças crónicas') }}</dt><dd class="col-7">{{ saude.ficha.doencas_cronicas || '—' }}</dd>
                        <dt class="col-5">{{ $t('Medicação') }}</dt><dd class="col-7">{{ saude.ficha.medicacao || '—' }}</dd>
                        <dt class="col-5">{{ $t('Contacto de emergência') }}</dt><dd class="col-7">{{ [saude.ficha.contacto_emergencia_nome, saude.ficha.contacto_emergencia_telefone].filter(Boolean).join(' · ') || '—' }}</dd>
                    </dl>
                    <template v-if="saude?.vacinas?.length">
                        <h3 class="h6 fw-semibold mt-3">{{ $t('Vacinas') }}</h3>
                        <ul class="mb-0"><li v-for="v in saude.vacinas" :key="v.id">{{ v.vacina }} {{ v.dose }} · {{ formatDate(v.data) }}</li></ul>
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>
