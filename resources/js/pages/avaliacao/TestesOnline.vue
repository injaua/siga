<script setup>
import { computed, onMounted, ref } from 'vue';
import api, { parseError } from '../../api';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import RecursoCrud from '../../components/RecursoCrud.vue';
import Spinner from '../../components/Spinner.vue';
import Tabs from '../../components/Tabs.vue';
import { confirmar, useForm } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { opcoesClasse } from '../../ensino';
import { formatDataHora, opcoesDe, paraDatetimeLocal, rotulo } from '../../utils';

/**
 * Testes online do professor: os testes das suas turmas, o banco de questões (com propostas da IA),
 * a escolha das questões, os resultados e a correcção das respostas abertas.
 */
const tab = ref('testes');
const tabs = [{ value: 'testes', label: t('Testes') }, { value: 'banco', label: t('Banco de questões') }];
const TIPOS = ['escolha_unica', 'escolha_multipla', 'verdadeiro_falso', 'resposta_curta', 'resposta_aberta'];
const turmasDisciplinas = ref([]);
const listaTestes = ref(null);
const listaQuestoes = ref(null);
const modal = ref(null);
const alvo = ref(null);
const banco = ref([]);
const seleccao = ref([]);
const resultados = ref([]);
const propostas = ref([]);
const { campos, errors, processing, reset, submit } = useForm();

const disciplinas = computed(() => {
    const vistas = new Map();
    turmasDisciplinas.value.forEach((td) => td.disciplina && vistas.set(td.disciplina.id, { value: td.disciplina.id, label: td.disciplina.nome }));
    return [...vistas.values()];
});
const opcoesTd = computed(() => turmasDisciplinas.value.map((td) => ({ value: td.id, label: `${td.turma?.nome ?? ''} · ${td.disciplina?.nome ?? ''}` })));

onMounted(async () => {
    turmasDisciplinas.value = (await api.get('/turma-disciplinas')).data.data;
});

function novoTeste(teste = null) {
    alvo.value = teste;
    reset({
        turma_disciplina_id: teste?.turma_disciplina_id ?? opcoesTd.value[0]?.value ?? null, titulo: teste?.titulo ?? '', instrucoes: teste?.instrucoes ?? '',
        inicio: teste ? paraDatetimeLocal(teste.inicio) : '', fim: teste ? paraDatetimeLocal(teste.fim) : '', duracao_minutos: teste?.duracao_minutos ?? 45,
        baralhar: teste?.baralhar ?? true, mostrar_resultado: teste?.mostrar_resultado ?? true, publicado: teste?.publicado ?? false,
    });
    modal.value = 'teste';
}

function novaQuestao(questao = null) {
    alvo.value = questao;
    reset({
        disciplina_id: questao?.disciplina_id ?? disciplinas.value[0]?.value ?? null, classe: questao?.classe ?? null, tipo: questao?.tipo ?? 'escolha_unica',
        enunciado: questao?.enunciado ?? '', opcoes: questao?.opcoes ? questao.opcoes.map((o) => ({ ...o })) : [{ texto: '', correcta: true }, { texto: '', correcta: false }],
        resposta: questao?.resposta ?? '', cotacao: questao?.cotacao ?? 1, tema: questao?.tema ?? '', dificuldade: questao?.dificuldade ?? null, partilhada: questao?.partilhada ?? false,
    });
    modal.value = 'questao';
}

function marcarCorrecta(indice) {
    if (campos.tipo === 'escolha_unica') campos.opcoes.forEach((o, i) => (o.correcta = i === indice));
    else campos.opcoes[indice].correcta = !campos.opcoes[indice].correcta;
}

