<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import api, { parseError } from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import Pagination from '../../components/Pagination.vue';
import { confirmar, useLista } from '../../composables/useForm';
import { opcoesNivelCiclo, rotuloDocumento, tipoPlanificacao, usePlanificacao } from '../../composables/usePlanificacao';
import { opcoesClasse } from '../../ensino';
import { t } from '../../i18n';
import { formatDate } from '../../utils';

/**
 * Lista de um dos quatro documentos da planificação (o tipo vem da rota), com filtros por nível de
 * ensino e ciclo, classe, disciplina, trimestre e ano lectivo. Cada utilizador vê o seu âmbito.
 */
const route = useRoute();
const tipo = computed(() => route.meta.tipoPlanificacao);
const definicao = computed(() => tipoPlanificacao(tipo.value));
const { ambito, carregar: carregarAmbito, disciplinas, anos } = usePlanificacao();
const { itens, meta, carregando, carregar } = useLista();
const filtros = reactive({ ensino: '', classe: null, disciplina_id: null, trimestre: null, ano_lectivo_id: null, q: '', page: 1 });

const comTrimestre = computed(() => tipo.value !== 'programa');
const podeElaborar = computed(() => Boolean(ambito.value?.elabora?.[tipo.value]));
const trimestres = computed(() => [1, 2, 3].map((n) => ({ value: n, label: t('{n}.º trimestre', { n }) })));

const erro = ref(null);

async function buscar() {
    erro.value = null;
    const [nivel, ciclo] = filtros.ensino.split(':');
    const params = { tipo: tipo.value, nivel: nivel || undefined, ciclo: ciclo || undefined, classe: filtros.classe || undefined, disciplina_id: filtros.disciplina_id || undefined,
        trimestre: filtros.trimestre || undefined, ano_lectivo_id: filtros.ano_lectivo_id || undefined, q: filtros.q || undefined, page: filtros.page };
    try {
        await carregar(() => api.get('/planificacoes', { params }));
    } catch (error) {
        erro.value = parseError(error).message;
    }
}

let espera = null;
watch(() => [filtros.ensino, filtros.classe, filtros.disciplina_id, filtros.trimestre, filtros.ano_lectivo_id, filtros.q], () => {
    clearTimeout(espera);
    espera = setTimeout(() => {
        filtros.page = 1;
        buscar();
    }, 250);
});

async function iniciar() {
    try {
        await carregarAmbito();
    } catch (error) {
        erro.value = parseError(error).message;
    }
    buscar();
}

onMounted(iniciar);

function mudarPagina(pagina) {
    filtros.page = pagina;
    buscar();
}

function periodo(item) {
    if (item.tipo === 'quinzenal') return `${formatDate(item.data_inicio)} – ${formatDate(item.data_fim)}`;
    if (item.tipo === 'aula') return `${formatDate(item.data)} · ${item.hora_inicio ?? ''} · ${t('{n} min', { n: item.duracao })}`;
    if (item.trimestre) return `${t('{n}.º trimestre', { n: item.trimestre })}${item.ano_lectivo ? ` · ${item.ano_lectivo}` : ''}`;
    return item.ano_lectivo ?? '—';
}

async function eliminar(item) {
    if (await confirmar(t('Eliminar "{titulo}"?', { titulo: item.titulo }), () => api.delete(`/planificacoes/${item.id}`))) buscar();
}
</script>

