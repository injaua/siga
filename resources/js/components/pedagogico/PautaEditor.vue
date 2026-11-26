<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import api, { parseError } from '../../api';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { formatNota, notaClass } from '../../utils';
import EmptyState from '../EmptyState.vue';
import Icon from '../Icon.vue';
import Loading from '../Loading.vue';
import Spinner from '../Spinner.vue';

/**
 * Pauta trimestral: lançamento de ACS, ACP e AT por aluno, com cálculo da MT.
 */
const props = defineProps({ turmaDisciplinaId: { type: Number, required: true } });

const trimestre = ref(auth.opcoes?.trimestre_actual ?? 1);
const pauta = ref(null);
const grelha = ref({});
const colunas = ref({ ACS: 2, ACP: 0 });
const aGuardar = ref(false);
const erros = ref({});
const alterado = ref(false);

const chave = (alunoId, tipo, numero) => `${alunoId}|${tipo}|${numero}`;

async function carregar() {
    pauta.value = null;
    const { data } = await api.get(`/turma-disciplinas/${props.turmaDisciplinaId}/pauta`, { params: { trimestre: trimestre.value } });
    aplicar(data.data);
}

function aplicar(dados) {
    pauta.value = dados;
    const valores = {};
    let maxAcs = 2;
    let maxAcp = 0;
    for (const aluno of dados.alunos) {
        for (const nota of aluno.notas) {
            valores[chave(aluno.aluno_id, nota.tipo, nota.numero)] = nota.valor;
            if (nota.tipo === 'ACS') maxAcs = Math.max(maxAcs, nota.numero);
            if (nota.tipo === 'ACP') maxAcp = Math.max(maxAcp, nota.numero);
        }
    }
    grelha.value = valores;
    colunas.value = { ACS: maxAcs, ACP: maxAcp };
    alterado.value = false;
    erros.value = {};
}

onMounted(carregar);
watch(trimestre, carregar);

const cabecalho = computed(() => [
    ...Array.from({ length: colunas.value.ACS }, (_, i) => ({ tipo: 'ACS', numero: i + 1 })),
    ...Array.from({ length: colunas.value.ACP }, (_, i) => ({ tipo: 'ACP', numero: i + 1 })),
    { tipo: 'AT', numero: 1 },
]);

/**
 * Pré-visualização local da MT enquanto o professor escreve (mesma fórmula do servidor).
 */
function previsao(alunoId) {
    const continuas = cabecalho.value
        .filter((c) => c.tipo !== 'AT')
        .map((c) => grelha.value[chave(alunoId, c.tipo, c.numero)])
        .filter((v) => v !== null && v !== undefined && v !== '')
        .map(Number);
    const at = grelha.value[chave(alunoId, 'AT', 1)];
    if (!continuas.length) return { macs: null, mt: null };
    const macs = continuas.reduce((a, b) => a + b, 0) / continuas.length;
    if (at === null || at === undefined || at === '') return { macs, mt: null };
    return { macs, mt: Math.round((2 * macs + Number(at)) / 3) };
}

function editar(alunoId, coluna, valor) {
    grelha.value[chave(alunoId, coluna.tipo, coluna.numero)] = valor === '' ? null : valor;
    alterado.value = true;
}

async function guardar() {
    aGuardar.value = true;
    erros.value = {};
    const notas = [];
    for (const aluno of pauta.value.alunos) {
        for (const c of cabecalho.value) {
            const valor = grelha.value[chave(aluno.aluno_id, c.tipo, c.numero)];
            notas.push({ aluno_id: aluno.aluno_id, tipo: c.tipo, numero: c.numero, valor: valor === undefined || valor === '' ? null : valor });
        }
    }
    try {
        const { data } = await api.put(`/turma-disciplinas/${props.turmaDisciplinaId}/pauta`, { trimestre: trimestre.value, notas });
        aplicar(data.data);
        notify(t('Pauta guardada.'));
    } catch (error) {
        const { message, errors } = parseError(error);
        const porCelula = {};
        for (const [campo, msg] of Object.entries(errors)) {
            const m = campo.match(/^notas\.(\d+)\./);
            if (m) {
                const n = notas[Number(m[1])];
                porCelula[chave(n.aluno_id, n.tipo, n.numero)] = msg;
            }
        }
        erros.value = porCelula;
        notify(Object.keys(porCelula).length ? t('Há notas inválidas (0 a 20 valores).') : message, 'error');
    } finally {
        aGuardar.value = false;
    }
}

const resumo = computed(() => {
    if (!pauta.value) return null;
    const mts = pauta.value.alunos.map((a) => previsao(a.aluno_id).mt).filter((v) => v !== null);
    const positivas = mts.filter((v) => v >= 10).length;
    return { avaliados: mts.length, positivas, percentagem: mts.length ? Math.round((positivas / mts.length) * 1000) / 10 : null };
});