async function guardar() {
    const accoes = {
        teste: (dados) => (alvo.value ? api.put(`/questionarios/${alvo.value.id}`, dados) : api.post('/questionarios', dados)),
        questao: (dados) => (alvo.value ? api.put(`/questoes/${alvo.value.id}`, dados) : api.post('/questoes', dados)),
        gerar: async (dados) => {
            propostas.value = (await api.post('/questoes/gerar', dados)).data.data.map((q) => ({ ...q, escolhida: true }));
        },
    };
    const tipo = modal.value;
    if (await submit(accoes[tipo], tipo === 'gerar' ? null : t('Guardado.'))) {
        if (tipo === 'gerar') return;
        modal.value = null;
        listaTestes.value?.recarregar();
        listaQuestoes.value?.recarregar();
    }
}

async function guardarPropostas() {
    const escolhidas = propostas.value.filter((q) => q.escolhida);
    for (const q of escolhidas) {
        try {
            await api.post('/questoes', { ...q, escolhida: undefined });
        } catch (erro) {
            notify(parseError(erro).message, 'error');
            return;
        }
    }
    notify(t('{n} questões acrescentadas ao banco.', { n: escolhidas.length }));
    propostas.value = [];
    modal.value = null;
    listaQuestoes.value?.recarregar();
}

function gerarComIa() {
    propostas.value = [];
    reset({ disciplina_id: disciplinas.value[0]?.value ?? null, classe: turmasDisciplinas.value[0]?.turma?.classe ?? 10, tema: '', quantidade: 5, tipo: null });
    modal.value = 'gerar';
}

async function escolherQuestoes(teste) {
    alvo.value = teste;
    const td = turmasDisciplinas.value.find((x) => x.id === teste.turma_disciplina_id);
    const [b, q] = await Promise.all([
        api.get('/questoes', { params: { disciplina_id: td?.disciplina_id, per_page: 200 } }),
        api.get(`/questionarios/${teste.id}`),
    ]);
    banco.value = b.data.data;
    seleccao.value = q.data.data.questoes.map((x) => x.id);
    modal.value = 'questoes';
}

async function guardarQuestoes() {
    if (await submit(() => api.put(`/questionarios/${alvo.value.id}/questoes`, { questoes: seleccao.value.map((id) => ({ id })) }), t('Questões do teste guardadas.'))) {
        modal.value = null;
        listaTestes.value?.recarregar();
    }
}

async function verResultados(teste) {
    alvo.value = { ...teste, detalhe: (await api.get(`/questionarios/${teste.id}`)).data.data };
    resultados.value = (await api.get(`/questionarios/${teste.id}/resultados`)).data.data;
    modal.value = 'resultados';
}

async function corrigir(tentativa, questao) {
    const pontos = window.prompt(t('Pontos para a resposta (0 a {max}):', { max: questao.pivot?.cotacao ?? questao.cotacao }), tentativa.correccoes?.[questao.id] ?? '');
    if (pontos === null || pontos === '') return;
    try {
        const actualizada = (await api.put(`/tentativas/${tentativa.id}/correccao`, { correccoes: { [questao.id]: Number(pontos) } })).data.data;
        Object.assign(tentativa, actualizada);
        notify(t('Correcção guardada.'));
    } catch (erro) {
        notify(parseError(erro).message, 'error');
    }
}

// Só o trimestre actual está aberto ao lançamento de notas.
const trimestreAberto = auth.opcoes?.trimestre_actual ?? 1;
const lancamento = ref({ trimestre: trimestreAberto, tipo: 'ACS', numero: 1 });

async function lancarNaPauta() {
    try {
        const r = (await api.post(`/questionarios/${alvo.value.id}/lancar-pauta`, lancamento.value)).data.data;
        notify(t('{n} notas lançadas na pauta.', { n: r.lancadas }) + (r.por_corrigir ? ` ${t('{n} por corrigir.', { n: r.por_corrigir })}` : ''));
    } catch (erro) {
        notify(Object.values(parseError(erro).errors)[0] ?? parseError(erro).message, 'error');
    }
}

async function eliminar(url, lista) {
    if (await confirmar(t('Eliminar este registo? Esta acção não pode ser desfeita.'), () => api.delete(url))) lista.value?.recarregar();
}

