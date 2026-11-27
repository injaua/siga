<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { baixar, parseError } from '../../api';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import { confirmar } from '../../composables/useForm';
import { rotuloDocumento, tipoPlanificacao, usePlanificacao } from '../../composables/usePlanificacao';
import { t } from '../../i18n';
import { formatDate } from '../../utils';

/**
 * Documento de planificação pronto a consultar e a imprimir: cabeçalho institucional, título
 * (documento, disciplina, classe e período), texto e tabela (a unidade temática e o número de
 * aulas ficam unidos nas linhas seguidas da mesma unidade, como no modelo em papel).
 */
const route = useRoute();
const router = useRouter();
const { ambito, carregar: carregarAmbito } = usePlanificacao();
const doc = ref(null);

const definicao = computed(() => tipoPlanificacao(doc.value?.tipo));
const filhoTipo = computed(() => ({ programa: 'analitico', analitico: 'quinzenal', quinzenal: 'aula' })[doc.value?.tipo] ?? null);
// Só o plano de aula se elabora no editor (os restantes são ficheiros do arquivo).
const podeCriarFilho = computed(() => filhoTipo.value === 'aula' && ambito.value?.elabora?.aula);

/** Colunas unidas na vertical enquanto a unidade temática se repete. */
const COLUNAS_UNIDAS = ['unidade', 'unidade_tematica', 'numero_aulas'];

const linhas = computed(() => {
    const lista = doc.value?.linhas ?? [];
    const unidade = (linha) => linha.unidade_tematica ?? linha.unidade ?? '';
    return lista.map((linha, indice) => {
        const span = {};
        for (const coluna of COLUNAS_UNIDAS) {
            if (!(coluna in linha)) continue;
            const anterior = lista[indice - 1];
            if (anterior && unidade(anterior) !== '' && unidade(anterior) === unidade(linha) && anterior[coluna] === linha[coluna]) {
                span[coluna] = 0;
                continue;
            }
            let n = 1;
            while (lista[indice + n] && unidade(lista[indice + n]) !== '' && unidade(lista[indice + n]) === unidade(linha) && lista[indice + n][coluna] === linha[coluna]) n++;
            span[coluna] = n;
        }
        return { linha, span };
    });
});

const erro = ref(null);

async function iniciar() {
    erro.value = null;
    carregarAmbito().catch(() => {});
    try {
        doc.value = (await api.get(`/planificacoes/${route.params.id}`)).data.data;
    } catch (error) {
        erro.value = parseError(error).message;
    }
}

onMounted(iniciar);

async function eliminar() {
    if (await confirmar(t('Eliminar "{titulo}"?', { titulo: doc.value.titulo }), () => api.delete(`/planificacoes/${doc.value.id}`))) {
        router.push({ name: definicao.value.rota });
    }
}

const imprimir = () => window.print();
</script>

