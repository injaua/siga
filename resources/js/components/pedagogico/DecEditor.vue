<script setup>
import { computed, onMounted, ref } from 'vue';
import api, { parseError } from '../../api';
import { t } from '../../i18n';
import { notify } from '../../stores/toast';
import { formatNota, notaClass } from '../../utils';
import BotaoExportar from '../BotaoExportar.vue';
import EmptyState from '../EmptyState.vue';
import Icon from '../Icon.vue';
import Loading from '../Loading.vue';
import Spinner from '../Spinner.vue';

/**
 * DEC da turma/disciplina: o ano inteiro numa folha, como no modelo da escola. Por trimestre, as
 * ACS (1.ª a 4.ª, até 5), a sua média e a AT; depois as médias trimestrais (MT) e a média final.
 * No fim, depois do último aluno, o mapa estatístico de cada coluna (por sexo).
 *
 * MACS = média das ACS · MT = (2 × MACS + AT) ÷ 3 · Média final = média das MT (arredondadas às
 * unidades). As contas repetem as do servidor para se verem enquanto o professor escreve.
 *
 * Só o trimestre actual está aberto ao lançamento (e à importação); os outros ficam para consulta.
 * O DEC exporta-se em Excel, CSV ou PDF, e um Excel/CSV com as mesmas colunas importa-se para a
 * folha (as notas lidas ficam por guardar, para o professor as rever).
 */
const props = defineProps({ turmaDisciplinaId: { type: Number, required: true } });

const TRIMESTRES = [1, 2, 3];
const ROMANOS = { 1: 'I', 2: 'II', 3: 'III' };
const MAXIMO_ACS = 5;

const dec = ref(null);
const grelha = ref({});
const numeroAcs = ref(4);
const aGuardar = ref(false);
const erros = ref({});
const alterado = ref(false);
const importacao = ref(null);
const aImportar = ref(false);
const ficheiroImportar = ref(null);

const chave = (alunoId, trimestre, tipo, numero) => `${alunoId}|${trimestre}|${tipo}|${numero}`;
const doisDecimais = (valor) => Math.round(valor * 100) / 100;

async function carregar() {
    dec.value = null;
    aplicar((await api.get(`/turma-disciplinas/${props.turmaDisciplinaId}/dec`)).data.data);
}

function aplicar(dados) {
    const valores = {};
    let maiorAcs = 4;
    for (const aluno of dados.alunos) {
        for (const trimestre of TRIMESTRES) {
            for (const nota of aluno.trimestres[trimestre]?.notas ?? []) {
                // A ACP já não se lança; as antigas continuam a contar na média (como no servidor).
                valores[chave(aluno.aluno_id, trimestre, nota.tipo, nota.numero)] = nota.valor;
                if (nota.tipo === 'ACS') maiorAcs = Math.max(maiorAcs, nota.numero);
            }
        }
    }
    dec.value = dados;
    grelha.value = valores;
    numeroAcs.value = Math.min(maiorAcs, MAXIMO_ACS);
    alterado.value = false;
    erros.value = {};
}

onMounted(carregar);

const trimestreAberto = computed(() => dec.value?.trimestre_actual ?? null);
const aberta = (coluna) => !coluna.calculada && coluna.trimestre === trimestreAberto.value;

function valorDe(alunoId, trimestre, tipo, numero) {
    const valor = grelha.value[chave(alunoId, trimestre, tipo, numero)];
    return valor === null || valor === undefined || valor === '' ? null : Number(valor);
}

/** MACS, AT e MT de um trimestre (MT arredondada às unidades para mostrar e contar). */
function mediasDo(alunoId, trimestre) {
    const continuas = [];
    for (let n = 1; n <= MAXIMO_ACS; n++) {
        for (const tipo of ['ACS', 'ACP']) {
            const valor = valorDe(alunoId, trimestre, tipo, n);
            if (valor !== null) continuas.push(valor);
        }
    }
    const at = valorDe(alunoId, trimestre, 'AT', 1);
    const macs = continuas.length ? doisDecimais(continuas.reduce((a, b) => a + b, 0) / continuas.length) : null;
    const mt = macs !== null && at !== null ? doisDecimais((2 * macs + at) / 3) : null;
    return { macs, at, mt, mtArredondada: mt === null ? null : Math.round(mt) };
}

