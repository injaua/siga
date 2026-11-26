<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../api';
import EmptyState from '../components/EmptyState.vue';
import Loading from '../components/Loading.vue';
import PageHeader from '../components/PageHeader.vue';
import RecursoCrud from '../components/RecursoCrud.vue';
import { t } from '../i18n';
import { auth } from '../stores/auth';
import { formatDate, opcoesDe, rotulo } from '../utils';

/**
 * Calendário escolar oficial do ano lectivo: trimestres, interrupções, feriados, épocas de exames
 * e de matrículas. A direcção define-o; todos o consultam.
 */
const TIPOS = opcoesDe(['trimestre', 'interrupcao', 'feriado', 'exames', 'matriculas', 'avaliacoes', 'outro']);
const CORES = { trimestre: 'primary', interrupcao: 'info', feriado: 'danger', exames: 'warning', matriculas: 'success', avaliacoes: 'secondary', outro: 'dark' };
const ano = computed(() => auth.opcoes?.ano_lectivo);
const podeGerir = computed(() => auth.pode('calendario.gerir'));
const periodos = ref(null);
const hojeIso = new Date().toISOString().slice(0, 10);

async function carregar() {
    periodos.value = ano.value ? (await api.get('/calendario', { params: { todos: 1, ano_lectivo_id: ano.value.id } })).data.data : [];
}

onMounted(carregar);

const actual = computed(() => (periodos.value ?? []).filter((p) => p.inicio <= hojeIso && p.fim >= hojeIso));
const proximos = computed(() => (periodos.value ?? []).filter((p) => p.inicio > hojeIso).slice(0, 5));
</script>

<template>
    <PageHeader :title="$t('Calendário escolar')" :subtitle="ano ? $t('Ano lectivo {ano}', { ano: ano.ano }) : $t('Sem ano lectivo activo.')" />

    <Loading v-if="periodos === null" />
    <template v-else>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card card-body h-100">
                    <h2 class="h6 fw-semibold">{{ $t('A decorrer') }}</h2>
                    <p v-for="p in actual" :key="p.id" class="mb-1"><span class="badge me-2" :class="`text-bg-${CORES[p.tipo]}`">{{ rotulo(p.tipo) }}</span>{{ p.nome }} <span class="text-body-secondary small">({{ $t('até {data}', { data: formatDate(p.fim) }) }})</span></p>
                    <p v-if="!actual.length" class="small text-body-secondary mb-0">{{ $t('Nenhum período a decorrer.') }}</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card card-body h-100">
                    <h2 class="h6 fw-semibold">{{ $t('Próximos') }}</h2>
                    <p v-for="p in proximos" :key="p.id" class="mb-1 small"><strong>{{ formatDate(p.inicio) }}</strong> · {{ p.nome }}</p>
                    <p v-if="!proximos.length" class="small text-body-secondary mb-0">{{ $t('Nada previsto.') }}</p>
                </div>
            </div>
        </div>

        <RecursoCrud
            v-if="podeGerir && ano"
            endpoint="/calendario"
            :titulo="$t('período')"
            pode-gerir
            :pesquisa="false"
            :parametros="{ ano_lectivo_id: ano.id, per_page: 100 }"
            :padrao="{ ano_lectivo_id: ano.id, tipo: 'trimestre' }"
            :filtros="[{ chave: 'tipo', label: $t('Todos os tipos'), opcoes: TIPOS }]"
            :colunas="[
                { chave: 'tipo', label: $t('Tipo'), valor: (p) => rotulo(p.tipo) },
                { chave: 'nome', label: $t('Nome') },
                { chave: 'inicio', label: $t('Início'), formato: 'data' },
                { chave: 'fim', label: $t('Fim'), formato: 'data' },
                { chave: 'descricao', label: $t('Descrição') },
            ]"
            :campos="[
                { chave: 'tipo', label: $t('Tipo'), tipo: 'select', opcoes: TIPOS, obrigatorio: true },
                { chave: 'nome', label: $t('Nome'), obrigatorio: true },
                { chave: 'inicio', label: $t('Início'), tipo: 'date', obrigatorio: true },
                { chave: 'fim', label: $t('Fim'), tipo: 'date', obrigatorio: true },
                { chave: 'descricao', label: $t('Descrição'), tipo: 'textarea', col: 'col-12' },
            ]"
            :transformar="(dados) => ({ ...dados, ano_lectivo_id: ano.id })"
            @alterado="carregar"
        />
        <div v-else class="card">
            <ul class="list-group list-group-flush small">
                <li v-for="p in periodos" :key="p.id" class="list-group-item d-flex gap-3">
                    <span class="text-nowrap" style="min-width: 12rem">{{ formatDate(p.inicio) }} – {{ formatDate(p.fim) }}</span>
                    <span class="badge align-self-start" :class="`text-bg-${CORES[p.tipo]}`">{{ rotulo(p.tipo) }}</span>
                    <span>{{ p.nome }}<span v-if="p.descricao" class="d-block text-body-secondary">{{ p.descricao }}</span></span>
                </li>
            </ul>
            <EmptyState v-if="!periodos.length" :message="$t('O calendário ainda não foi definido.')" />
        </div>
        <p class="small text-body-secondary mt-3 mb-0">{{ $t('Os eventos (reuniões, actividades) estão na') }} <RouterLink :to="{ name: 'agenda' }">{{ $t('Agenda') }}</RouterLink>.</p>
    </template>
</template>