const abertas = computed(() => (alvo.value?.detalhe?.questoes ?? []).filter((q) => q.tipo === 'resposta_aberta'));
</script>

<template>
    <PageHeader :title="$t('Testes online')" :subtitle="$t('Testes com correcção automática para as suas turmas e o banco de questões da disciplina.')" />
    <Tabs v-model="tab" :tabs="tabs" />

    <RecursoCrud
        v-if="tab === 'testes'"
        ref="listaTestes"
        endpoint="/questionarios"
        :titulo="$t('testes online')"
        :pesquisa="false"
        :colunas="[
            { chave: 'titulo', label: $t('Teste') },
            { chave: 'turma', label: $t('Turma e disciplina'), valor: (q) => `${q.turma_disciplina?.turma?.nome ?? ''} · ${q.turma_disciplina?.disciplina?.nome ?? ''}` },
            { chave: 'inicio', label: $t('Início'), formato: 'datahora' },
            { chave: 'fim', label: $t('Fim'), formato: 'datahora' },
            { chave: 'questoes_count', label: $t('Questões') },
            { chave: 'submetidas_count', label: $t('Submetidos') },
            { chave: 'publicado', label: $t('Publicado'), formato: 'sim_nao' },
        ]"
    >
        <template #topo>
            <button v-if="auth.pode('avaliacoes.criar')" class="btn btn-primary" @click="novoTeste()"><Icon name="plus" :size="16" /> {{ $t('Novo teste') }}</button>
        </template>
        <template #accoes="{ item }">
            <button class="btn btn-sm btn-light" :title="$t('Questões')" @click="escolherQuestoes(item)"><Icon name="tasks" :size="16" /></button>
            <button class="btn btn-sm btn-light" :title="$t('Resultados')" @click="verResultados(item)"><Icon name="grade" :size="16" /></button>
            <button class="btn btn-sm btn-light" :title="$t('Editar')" @click="novoTeste(item)"><Icon name="edit" :size="16" /></button>
            <button class="btn btn-sm btn-light text-danger" :title="$t('Eliminar')" @click="eliminar(`/questionarios/${item.id}`, listaTestes)"><Icon name="trash" :size="16" /></button>
        </template>
    </RecursoCrud>

    <RecursoCrud
        v-else
        ref="listaQuestoes"
        endpoint="/questoes"
        :titulo="$t('banco de questões')"
        :filtros="[{ chave: 'disciplina_id', label: $t('Disciplina'), opcoes: disciplinas }, { chave: 'tipo', label: $t('Tipo'), opcoes: opcoesDe(TIPOS) }]"
        :colunas="[
            { chave: 'enunciado', label: $t('Questão') },
            { chave: 'disciplina', label: $t('Disciplina'), valor: (q) => q.disciplina?.nome },
            { chave: 'tipo', label: $t('Tipo'), valor: (q) => rotulo(q.tipo) },
            { chave: 'tema', label: $t('Tema') },
            { chave: 'cotacao', label: $t('Cotação') },
            { chave: 'partilhada', label: $t('Partilhada'), formato: 'sim_nao' },
        ]"
    >
        <template #topo>
            <button class="btn btn-outline-primary" @click="gerarComIa"><Icon name="info" :size="16" /> {{ $t('Propor com IA') }}</button>
            <button class="btn btn-primary" @click="novaQuestao()"><Icon name="plus" :size="16" /> {{ $t('Nova questão') }}</button>
        </template>
        <template #accoes="{ item }">
            <template v-if="item.user_id === auth.user?.id || auth.pode('pedagogico.supervisionar')">
                <button class="btn btn-sm btn-light" :title="$t('Editar')" @click="novaQuestao(item)"><Icon name="edit" :size="16" /></button>
                <button class="btn btn-sm btn-light text-danger" :title="$t('Eliminar')" @click="eliminar(`/questoes/${item.id}`, listaQuestoes)"><Icon name="trash" :size="16" /></button>
            </template>
        </template>
    </RecursoCrud>

    <Modal v-if="modal" :title="{ teste: $t('Teste online'), questao: $t('Questão'), gerar: $t('Propor questões com IA'), questoes: $t('Questões do teste'), resultados: $t('Resultados: {titulo}', { titulo: alvo?.titulo }) }[modal]" size="lg" @close="modal = null">
        <form v-if="['teste', 'questao', 'gerar'].includes(modal)" id="form-teste" class="row g-3" @submit.prevent="guardar">
            <template v-if="modal === 'teste'">
                <div class="col-12"><Field v-model="campos.turma_disciplina_id" :label="$t('Turma e disciplina')" :options="opcoesTd" :error="errors.turma_disciplina_id" required /></div>
                <div class="col-12"><Field v-model="campos.titulo" :label="$t('Título')" :error="errors.titulo" required /></div>
                <div class="col-12"><Field v-model="campos.instrucoes" type="textarea" :rows="2" :label="$t('Instruções')" :error="errors.instrucoes" /></div>
                <div class="col-md-4"><Field v-model="campos.inicio" type="datetime-local" :label="$t('Início')" :error="errors.inicio" required /></div>
                <div class="col-md-4"><Field v-model="campos.fim" type="datetime-local" :label="$t('Fim')" :error="errors.fim" required /></div>
                <div class="col-md-4"><Field v-model="campos.duracao_minutos" type="number" :label="$t('Duração (minutos)')" :error="errors.duracao_minutos" /></div>
                <div class="col-12 d-flex flex-wrap gap-3">
                    <label class="form-check"><input v-model="campos.baralhar" type="checkbox" class="form-check-input" /> <span class="form-check-label small">{{ $t('Baralhar a ordem das questões') }}</span></label>
                    <label class="form-check"><input v-model="campos.mostrar_resultado" type="checkbox" class="form-check-input" /> <span class="form-check-label small">{{ $t('Mostrar a nota ao aluno') }}</span></label>
                    <label class="form-check"><input v-model="campos.publicado" type="checkbox" class="form-check-input" /> <span class="form-check-label small">{{ $t('Publicado') }}</span></label>
                </div>
                <p v-if="errors.publicado" class="small text-danger mb-0">{{ errors.publicado }}</p>
            </template>
            <template v-else-if="modal === 'questao'">
                <div class="col-md-6"><Field v-model="campos.disciplina_id" :label="$t('Disciplina')" :options="disciplinas" :error="errors.disciplina_id" required /></div>
                <div class="col-md-3"><Field v-model="campos.classe" :label="$t('Classe')" :options="opcoesClasse()" :vazio="$t('— Todas —')" :error="errors.classe" /></div>
                <div class="col-md-3"><Field v-model="campos.cotacao" type="number" :label="$t('Cotação')" :error="errors.cotacao" required /></div>
                <div class="col-md-6"><Field v-model="campos.tipo" :label="$t('Tipo')" :options="opcoesDe(TIPOS)" :error="errors.tipo" required /></div>
                <div class="col-md-6"><Field v-model="campos.tema" :label="$t('Tema')" :error="errors.tema" /></div>
                <div class="col-12"><Field v-model="campos.enunciado" type="textarea" :rows="3" :label="$t('Enunciado')" :error="errors.enunciado" required /></div>
                <div v-if="['escolha_unica', 'escolha_multipla'].includes(campos.tipo)" class="col-12">
                    <div v-for="(opcao, i) in campos.opcoes" :key="i" class="input-group mb-2">
                        <button type="button" class="btn" :class="opcao.correcta ? 'btn-success' : 'btn-outline-secondary'" :title="$t('Correcta')" @click="marcarCorrecta(i)"><Icon name="check" :size="14" /></button>
                        <input v-model="opcao.texto" class="form-control" :placeholder="$t('Opção {n}', { n: i + 1 })" />
                        <button v-if="campos.opcoes.length > 2" type="button" class="btn btn-outline-secondary" @click="campos.opcoes.splice(i, 1)"><Icon name="trash" :size="14" /></button>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" @click="campos.opcoes.push({ texto: '', correcta: false })"><Icon name="plus" :size="14" /> {{ $t('Opção') }}</button>
                    <p v-if="errors.opcoes" class="small text-danger mb-0 mt-1">{{ errors.opcoes }}</p>
                </div>
                <div v-else-if="campos.tipo === 'verdadeiro_falso'" class="col-md-6"><Field v-model="campos.resposta" :label="$t('Resposta correcta')" :options="[{ value: 'true', label: $t('Verdadeiro') }, { value: 'false', label: $t('Falso') }]" :error="errors.resposta" required /></div>
                <div v-else-if="campos.tipo === 'resposta_curta'" class="col-12"><Field v-model="campos.resposta" :label="$t('Respostas aceites')" :hint="$t('Separe as alternativas com | (ex.: 9|nove). Maiúsculas e acentos são ignorados.')" :error="errors.resposta" required /></div>
                <p v-else class="col-12 small text-body-secondary mb-0">{{ $t('As respostas abertas são corrigidas por si nos resultados do teste.') }}</p>
                <div class="col-12"><label class="form-check"><input v-model="campos.partilhada" type="checkbox" class="form-check-input" /> <span class="form-check-label small">{{ $t('Partilhar com os professores da disciplina') }}</span></label></div>
            </template>
            <template v-else>
                <div class="col-md-6"><Field v-model="campos.disciplina_id" :label="$t('Disciplina')" :options="disciplinas" :error="errors.disciplina_id" required /></div>
                <div class="col-md-3"><Field v-model="campos.classe" :label="$t('Classe')" :options="opcoesClasse()" :error="errors.classe" required /></div>
                <div class="col-md-3"><Field v-model="campos.quantidade" type="number" :label="$t('Quantidade')" :error="errors.quantidade" required /></div>
                <div class="col-md-8"><Field v-model="campos.tema" :label="$t('Tema')" :placeholder="$t('ex.: equações do 2.º grau')" :error="errors.tema" required /></div>
                <div class="col-md-4"><Field v-model="campos.tipo" :label="$t('Tipo')" :options="opcoesDe(TIPOS)" :vazio="$t('— Vários —')" :error="errors.tipo" /></div>
                <div v-if="propostas.length" class="col-12">
                    <p class="small text-body-secondary">{{ $t('Reveja as propostas: só as marcadas são guardadas no banco.') }}</p>
                    <div v-for="(q, i) in propostas" :key="i" class="border rounded p-2 mb-2 small">
                        <label class="form-check mb-1"><input v-model="q.escolhida" type="checkbox" class="form-check-input" /> <strong>{{ rotulo(q.tipo) }}</strong>: {{ q.enunciado }}</label>
                        <ul v-if="q.opcoes" class="mb-0"><li v-for="(o, j) in q.opcoes" :key="j" :class="{ 'fw-semibold text-success': o.correcta }">{{ o.texto }}</li></ul>
                        <div v-else-if="q.resposta" class="text-success">{{ $t('Resposta') }}: {{ q.resposta }}</div>
                    </div>
                </div>
            </template>
        </form>

        <div v-else-if="modal === 'questoes'">
            <p class="small text-body-secondary">{{ $t('{n} questões escolhidas (pela ordem em que as marca).', { n: seleccao.length }) }}</p>
            <p v-if="!banco.length" class="small">{{ $t('O banco desta disciplina está vazio: crie questões no separador "Banco de questões".') }}</p>
            <label v-for="q in banco" :key="q.id" class="form-check border-bottom py-2 small">
                <input v-model="seleccao" type="checkbox" class="form-check-input" :value="q.id" />
                <span class="form-check-label">{{ q.enunciado }} <span class="text-body-secondary">({{ rotulo(q.tipo) }}, {{ q.cotacao }})</span></span>
            </label>
        </div>

        <div v-else class="table-responsive">
            <table class="table table-sm align-middle small mb-0">
                <thead><tr><th>{{ $t('Aluno') }}</th><th>{{ $t('Submetido') }}</th><th class="text-end">{{ $t('Pontos') }}</th><th class="text-end">{{ $t('Nota') }}</th><th>{{ $t('Respostas abertas') }}</th></tr></thead>
                <tbody>
                    <tr v-for="r in resultados" :key="r.id">
                        <td>{{ r.aluno?.user?.name }}</td>
                        <td>{{ r.submetida_em ? formatDataHora(r.submetida_em) : $t('Em curso') }}</td>
                        <td class="text-end">{{ r.pontos ?? '—' }} / {{ r.total ?? '—' }}</td>
                        <td class="text-end fw-semibold">{{ r.nota ?? '—' }}<span v-if="r.pendente_correcao" class="badge text-bg-warning ms-1">{{ $t('Por corrigir') }}</span></td>
                        <td>
                            <div v-for="q in abertas" :key="q.id" class="mb-1">
                                <span class="text-body-secondary">{{ q.enunciado.slice(0, 40) }}…</span> {{ r.respostas?.[q.id] || '—' }}
                                <button v-if="r.submetida_em" class="btn btn-sm btn-link p-0 ms-1" @click="corrigir(r, q)">{{ r.correccoes?.[q.id] !== undefined ? $t('{p} pts', { p: r.correccoes[q.id] }) : $t('Corrigir') }}</button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
            <p v-if="!resultados.length" class="small text-body-secondary mb-0">{{ $t('Ainda nenhum aluno iniciou o teste.') }}</p>
            <div v-else class="border-top pt-3 mt-3 d-flex flex-wrap gap-2 align-items-end">
                <span class="small fw-medium w-100">{{ $t('Lançar as notas no DEC') }} <span v-if="alvo.lancamento_pauta" class="text-body-secondary">({{ $t('último lançamento: {tipo} {numero}, {t}.º trimestre', { tipo: alvo.lancamento_pauta.tipo, numero: alvo.lancamento_pauta.numero, t: alvo.lancamento_pauta.trimestre }) }})</span></span>
                <span class="badge text-bg-light border align-self-center">{{ $t('{n}.º trimestre', { n: lancamento.trimestre }) }}</span>
                <select v-model="lancamento.tipo" class="form-select form-select-sm" style="width: 6rem" :aria-label="$t('Tipo')"><option v-for="tp in ['ACS', 'AT']" :key="tp" :value="tp">{{ tp }}</option></select>
                <select v-model="lancamento.numero" class="form-select form-select-sm" style="width: 6rem" :aria-label="$t('Número')"><option v-for="n in [1, 2, 3, 4, 5]" :key="n" :value="n">N.º {{ n }}</option></select>
                <button type="button" class="btn btn-sm btn-primary" @click="lancarNaPauta">{{ $t('Lançar') }}</button>
                <span class="text-xs text-body-secondary w-100">{{ $t('As notas dos alunos com respostas por corrigir só são lançadas depois da correcção (pode lançar de novo).') }}</span>
            </div>
        </div>

        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = null">{{ $t('Fechar') }}</button>
            <button v-if="modal === 'gerar' && propostas.length" class="btn btn-success" @click="guardarPropostas">{{ $t('Guardar as escolhidas') }}</button>
            <button v-if="['teste', 'questao', 'gerar'].includes(modal)" class="btn btn-primary" form="form-teste" :disabled="processing"><Spinner v-if="processing" /> {{ modal === 'gerar' ? $t('Propor') : $t('Guardar') }}</button>
            <button v-if="modal === 'questoes'" class="btn btn-primary" :disabled="processing" @click="guardarQuestoes"><Spinner v-if="processing" /> {{ $t('Guardar') }}</button>
        </template>
    </Modal>
</template>