function mediaFinal(alunoId) {
    const mts = TRIMESTRES.map((n) => mediasDo(alunoId, n).mt).filter((v) => v !== null);
    return mts.length ? Math.round(doisDecimais(mts.reduce((a, b) => a + b, 0) / mts.length)) : null;
}

/**
 * Colunas do DEC pela ordem do modelo. As de lançamento (ACS e AT) têm tipo e número; as
 * restantes calculam-se. Todas dão um valor por aluno, usado também no mapa estatístico.
 */
const colunas = computed(() => {
    const lista = [];
    for (const trimestre of TRIMESTRES) {
        for (let n = 1; n <= numeroAcs.value; n++) {
            lista.push({ id: `${trimestre}-ACS-${n}`, trimestre, tipo: 'ACS', numero: n, rotulo: `${n}.ª`, valor: (a) => valorDe(a, trimestre, 'ACS', n) });
        }
        lista.push({ id: `${trimestre}-MACS`, trimestre, calculada: true, rotulo: t('Média'), casas: 1, valor: (a) => mediasDo(a, trimestre).macs });
        lista.push({ id: `${trimestre}-AT`, trimestre, tipo: 'AT', numero: 1, rotulo: 'AT', valor: (a) => valorDe(a, trimestre, 'AT', 1) });
    }
    for (const trimestre of TRIMESTRES) {
        lista.push({ id: `MT-${trimestre}`, calculada: true, media: true, rotulo: ROMANOS[trimestre], casas: 0, valor: (a) => mediasDo(a, trimestre).mtArredondada });
    }
    lista.push({ id: 'MF', calculada: true, final: true, rotulo: t('Média Final'), casas: 0, valor: (a) => mediaFinal(a) });
    return lista;
});

function editar(alunoId, coluna, valor) {
    grelha.value[chave(alunoId, coluna.trimestre, coluna.tipo, coluna.numero)] = valor === '' ? null : valor;
    alterado.value = true;
}

async function guardar() {
    aGuardar.value = true;
    erros.value = {};
    const notas = [];
    for (const aluno of dec.value.alunos) {
        // Só o trimestre aberto se envia (os outros estão fechados).
        for (const coluna of colunas.value.filter(aberta)) {
            notas.push({ aluno_id: aluno.aluno_id, trimestre: coluna.trimestre, tipo: coluna.tipo, numero: coluna.numero, valor: valorDe(aluno.aluno_id, coluna.trimestre, coluna.tipo, coluna.numero) });
        }
    }
    try {
        aplicar((await api.put(`/turma-disciplinas/${props.turmaDisciplinaId}/dec`, { notas })).data.data);
        importacao.value = null;
        notify(t('DEC guardado.'));
    } catch (error) {
        const { message, errors } = parseError(error);
        const porCelula = {};
        for (const [campo, mensagem] of Object.entries(errors)) {
            const indice = campo.match(/^notas\.(\d+)\./)?.[1];
            if (indice !== undefined) {
                const n = notas[Number(indice)];
                porCelula[chave(n.aluno_id, n.trimestre, n.tipo, n.numero)] = mensagem;
            }
        }
        erros.value = porCelula;
        notify(Object.keys(porCelula).length ? t('Há notas inválidas (0 a 20 valores).') : message, 'error');
    } finally {
        aGuardar.value = false;
    }
}