function imprimir() {
    window.print();
}
</script>

<template>
    <div>
        <div class="no-print d-flex flex-wrap align-items-center gap-2 mb-3">
            <div class="btn-group" role="group" :aria-label="$t('Trimestre')">
                <button v-for="n in [1, 2, 3]" :key="n" type="button" class="btn btn-sm" :class="trimestre === n ? 'btn-primary' : 'btn-outline-secondary'" @click="trimestre = n">
                    {{ $t('{n}.º trimestre', { n }) }}
                </button>
            </div>
            <template v-if="pauta?.pode_editar">
                <button class="btn btn-outline-secondary btn-sm" @click="colunas.ACS++"><Icon name="plus" :size="14" /> ACS</button>
                <button class="btn btn-outline-secondary btn-sm" @click="colunas.ACP++"><Icon name="plus" :size="14" /> ACP</button>
            </template>
            <div class="flex-grow-1" />
            <button class="btn btn-outline-secondary btn-sm" @click="imprimir"><Icon name="print" :size="14" /> {{ $t('Imprimir') }}</button>
            <button v-if="pauta?.pode_editar" class="btn btn-primary" :disabled="aGuardar || !alterado" @click="guardar">
                <Spinner v-if="aGuardar" /> {{ aGuardar ? $t('A guardar…') : $t('Guardar pauta') }}
            </button>
        </div>

        <Loading v-if="!pauta" />
        <div v-else class="card">
            <div class="card-header bg-surface d-flex flex-wrap align-items-center justify-content-between gap-2 py-3 small">
                <p class="fw-medium mb-0">
                    {{ $t('Pauta do {n}.º trimestre', { n: pauta.trimestre }) }} — {{ pauta.disciplina }} · {{ pauta.turma }} · {{ pauta.ano_lectivo }}
                </p>
                <p v-if="resumo" class="text-body-secondary mb-0">
                    {{ $t('{avaliados} avaliados · {positivas} positivas', { avaliados: resumo.avaliados, positivas: resumo.positivas }) }}
                    <span v-if="resumo.percentagem !== null" class="fw-medium" :class="resumo.percentagem >= 50 ? 'text-success' : 'text-danger'">({{ resumo.percentagem }}%)</span>
                </p>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 2.5rem">{{ $t('Nº') }}</th>
                            <th class="coluna-fixa">{{ $t('Nome') }}</th>
                            <th v-for="c in cabecalho" :key="c.tipo + c.numero" class="text-center" :class="{ 'bg-brand-50': c.tipo === 'AT' }">
                                {{ c.tipo }}{{ c.tipo !== 'AT' ? c.numero : '' }}
                            </th>
                            <th class="text-center">MACS</th>
                            <th class="text-center">MT</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="aluno in pauta.alunos" :key="aluno.aluno_id">
                            <td class="text-body-tertiary">{{ aluno.numero }}</td>
                            <td class="fw-medium text-nowrap coluna-fixa">{{ aluno.nome }}</td>
                            <td v-for="c in cabecalho" :key="c.tipo + c.numero" class="text-center px-1">
                                <input
                                    v-if="pauta.pode_editar"
                                    type="number"
                                    min="0"
                                    max="20"
                                    step="0.1"
                                    class="form-control form-control-sm text-center mx-auto"
                                    style="width: 4.25rem"
                                    :class="{ 'is-invalid': erros[chave(aluno.aluno_id, c.tipo, c.numero)] }"
                                    :title="erros[chave(aluno.aluno_id, c.tipo, c.numero)]"
                                    :value="grelha[chave(aluno.aluno_id, c.tipo, c.numero)]"
                                    :aria-label="$t('{coluna} de {nome}', { coluna: `${c.tipo}${c.numero}`, nome: aluno.nome })"
                                    @input="editar(aluno.aluno_id, c, $event.target.value)"
                                />
                                <span v-else :class="notaClass(grelha[chave(aluno.aluno_id, c.tipo, c.numero)])">{{ formatNota(grelha[chave(aluno.aluno_id, c.tipo, c.numero)]) }}</span>
                            </td>
                            <td class="text-center text-body-secondary">{{ formatNota(previsao(aluno.aluno_id).macs) }}</td>
                            <td class="text-center fw-semibold" :class="notaClass(previsao(aluno.aluno_id).mt)">{{ formatNota(previsao(aluno.aluno_id).mt) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <EmptyState v-if="!pauta.alunos.length" :message="$t('Não há alunos matriculados nesta turma.')" />
            <div class="card-footer bg-surface text-xs text-body-secondary py-2">
                {{ $t('MACS = média das avaliações contínuas (ACS e ACP) · MT = (2 × MACS + AT) ÷ 3, arredondada às unidades. Deixe a célula vazia para apagar uma nota.') }}
            </div>
        </div>
    </div>
</template>