<template>
    <PageHeader :title="$t(definicao.plural)" :subtitle="$t(definicao.descricao)">
        <RouterLink v-if="podeElaborar" :to="{ name: 'planificacao-nova', params: { tipo } }" class="btn btn-primary">
            <Icon name="plus" :size="16" /> {{ $t('Novo') }}
        </RouterLink>
    </PageHeader>

    <div class="card">
        <div class="card-header bg-surface d-flex flex-wrap align-items-center gap-2 py-3">
            <input v-model="filtros.q" type="search" class="form-control" style="max-width: 14rem" :placeholder="$t('Pesquisar título…')" :aria-label="$t('Pesquisar título…')" />
            <select v-model="filtros.ensino" class="form-select" style="max-width: 16rem" :aria-label="$t('Nível de ensino e ciclo')">
                <option value="">{{ $t('Todos os níveis e ciclos') }}</option>
                <option v-for="opcao in opcoesNivelCiclo()" :key="opcao.value" :value="opcao.value">{{ opcao.label }}</option>
            </select>
            <select v-model="filtros.classe" class="form-select" style="max-width: 15rem" :aria-label="$t('Classe')">
                <option :value="null">{{ $t('Todas as classes') }}</option>
                <option v-for="opcao in opcoesClasse()" :key="opcao.value" :value="opcao.value">{{ opcao.label }}</option>
            </select>
            <select v-model="filtros.disciplina_id" class="form-select" style="max-width: 13rem" :aria-label="$t('Disciplina')">
                <option :value="null">{{ $t('Todas as disciplinas') }}</option>
                <option v-for="opcao in disciplinas" :key="opcao.value" :value="opcao.value">{{ opcao.label }}</option>
            </select>
            <select v-if="comTrimestre" v-model="filtros.trimestre" class="form-select" style="max-width: 11rem" :aria-label="$t('Trimestre')">
                <option :value="null">{{ $t('Todos os trimestres') }}</option>
                <option v-for="opcao in trimestres" :key="opcao.value" :value="opcao.value">{{ opcao.label }}</option>
            </select>
            <select v-if="comTrimestre" v-model="filtros.ano_lectivo_id" class="form-select" style="max-width: 10rem" :aria-label="$t('Ano lectivo')">
                <option :value="null">{{ $t('Todos os anos') }}</option>
                <option v-for="opcao in anos" :key="opcao.value" :value="opcao.value">{{ opcao.label }}</option>
            </select>
        </div>

        <div v-if="erro" class="alert alert-danger d-flex flex-wrap align-items-center gap-2 m-3 mb-0" role="alert">
            <Icon name="alert" :size="18" /> <span class="flex-grow-1">{{ erro }}</span>
            <button type="button" class="btn btn-sm btn-outline-danger" @click="iniciar">{{ $t('Tentar de novo') }}</button>
        </div>
        <Loading v-if="carregando" />
        <EmptyState v-else-if="!itens.length" :message="$t('Ainda não há documentos com estes filtros.')" />
        <div v-else class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ $t('Documento') }}</th>
                        <th>{{ $t('Classe') }}</th>
                        <th>{{ $t('Disciplina') }}</th>
                        <th>{{ tipo === 'programa' ? $t('Ano') : tipo === 'aula' ? $t('Data e hora') : $t('Período') }}</th>
                        <th v-if="tipo === 'aula'">{{ $t('Turmas') }}</th>
                        <th>{{ $t('Origem') }}</th>
                        <th class="text-end">{{ $t('Acções') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="item in itens" :key="item.id">
                        <td style="min-width: 14rem">
                            <RouterLink :to="{ name: 'planificacao', params: { id: item.id } }" class="fw-medium link-underline-opacity-0 link-underline-opacity-75-hover">{{ item.titulo }}</RouterLink>
                            <p v-if="item.quinzenal" class="text-xs text-body-secondary mb-0"><Icon name="link" :size="12" /> {{ item.quinzenal.titulo }}</p>
                            <p v-else-if="item.pai" class="text-xs text-body-secondary mb-0"><Icon name="link" :size="12" /> {{ item.pai.titulo }}</p>
                            <p v-if="item.professor" class="text-xs text-body-secondary mb-0">{{ item.professor }}</p>
                        </td>
                        <td class="small" style="min-width: 10rem">{{ rotuloDocumento(item) }}</td>
                        <td class="small">{{ item.disciplina?.nome }}</td>
                        <td class="small text-nowrap">{{ periodo(item) }}</td>
                        <td v-if="tipo === 'aula'" class="small">{{ item.turmas.map((turma) => turma.nome).join(', ') }}</td>
                        <td>
                            <span class="badge" :class="item.origem === 'ficheiro' ? 'text-bg-info' : 'text-bg-light border'">
                                <Icon :name="item.origem === 'ficheiro' ? 'upload' : 'edit'" :size="11" /> {{ item.origem === 'ficheiro' ? $t('Ficheiro') : $t('Formulário') }}
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <RouterLink :to="{ name: 'planificacao', params: { id: item.id } }" class="btn btn-sm btn-light" :title="$t('Ver')" :aria-label="$t('Ver')"><Icon name="eye" :size="15" /></RouterLink>
                            <template v-if="item.pode_alterar">
                                <RouterLink :to="{ name: 'planificacao-editar', params: { id: item.id } }" class="btn btn-sm btn-light ms-1" :title="$t('Editar')" :aria-label="$t('Editar')"><Icon name="edit" :size="15" /></RouterLink>
                                <button type="button" class="btn btn-sm btn-light text-danger ms-1" :title="$t('Eliminar')" :aria-label="$t('Eliminar')" @click="eliminar(item)"><Icon name="trash" :size="15" /></button>
                            </template>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :meta="meta" @page="mudarPagina" />
    </div>
</template>