/* ---------- Mapa estatístico (como no modelo) ---------- */
const INTERVALOS = [
    { rotulo: '0 a 4,4', ate: 4.4 },
    { rotulo: '4,5 a 9,4', ate: 9.4 },
    { rotulo: '9,5 a 13,4', ate: 13.4 },
    { rotulo: '13,5 a 17,4', ate: 17.4 },
    { rotulo: '17,5 a 20', ate: 20 },
];
const SEXOS = [
    { valor: 'M', rotulo: 'M' },
    { valor: 'F', rotulo: 'F' },
    { valor: null, rotulo: 'MF' },
];

/** Valores de cada coluna, com o sexo do aluno, ignorando as células vazias. */
const valoresPorColuna = computed(() => {
    if (!dec.value) return {};
    return Object.fromEntries(colunas.value.map((coluna) => [
        coluna.id,
        dec.value.alunos.map((aluno) => ({ sexo: aluno.sexo, valor: coluna.valor(aluno.aluno_id) })).filter((item) => item.valor !== null),
    ]));
});

const doSexo = (lista, sexo) => (sexo === null ? lista : lista.filter((item) => item.sexo === sexo));
const intervaloDe = (valor) => INTERVALOS.findIndex((intervalo) => valor <= intervalo.ate);

/**
 * Linhas do mapa: avaliados, positivas (nota ≥ 10) e percentagem por sexo; somatório, média,
 * máxima e mínima; e a distribuição pelos intervalos de notas por sexo.
 */
const estatisticas = computed(() => {
    const linhas = [];
    const porSexo = (grupo, calcular, formato = (v) => v) => SEXOS.forEach((sexo, indice) => linhas.push({
        grupo: indice === 0 ? grupo : null, grupoLinhas: SEXOS.length, sexo: sexo.rotulo,
        valores: colunas.value.map((coluna) => formato(calcular(doSexo(valoresPorColuna.value[coluna.id] ?? [], sexo.valor)))),
    }));
    const geral = (grupo, calcular) => linhas.push({
        grupo, grupoLinhas: 1, sexo: null,
        valores: colunas.value.map((coluna) => calcular((valoresPorColuna.value[coluna.id] ?? []).map((item) => item.valor), coluna)),
    });

    porSexo(t('Avaliados'), (lista) => lista.length);
    porSexo(t('N.º de positivas'), (lista) => lista.filter((item) => item.valor >= 10).length);
    porSexo(t('% de positivas'), (lista) => (lista.length ? Math.round((lista.filter((item) => item.valor >= 10).length / lista.length) * 1000) / 10 : null), (v) => (v === null ? '—' : `${formatNota(v)}%`));
    geral(t('Somatório das notas'), (valores) => (valores.length ? formatNota(valores.reduce((a, b) => a + b, 0)) : '—'));
    geral(t('Nota média'), (valores) => (valores.length ? formatNota(valores.reduce((a, b) => a + b, 0) / valores.length) : '—'));
    geral(t('Nota máxima'), (valores) => (valores.length ? formatNota(Math.max(...valores)) : '—'));
    geral(t('Nota mínima'), (valores) => (valores.length ? formatNota(Math.min(...valores)) : '—'));
    INTERVALOS.forEach((intervalo, indice) => porSexo(intervalo.rotulo, (lista) => lista.filter((item) => intervaloDe(item.valor) === indice).length));
    return linhas;
});

const podeEditar = computed(() => Boolean(dec.value?.pode_editar));
const largura = computed(() => numeroAcs.value + 2);

/* ---------- Exportar e importar ---------- */
const NOMES_TRIMESTRE = { 1: 'I Trim.', 2: 'II Trim.', 3: 'III Trim.' };

/**
 * Cabeçalho da exportação. Fica sempre em português (não se traduz): é com ele que a importação
 * reconhece as colunas ("I Trim. ACS 1", "II Trim. AT"…).
 */
function cabecalhoExportacao(coluna) {
    if (coluna.final) return 'Média Final';
    if (coluna.media) return `MT ${coluna.rotulo}`;
    const trimestre = NOMES_TRIMESTRE[coluna.trimestre];
    if (coluna.tipo === 'ACS') return `${trimestre} ACS ${coluna.numero}`;
    return coluna.tipo === 'AT' ? `${trimestre} AT` : `${trimestre} Média`;
}