<template>
    <div v-if="erro" class="alert alert-danger d-flex flex-wrap align-items-center gap-2" role="alert">
        <Icon name="alert" :size="18" /> <span class="flex-grow-1">{{ erro }}</span>
        <button type="button" class="btn btn-sm btn-outline-danger" @click="iniciar">{{ $t('Tentar de novo') }}</button>
    </div>
    <Loading v-else-if="!doc" />
    <template v-else>
        <div class="no-print d-flex flex-wrap align-items-center gap-2 mb-3">
            <RouterLink :to="{ name: definicao.rota }" class="btn btn-sm btn-link text-decoration-none px-0 me-auto"><Icon name="back" :size="14" /> {{ $t(definicao.plural) }}</RouterLink>
            <RouterLink v-if="podeCriarFilho" :to="{ name: 'planificacao-nova', params: { tipo: filhoTipo }, query: { pai: doc.id } }" class="btn btn-sm btn-outline-primary">
                <Icon name="plus" :size="14" /> {{ $t(tipoPlanificacao(filhoTipo).label) }}
            </RouterLink>
            <button v-if="doc.ficheiro_nome" type="button" class="btn btn-sm btn-outline-secondary" @click="baixar(`/planificacoes/${doc.id}/ficheiro`, doc.ficheiro_nome)">
                <Icon name="download" :size="14" /> {{ $t('Ficheiro original') }}
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" @click="imprimir"><Icon name="print" :size="14" /> {{ $t('Imprimir') }}</button>
            <template v-if="doc.pode_alterar">
                <RouterLink :to="{ name: 'planificacao-editar', params: { id: doc.id } }" class="btn btn-sm btn-primary"><Icon name="edit" :size="14" /> {{ $t('Editar') }}</RouterLink>
                <button type="button" class="btn btn-sm btn-outline-danger" @click="eliminar"><Icon name="trash" :size="14" /> {{ $t('Eliminar') }}</button>
            </template>
        </div>

        <div class="no-print d-flex flex-wrap gap-2 small text-body-secondary mb-3">
            <span class="badge text-bg-primary bg-opacity-10 text-primary">{{ doc.tipo_label }}</span>
            <span>{{ rotuloDocumento(doc) }}</span>
            <span>· {{ doc.disciplina?.nome }}</span>
            <span v-if="doc.autor">· {{ $t('Elaborado por {nome}', { nome: doc.autor }) }}</span>
            <span>· {{ $t('Actualizado em {data}', { data: doc.actualizado_em }) }}</span>
        </div>

        <article class="card card-body documento-planificacao">
            <header class="text-center mb-4">
                <p v-for="(linha, i) in doc.cabecalho" :key="`c${i}`" class="small fw-semibold text-uppercase mb-0">{{ linha }}</p>
                <div class="mt-3">
                    <p v-for="(linha, i) in doc.titulo_documento" :key="`t${i}`" class="fw-bold mb-0" :class="i === 0 ? 'fs-6' : 'small'">{{ linha }}</p>
                </div>
            </header>

            <dl v-if="doc.tipo === 'aula'" class="row small mb-4">
                <dt class="col-sm-3">{{ $t('Turmas') }}</dt><dd class="col-sm-9">{{ doc.turmas.map((turma) => turma.nome).join(', ') }}</dd>
                <dt class="col-sm-3">{{ $t('Professor') }}</dt><dd class="col-sm-9">{{ doc.professor ?? '—' }}</dd>
                <template v-for="campo in doc.campos_extra" :key="campo.chave">
                    <template v-if="doc.campos[campo.chave]">
                        <dt class="col-sm-3">{{ campo.label }}</dt><dd class="col-sm-9" style="white-space: pre-line">{{ doc.campos[campo.chave] }}</dd>
                    </template>
                </template>
            </dl>

            <div v-if="doc.texto" class="mb-4" style="white-space: pre-line">{{ doc.texto }}</div>

            <div v-if="doc.linhas.length" class="table-responsive">
                <table class="table table-bordered table-sm align-top small mb-0">
                    <thead>
                        <tr><th v-for="coluna in doc.colunas" :key="coluna.chave" class="text-wrap">{{ coluna.label }}</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="(item, indice) in linhas" :key="indice">
                            <template v-for="coluna in doc.colunas" :key="coluna.chave">
                                <td v-if="item.span[coluna.chave] !== 0" :rowspan="item.span[coluna.chave] || 1" style="white-space: pre-line; min-width: 7rem">{{ item.linha[coluna.chave] }}</td>
                            </template>
                        </tr>
                    </tbody>
                </table>
            </div>
        </article>

        <div class="no-print row g-3 mt-1">
            <div v-if="doc.quinzenal" class="col-md-6">
                <div class="card card-body small">
                    <p class="text-body-secondary mb-1">{{ $t('Depende do plano quinzenal') }}</p>
                    <RouterLink :to="{ name: 'planos-quinzenais', query: doc.quinzenal.pasta_id ? { pasta: doc.quinzenal.pasta_id } : {} }" class="fw-medium">{{ doc.quinzenal.titulo }}</RouterLink>
                    <span class="text-body-secondary">{{ formatDate(doc.quinzenal.data_inicio) }} – {{ formatDate(doc.quinzenal.data_fim) }}</span>
                </div>
            </div>
            <div v-if="doc.pai" class="col-md-6">
                <div class="card card-body small">
                    <p class="text-body-secondary mb-1">{{ $t('Subordina-se a') }}</p>
                    <RouterLink :to="{ name: 'planificacao', params: { id: doc.pai.id } }" class="fw-medium">{{ doc.pai.titulo }}</RouterLink>
                </div>
            </div>
            <div v-if="doc.filhos?.length" class="col-md-6">
                <div class="card card-body small">
                    <p class="text-body-secondary mb-1">{{ $t('Documentos que se subordinam a este') }}</p>
                    <ul class="mb-0 ps-3">
                        <li v-for="filho in doc.filhos" :key="filho.id">
                            <RouterLink :to="{ name: 'planificacao', params: { id: filho.id } }">{{ filho.titulo }}</RouterLink>
                            <span v-if="filho.data" class="text-body-secondary"> · {{ formatDate(filho.data) }}</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </template>
</template>
