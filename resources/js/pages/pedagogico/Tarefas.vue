<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import Tabs from '../../components/Tabs.vue';
import { useLista } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { formatDateTime, formatNota, notaClass } from '../../utils';

const { itens, carregando, carregar } = useLista();
const ehAluno = auth.isAreaAluno;
const tab = ref(ehAluno ? 'pendentes' : 'por_corrigir');

onMounted(() => carregar(() => api.get('/tarefas')));

const grupos = computed(() => {
    if (ehAluno) {
        return {
            pendentes: itens.value.filter((tarefa) => !tarefa.minha_submissao),
            submetidas: itens.value.filter((tarefa) => tarefa.minha_submissao && !tarefa.minha_submissao.avaliada),
            avaliadas: itens.value.filter((tarefa) => tarefa.minha_submissao?.avaliada),
        };
    }
    return {
        por_corrigir: itens.value.filter((tarefa) => tarefa.por_avaliar_count > 0),
        abertas: itens.value.filter((tarefa) => !tarefa.prazo_expirado),
        todas: itens.value,
    };
});

const tabs = computed(() =>
    ehAluno
        ? [
              { value: 'pendentes', label: t('Pendentes'), count: grupos.value.pendentes.length },
              { value: 'submetidas', label: t('Submetidas'), count: grupos.value.submetidas.length },
              { value: 'avaliadas', label: t('Avaliadas'), count: grupos.value.avaliadas.length },
          ]
        : [
              { value: 'por_corrigir', label: t('Por corrigir'), count: grupos.value.por_corrigir.length },
              { value: 'abertas', label: t('Prazo em curso'), count: grupos.value.abertas.length },
              { value: 'todas', label: t('Todas'), count: grupos.value.todas.length },
          ],
);
</script>

<template>
    <PageHeader
        :title="ehAluno ? $t('Tarefas') : $t('Tarefas e avaliações')"
        :subtitle="auth.isEncarregado
            ? $t('Acompanhe as tarefas do seu educando e as notas obtidas.')
            : ehAluno ? $t('Acompanhe e submeta as suas tarefas.') : $t('Corrija submissões, atribua notas e dê feedback.')"
    />

    <Tabs v-model="tab" :tabs="tabs" />

    <Loading v-if="carregando" />
    <div v-else class="card">
        <div class="list-group list-group-flush">
            <RouterLink
                v-for="tarefa in grupos[tab]"
                :key="tarefa.id"
                :to="{ name: 'tarefa', params: { id: tarefa.id } }"
                class="list-group-item list-group-item-action d-flex flex-wrap align-items-center justify-content-between gap-2 py-3"
            >
                <div class="min-w-0">
                    <p class="text-xs fw-medium text-primary mb-0">{{ tarefa.aula.turma_disciplina.disciplina.nome }} · {{ tarefa.aula.turma_disciplina.turma.nome }}</p>
                    <p class="fw-semibold mb-0">{{ tarefa.titulo }}</p>
                    <p class="d-flex align-items-center gap-1 small mb-0" :class="tarefa.prazo_expirado ? 'text-body-tertiary' : 'text-body-secondary'">
                        <Icon name="clock" :size="14" /> {{ tarefa.prazo_expirado ? $t('Prazo terminou') : $t('Prazo') }}: {{ formatDateTime(tarefa.data_limite) }}
                    </p>
                </div>
                <template v-if="ehAluno">
                    <span v-if="tarefa.minha_submissao?.avaliada" class="fs-5 fw-semibold" :class="notaClass(tarefa.minha_submissao.nota)">{{ formatNota(tarefa.minha_submissao.nota) }}</span>
                    <span v-else-if="tarefa.minha_submissao" class="badge text-bg-primary">{{ $t('Submetida') }}</span>
                    <span v-else-if="tarefa.prazo_expirado" class="badge text-bg-danger">{{ $t('Não entregue') }}</span>
                    <span v-else class="badge text-bg-warning">{{ $t('Pendente') }}</span>
                </template>
                <div v-else class="d-flex gap-1">
                    <span class="badge text-bg-light border">{{ $t('{n} submissões', { n: tarefa.submissoes_count }) }}</span>
                    <span v-if="tarefa.por_avaliar_count" class="badge text-bg-warning">{{ $t('{n} por corrigir', { n: tarefa.por_avaliar_count }) }}</span>
                </div>
            </RouterLink>
        </div>
        <EmptyState v-if="!grupos[tab].length" :message="$t('Nada para mostrar aqui.')" />
    </div>
</template>