const tituloExportacao = computed(() => (dec.value ? `DEC ${dec.value.disciplina} ${dec.value.turma} ${dec.value.ano_lectivo}` : 'DEC'));

/** Alunos com as notas (números, para o Excel), uma linha vazia e o mapa estatístico. */
function dadosExportacao() {
    const cabecalho = ['Nº', 'Código', 'Nome do aluno', 'Género', ...colunas.value.map(cabecalhoExportacao)];
    const alunos = dec.value.alunos.map((aluno) => [
        aluno.numero, aluno.numero_matricula ?? '', aluno.nome, aluno.sexo ?? '',
        ...colunas.value.map((coluna) => {
            const valor = coluna.valor(aluno.aluno_id);
            return valor === null ? '' : Math.round(valor * 10) / 10;
        }),
    ]);
    let grupo = '';
    const mapa = estatisticas.value.map((linha) => {
        grupo = linha.grupo ?? grupo;
        return [linha.grupo ?? '', '', linha.sexo === null ? grupo : '', linha.sexo ?? '', ...linha.valores.map((v) => v ?? '')];
    });
    return { colunas: cabecalho, linhas: alunos.length ? [...alunos, [''], ['Mapa Estatístico'], ...mapa] : [] };
}

function escolherFicheiro() {
    ficheiroImportar.value?.click();
}

async function importar(evento) {
    const ficheiro = evento.target.files?.[0];
    evento.target.value = '';
    if (!ficheiro) return;
    aImportar.value = true;
    try {
        const corpo = new FormData();
        corpo.append('ficheiro', ficheiro);
        const resultado = (await api.post(`/turma-disciplinas/${props.turmaDisciplinaId}/dec/importar`, corpo)).data.data;
        let maiorAcs = numeroAcs.value;
        for (const nota of resultado.notas) {
            grelha.value[chave(nota.aluno_id, nota.trimestre, nota.tipo, nota.numero)] = nota.valor;
            if (nota.tipo === 'ACS') maiorAcs = Math.max(maiorAcs, nota.numero);
        }
        numeroAcs.value = Math.min(maiorAcs, MAXIMO_ACS);
        if (resultado.notas.length) alterado.value = true;
        importacao.value = { ...resultado, ficheiro: ficheiro.name };
    } catch (error) {
        const { message, errors } = parseError(error);
        notify(errors.ficheiro ?? message, 'error');
    } finally {
        aImportar.value = false;
    }
}

function imprimir() {
    window.print();
}
</script>

