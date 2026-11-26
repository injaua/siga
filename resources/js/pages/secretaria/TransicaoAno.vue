<script setup>
import { computed, onMounted, ref } from 'vue';
import api, { parseError } from '../../api';
import Field from '../../components/Field.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import Spinner from '../../components/Spinner.vue';
import { confirmar, useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { notify } from '../../stores/toast';

/**
 * Fecho e abertura do ano lectivo: abrir o ano seguinte (copiando as turmas) e matricular em
 * lote os alunos segundo a situação final de cada um.
 */
const anos = ref([]);
const origemId = ref(null);
const destinoId = ref(null);
const previa = ref(null);
const decisoes = ref({});
const activar = ref(true);
const aCarregar = ref(false);
const aExecutar = ref(false);
const { campos, errors, processing, reset, submit } = useForm();

const SITUACOES = { Transita: t('Transita'), 'Não Transita': t('Não transita') };
const ACCOES = [{ value: 'matricular', label: t('Matricular') }, { value: 'concluir', label: t('Concluiu (sem matrícula)') }, { value: 'ignorar', label: t('Não matricular') }];

async function carregarAnos() {
    anos.value = (await api.get('/anos-lectivos', { params: { todos: 1 } })).data.data.sort((a, b) => b.ano - a.ano);
    origemId.value ??= anos.value.find((a) => a.activo)?.id ?? anos.value[0]?.id ?? null;
    destinoId.value = anos.value.find((a) => a.ano === (anos.value.find((x) => x.id === origemId.value)?.ano ?? 0) + 1)?.id ?? null;
    const origem = anos.value.find((a) => a.id === origemId.value);
    reset({ ano: (origem?.ano ?? new Date().getFullYear()) + 1, data_inicio: '', data_fim: '', copiar_turmas: true, copiar_atribuicoes: true });
}
onMounted(carregarAnos);

const opcoesAnos = computed(() => anos.value.map((a) => ({ value: a.id, label: `${a.ano}${a.activo ? ` (${t('activo')})` : ''}` })));

async function abrirAno() {
    if (await submit((dados) => api.post(`/anos-lectivos/${origemId.value}/transicao/abrir`, dados), t('Novo ano lectivo aberto.'))) carregarAnos();
}

async function verPrevia() {
    aCarregar.value = true;
    try {
        previa.value = (await api.get(`/anos-lectivos/${origemId.value}/transicao/previa`, { params: { destino_id: destinoId.value } })).data.data;
        decisoes.value = Object.fromEntries(previa.value.alunos.map((a) => [a.matricula_id, {
            accao: a.accao === 'pendente' ? 'ignorar' : a.accao, turma_id: a.turma_destino_id,
        }]));
    } catch (erro) {
        notify(parseError(erro).message, 'error');
    } finally {
        aCarregar.value = false;
    }
}

const turmasPorClasse = (classe) => (previa.value?.turmas ?? []).filter((x) => !classe || x.classe === classe || x.classe === classe + 1).map((x) => ({ value: x.id, label: `${x.nome} (${x.classe}.ª)` }));
const resumo = computed(() => Object.values(decisoes.value).reduce((s, d) => ({ ...s, [d.accao]: (s[d.accao] ?? 0) + 1 }), {}));

async function executar() {
    const lista = previa.value.alunos.filter((a) => a.accao !== 'ja_matriculado').map((a) => ({ matricula_id: a.matricula_id, ...decisoes.value[a.matricula_id] }));
    const mensagem = t('Matricular {n} alunos no novo ano?', { n: resumo.value.matricular ?? 0 });
    if (!(await confirmar(mensagem, async () => {}, null))) return;
    aExecutar.value = true;
    try {
        const r = (await api.post(`/anos-lectivos/${origemId.value}/transicao/executar`, { destino_id: destinoId.value, decisoes: lista, activar_destino: activar.value })).data.data;
        notify(t('{m} matriculados, {c} concluíram, {i} sem matrícula.', { m: r.matriculados, c: r.concluidos, i: r.ignorados }));
        carregarAnos();
        verPrevia();
    } catch (erro) {
        notify(Object.values(parseError(erro).errors)[0] ?? parseError(erro).message, 'error');
    } finally {
        aExecutar.value = false;
    }
}
</script>

<template>
    <PageHeader :title="$t('Transição de ano lectivo')" :subtitle="$t('Abra o ano seguinte e renove as matrículas em lote, segundo a situação final de cada aluno.')" />
    <div class="row g-4">
        <div class="col-lg-4">
            <form class="card card-body d-grid gap-3" @submit.prevent="abrirAno">
                <h2 class="h6 fw-semibold mb-0">{{ $t('1. Abrir o ano seguinte') }}</h2>
                <Field v-model="origemId" :label="$t('A partir do ano')" :options="opcoesAnos" />
                <Field v-model="campos.ano" type="number" :label="$t('Novo ano')" :error="errors.ano" required />
                <div class="row g-2">
                    <div class="col-6"><Field v-model="campos.data_inicio" type="date" :label="$t('Início')" :error="errors.data_inicio" required /></div>
                    <div class="col-6"><Field v-model="campos.data_fim" type="date" :label="$t('Fim')" :error="errors.data_fim" required /></div>
                </div>
                <label class="form-check"><input v-model="campos.copiar_turmas" type="checkbox" class="form-check-input" /> <span class="form-check-label small">{{ $t('Copiar as turmas e as disciplinas') }}</span></label>
                <label class="form-check"><input v-model="campos.copiar_atribuicoes" type="checkbox" class="form-check-input" /> <span class="form-check-label small">{{ $t('Manter os professores atribuídos') }}</span></label>
                <button class="btn btn-outline-primary" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Abrir ano') }}</button>
                <p class="text-xs text-body-secondary mb-0">{{ $t('As turmas copiadas mantêm a classe: ajuste os nomes depois, se necessário.') }}</p>
            </form>
        </div>
        <div class="col-lg-8">
            <div class="card card-body">
                <h2 class="h6 fw-semibold">{{ $t('2. Matricular os alunos no novo ano') }}</h2>
                <div class="row g-2 align-items-end mb-3">
                    <div class="col-sm-4"><Field v-model="origemId" :label="$t('De')" :options="opcoesAnos" /></div>
                    <div class="col-sm-4"><Field v-model="destinoId" :label="$t('Para')" :options="opcoesAnos" /></div>
                    <div class="col-sm-4"><button class="btn btn-primary w-100" :disabled="!origemId || !destinoId || origemId === destinoId" @click="verPrevia">{{ $t('Ver proposta') }}</button></div>
                </div>
                <Loading v-if="aCarregar" />
                <template v-else-if="previa">
                    <p class="small">
                        {{ $t('Matricular: {m} · Concluíram: {c} · Sem matrícula: {i}', { m: resumo.matricular ?? 0, c: resumo.concluir ?? 0, i: resumo.ignorar ?? 0 }) }}.
                        {{ $t('Os alunos sem situação final (notas incompletas) ficam como "Não matricular" até decidir.') }}
                    </p>
                    <div class="table-responsive" style="max-height: 60vh">
                        <table class="table table-sm align-middle small">
                            <thead class="sticky-top bg-surface"><tr><th>{{ $t('Aluno') }}</th><th>{{ $t('Turma') }}</th><th>{{ $t('Situação') }}</th><th>{{ $t('Acção') }}</th><th>{{ $t('Turma no novo ano') }}</th></tr></thead>
                            <tbody>
                                <tr v-for="a in previa.alunos" :key="a.matricula_id">
                                    <td>{{ a.aluno }} <span class="text-body-secondary">{{ a.numero_matricula }}</span></td>
                                    <td>{{ a.turma }}</td>
                                    <td>{{ SITUACOES[a.situacao] ?? $t('Por determinar') }}</td>
                                    <template v-if="a.accao === 'ja_matriculado'"><td colspan="2" class="text-success">{{ $t('Já matriculado no novo ano') }}</td></template>
                                    <template v-else>
                                        <td><select v-model="decisoes[a.matricula_id].accao" class="form-select form-select-sm"><option v-for="o in ACCOES" :key="o.value" :value="o.value">{{ o.label }}</option></select></td>
                                        <td>
                                            <select v-if="decisoes[a.matricula_id].accao === 'matricular'" v-model="decisoes[a.matricula_id].turma_id" class="form-select form-select-sm">
                                                <option :value="null">—</option>
                                                <option v-for="o in turmasPorClasse(a.classe)" :key="o.value" :value="o.value">{{ o.label }}</option>
                                            </select>
                                        </td>
                                    </template>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <label class="form-check my-2"><input v-model="activar" type="checkbox" class="form-check-input" /> <span class="form-check-label small">{{ $t('Tornar o novo ano o ano activo (o anterior fica arquivado)') }}</span></label>
                    <button class="btn btn-success" :disabled="aExecutar" @click="executar"><Spinner v-if="aExecutar" /> {{ $t('Executar a transição') }}</button>
                </template>
            </div>
        </div>
    </div>
</template>
