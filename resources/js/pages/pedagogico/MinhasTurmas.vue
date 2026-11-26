<script setup>
import { onMounted } from 'vue';
import api from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import { useLista } from '../../composables/useForm';
import { rotuloEnsino } from '../../ensino';
import { auth } from '../../stores/auth';

const { itens, carregando, carregar } = useLista();
onMounted(() => carregar(() => api.get('/turma-disciplinas')));
</script>

<template>
    <PageHeader
        :title="auth.isAreaAluno ? (auth.isEncarregado ? $t('Disciplinas do educando') : $t('As minhas disciplinas')) : $t('Minhas turmas')"
        :subtitle="auth.isAreaAluno ? $t('Seleccione uma disciplina para aceder às aulas.') : $t('Turmas e disciplinas que lecciona no ano lectivo activo.')"
    />

    <Loading v-if="carregando" />
    <div v-else-if="!itens.length" class="card">
        <EmptyState :message="auth.isAreaAluno ? $t('Ainda não está matriculado numa turma.') : $t('Ainda não lhe foram atribuídas turmas.')" />
    </div>
    <div v-else class="row g-3">
        <div v-for="td in itens" :key="td.id" class="col-sm-6 col-lg-4">
            <RouterLink :to="{ name: 'turma-disciplina', params: { id: td.id } }" class="card h-100 overflow-hidden text-decoration-none text-body">
                <div class="bg-brand" style="height: 0.35rem" />
                <div class="card-body">
                    <p class="text-xs fw-medium text-uppercase ls-wide text-primary mb-1">{{ td.turma.nome }} · {{ $t('{n}.ª classe', { n: td.turma.classe }) }}</p>
                    <p v-if="rotuloEnsino(td.turma.classe)" class="text-xs text-body-secondary mb-1">{{ rotuloEnsino(td.turma.classe) }}</p>
                    <p class="fs-5 fw-semibold mb-1">{{ td.disciplina.nome }}</p>
                    <p class="small text-body-secondary mb-0">
                        <template v-if="auth.isAreaAluno">{{ td.professor?.name ?? $t('Professor por atribuir') }}</template>
                        <template v-else>{{ $t('{n} alunos', { n: td.turma.alunos_count }) }}</template>
                    </p>
                    <p class="text-xs text-body-secondary mt-3 mb-0">{{ $t('{n} aulas registadas', { n: td.aulas_count }) }}</p>
                </div>
            </RouterLink>
        </div>
    </div>
</template>