<template>
    <div class="dec">
        <div class="no-print d-flex flex-wrap align-items-center gap-2 mb-3">
            <button v-if="podeEditar" class="btn btn-outline-secondary btn-sm" :disabled="numeroAcs >= MAXIMO_ACS" :title="$t('Mais uma coluna de ACS em cada trimestre (até 5).')" @click="numeroAcs++">
                <Icon name="plus" :size="14" /> ACS
            </button>
            <span v-if="trimestreAberto" class="small text-body-secondary">
                <Icon name="lock" :size="13" /> {{ $t('Só o {n}.º trimestre está aberto ao lançamento.', { n: trimestreAberto }) }}
            </span>
            <div class="flex-grow-1" />
            <template v-if="podeEditar">
                <input ref="ficheiroImportar" type="file" class="d-none" accept=".xlsx,.csv" @change="importar" />
                <button class="btn btn-outline-secondary btn-sm" :disabled="aImportar || !dec" :title="$t('Ler as notas do trimestre actual de um Excel ou CSV com as colunas do DEC (por exemplo, o exportado).')" @click="escolherFicheiro">
                    <Spinner v-if="aImportar" /><Icon v-else name="upload" :size="14" /> {{ $t('Importar') }}
                </button>
            </template>
            <BotaoExportar v-if="dec" :titulo="tituloExportacao" :obter="dadosExportacao" />
            <button class="btn btn-outline-secondary btn-sm" @click="imprimir"><Icon name="print" :size="14" /> {{ $t('Imprimir') }}</button>
            <button v-if="podeEditar" class="btn btn-primary" :disabled="aGuardar || !alterado" @click="guardar">
                <Spinner v-if="aGuardar" /> {{ aGuardar ? $t('A guardar…') : $t('Guardar DEC') }}
            </button>
        </div>

        <div v-if="importacao" class="no-print alert d-flex gap-2 align-items-start" :class="importacao.notas.length ? 'alert-info' : 'alert-warning'" role="status">
            <Icon :name="importacao.notas.length ? 'info' : 'alert'" :size="18" class="flex-shrink-0 mt-1" />
            <div class="flex-grow-1 small">
                <p class="mb-1">
                    <template v-if="importacao.notas.length">{{ $t('{notas} nota(s) de {alunos} aluno(s) lidas de {ficheiro} para o {n}.º trimestre. Reveja-as na folha e clique em "Guardar DEC".', { notas: importacao.notas.length, alunos: importacao.alunos, ficheiro: importacao.ficheiro, n: importacao.trimestre }) }}</template>
                    <template v-else>{{ $t('Não foi lida nenhuma nota de {ficheiro}.', { ficheiro: importacao.ficheiro }) }}</template>
                </p>
                <ul v-if="importacao.avisos.length" class="mb-0 ps-3">
                    <li v-for="(aviso, i) in importacao.avisos.slice(0, 15)" :key="i">{{ aviso }}</li>
                    <li v-if="importacao.avisos.length > 15">{{ $t('… e mais {n} aviso(s).', { n: importacao.avisos.length - 15 }) }}</li>
                </ul>
            </div>
            <button type="button" class="btn-close" :aria-label="$t('Fechar')" @click="importacao = null" />
        </div>

        <Loading v-if="!dec" />
        <div v-else class="card">
            <div class="card-header bg-surface py-3 small">
                <p class="fw-semibold mb-1">DEC — {{ dec.disciplina }}</p>
                <p class="text-body-secondary mb-0">
                    {{ $t('Professor') }}: {{ dec.professor ?? '—' }} · {{ $t('Turma') }}: {{ dec.turma }} · {{ $t('{n}.ª classe', { n: dec.classe }) }}
                    <template v-if="dec.turno"> · {{ dec.turno }}</template> · {{ $t('Ano lectivo {ano}', { ano: dec.ano_lectivo }) }}
                </p>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0 tabela-dec">
                    <thead class="text-center small">
                        <tr>
                            <th rowspan="3" style="width: 2.5rem">{{ $t('Nº') }}</th>
                            <th rowspan="3">{{ $t('Código') }}</th>
                            <th rowspan="3" class="coluna-fixa text-start">{{ $t('Nome do aluno') }}</th>
                            <th rowspan="3">{{ $t('Género') }}</th>
                            <th v-for="n in TRIMESTRES" :key="`t${n}`" :colspan="largura" :class="{ 'bg-brand-50': n === dec.trimestre_actual }" :title="n === dec.trimestre_actual ? $t('Aberto ao lançamento') : $t('Fechado (só consulta)')">
                                {{ $t('{n} TRIMESTRE', { n: ROMANOS[n] }) }}
                                <Icon v-if="n !== dec.trimestre_actual" name="lock" :size="11" class="text-body-tertiary" />
                            </th>
                            <th colspan="3">{{ $t('Médias') }}</th>
                            <th rowspan="3" class="text-nowrap">{{ $t('Média Final') }}</th>
                        </tr>
                        <tr>
                            <template v-for="n in TRIMESTRES" :key="`g${n}`">
                                <th :colspan="numeroAcs + 1">ACS's</th>
                                <th rowspan="2">AT</th>
                            </template>
                            <th colspan="3">{{ $t('Trimestrais') }}</th>
                        </tr>
                        <tr>
                            <template v-for="n in TRIMESTRES" :key="`c${n}`">
                                <th v-for="c in colunas.filter((c) => c.trimestre === n && c.tipo !== 'AT')" :key="c.id" :class="{ 'text-body-secondary': c.calculada }">{{ c.rotulo }}</th>
                            </template>
                            <th v-for="n in TRIMESTRES" :key="`m${n}`">{{ ROMANOS[n] }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="aluno in dec.alunos" :key="aluno.aluno_id">
                            <td class="text-center text-body-tertiary">{{ aluno.numero }}</td>
                            <td class="small text-body-secondary text-nowrap">{{ aluno.numero_matricula ?? '' }}</td>
                            <td class="fw-medium text-nowrap coluna-fixa">{{ aluno.nome }}</td>
                            <td class="text-center">{{ aluno.sexo ?? '' }}</td>
                            <td v-for="c in colunas" :key="c.id" class="text-center px-1" :class="{ 'bg-body-tertiary': c.calculada && !c.final, 'bg-brand-50': c.final }">
                                <input
                                    v-if="podeEditar && aberta(c)"
                                    type="number"
                                    min="0"
                                    max="20"
                                    step="0.1"
                                    class="form-control form-control-sm text-center mx-auto px-1"
                                    style="width: 3.6rem"
                                    :class="{ 'is-invalid': erros[chave(aluno.aluno_id, c.trimestre, c.tipo, c.numero)] }"
                                    :title="erros[chave(aluno.aluno_id, c.trimestre, c.tipo, c.numero)]"
                                    :value="grelha[chave(aluno.aluno_id, c.trimestre, c.tipo, c.numero)]"
                                    :aria-label="$t('{coluna} do {t}.º trimestre de {nome}', { coluna: c.tipo === 'AT' ? 'AT' : `ACS ${c.numero}`, t: c.trimestre, nome: aluno.nome })"
                                    @input="editar(aluno.aluno_id, c, $event.target.value)"
                                />
                                <span v-else :class="[notaClass(c.valor(aluno.aluno_id)), { 'fw-semibold': c.media || c.final }]">{{ formatNota(c.valor(aluno.aluno_id), c.casas ?? 1) }}</span>
                            </td>
                        </tr>
                    </tbody>
                    <!-- Mapa estatístico: depois do último aluno, alinhado com as colunas do DEC. -->
                    <tfoot v-if="dec.alunos.length" class="small">
                        <tr class="table-light">
                            <th colspan="4" class="coluna-fixa">{{ $t('Mapa Estatístico') }}</th>
                            <th :colspan="colunas.length" />
                        </tr>
                        <tr v-for="(linha, indice) in estatisticas" :key="indice">
                            <th v-if="linha.grupo !== null" :rowspan="linha.grupoLinhas" :colspan="linha.sexo === null ? 4 : 3" class="fw-medium text-nowrap coluna-fixa">{{ linha.grupo }}</th>
                            <td v-if="linha.sexo !== null" class="text-center text-body-secondary">{{ linha.sexo }}</td>
                            <td v-for="(valor, i) in linha.valores" :key="i" class="text-center">{{ valor ?? '—' }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <EmptyState v-if="!dec.alunos.length" :message="$t('Não há alunos matriculados nesta turma.')" />
            <div class="card-footer bg-surface text-xs text-body-secondary py-2">
                {{ $t('Média = média das ACS do trimestre · MT = (2 × Média + AT) ÷ 3, arredondada às unidades · Média Final = média das MT. Positiva: nota igual ou superior a 10. Deixe a célula vazia para apagar uma nota.') }}
            </div>
        </div>
    </div>
</template>

<style>
@media print {
    .dec .tabela-dec {
        font-size: 9px;
    }

    .dec .table-responsive {
        overflow: visible !important;
    }
}
</style>
