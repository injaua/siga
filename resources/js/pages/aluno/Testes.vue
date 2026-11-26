<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import api, { parseError } from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import Spinner from '../../components/Spinner.vue';
import { confirmar } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { formatDataHora } from '../../utils';

/**
 * Testes online do aluno: lista, realização com contagem do tempo e resultado. O encarregado
 * vê a lista e as notas do educando.
 */
const testes = ref(null);
const emCurso = ref(null);
const respostas = ref({});
const restante = ref(null);
const aSubmeter = ref(false);
let relogio;

const ESTADOS = {
    disponivel: t('Disponível'), em_curso: t('Em curso'), submetido: t('Submetido'), agendado: t('Agendado'), encerrado: t('Encerrado'), expirado: t('Tempo esgotado'),
};
const podeRealizar = computed(() => auth.pode('portal.aluno'));

async function carregar() {
    testes.value = (await api.get('/testes')).data.data;
}
onMounted(carregar);
onBeforeUnmount(() => clearInterval(relogio));

async function iniciar(teste) {
    try {
        emCurso.value = (await api.post(`/testes/${teste.id}/iniciar`)).data.data;
    } catch (erro) {
        notify(parseError(erro).message, 'error');
        return;
    }
    respostas.value = { ...emCurso.value.respostas };
    clearInterval(relogio);
    relogio = setInterval(() => {
        restante.value = Math.max(0, Math.floor((new Date(emCurso.value.limite_em) - new Date()) / 1000));
        if (restante.value === 0) submeter(true);
    }, 1000);
}

function alternar(questao, indice) {
    const actual = respostas.value[questao.id] ?? [];
    respostas.value[questao.id] = actual.includes(indice) ? actual.filter((i) => i !== indice) : [...actual, indice];
}

async function submeter(automatico = false) {
    if (aSubmeter.value) return;
    if (!automatico && !(await confirmar(t('Submeter as respostas? Depois não pode alterá-las.'), async () => {}, null))) return;
    aSubmeter.value = true;
    clearInterval(relogio);
    try {
        const resultado = (await api.post(`/testes/tentativas/${emCurso.value.tentativa_id}/submeter`, { respostas: respostas.value })).data.data;
        notify(resultado.nota !== null ? t('Teste submetido. Nota: {nota} valores.', { nota: resultado.nota }) : t('Teste submetido.'));
        emCurso.value = null;
        carregar();
    } catch (erro) {
        notify(parseError(erro).message, 'error');
    } finally {
        aSubmeter.value = false;
    }
}

const tempo = computed(() => (restante.value === null ? '' : `${Math.floor(restante.value / 60)}:${String(restante.value % 60).padStart(2, '0')}`));
</script>

<template>
    <PageHeader :title="$t('Testes online')" :subtitle="emCurso ? emCurso.titulo : $t('Testes publicados pelos professores das suas disciplinas.')" />

    <template v-if="emCurso">
        <div class="alert alert-light border d-flex align-items-center gap-3 sticky-top" style="top: 0.5rem">
            <span class="flex-grow-1 small">{{ emCurso.instrucoes || $t('Responda a todas as questões e submeta antes de o tempo terminar.') }}</span>
            <span class="fw-semibold" :class="{ 'text-danger': restante !== null && restante < 120 }" aria-live="polite">{{ $t('Tempo') }}: {{ tempo }}</span>
        </div>
        <div v-for="(questao, n) in emCurso.questoes" :key="questao.id" class="card card-body mb-3">
            <p class="fw-medium mb-2">{{ n + 1 }}. {{ questao.enunciado }} <span class="text-xs text-body-secondary">({{ questao.cotacao }} {{ $t('val.') }})</span></p>
            <template v-if="questao.tipo === 'escolha_unica'">
                <label v-for="(opcao, i) in questao.opcoes" :key="i" class="form-check"><input v-model="respostas[questao.id]" type="radio" :value="i" class="form-check-input" /> <span class="form-check-label">{{ opcao }}</span></label>
            </template>
            <template v-else-if="questao.tipo === 'escolha_multipla'">
                <label v-for="(opcao, i) in questao.opcoes" :key="i" class="form-check"><input type="checkbox" class="form-check-input" :checked="(respostas[questao.id] ?? []).includes(i)" @change="alternar(questao, i)" /> <span class="form-check-label">{{ opcao }}</span></label>
            </template>
            <div v-else-if="questao.tipo === 'verdadeiro_falso'" class="d-flex gap-3">
                <label class="form-check"><input v-model="respostas[questao.id]" type="radio" :value="true" class="form-check-input" /> {{ $t('Verdadeiro') }}</label>
                <label class="form-check"><input v-model="respostas[questao.id]" type="radio" :value="false" class="form-check-input" /> {{ $t('Falso') }}</label>
            </div>
            <input v-else-if="questao.tipo === 'resposta_curta'" v-model="respostas[questao.id]" class="form-control" :aria-label="$t('Resposta')" />
            <textarea v-else v-model="respostas[questao.id]" class="form-control" rows="5" :aria-label="$t('Resposta')" />
        </div>
        <button class="btn btn-primary" :disabled="aSubmeter" @click="submeter()"><Spinner v-if="aSubmeter" /> {{ $t('Submeter respostas') }}</button>
    </template>

    <Loading v-else-if="testes === null" />
    <div v-else class="card">
        <EmptyState v-if="!testes.length" :message="$t('Não há testes publicados.')" />
        <div v-else class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>{{ $t('Teste') }}</th><th>{{ $t('Disciplina') }}</th><th>{{ $t('Período') }}</th><th>{{ $t('Duração') }}</th><th>{{ $t('Estado') }}</th><th class="text-end">{{ $t('Nota') }}</th><th /></tr></thead>
                <tbody>
                    <tr v-for="teste in testes" :key="teste.id">
                        <td class="fw-medium">{{ teste.titulo }}</td>
                        <td>{{ teste.disciplina }}</td>
                        <td class="small">{{ formatDataHora(teste.inicio) }} – {{ formatDataHora(teste.fim) }}</td>
                        <td>{{ teste.duracao_minutos ? `${teste.duracao_minutos} min` : '—' }}</td>
                        <td><span class="badge text-bg-light border">{{ ESTADOS[teste.estado] }}</span></td>
                        <td class="text-end">{{ teste.nota ?? (teste.pendente_correcao ? $t('Por corrigir') : '—') }}</td>
                        <td class="text-end">
                            <button v-if="podeRealizar && ['disponivel', 'em_curso'].includes(teste.estado)" class="btn btn-sm btn-primary" @click="iniciar(teste)">{{ teste.estado === 'em_curso' ? $t('Continuar') : $t('Iniciar') }}</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
