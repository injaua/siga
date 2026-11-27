<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { carregarFicheiro, parseError } from '../../api';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import PageHeader from '../../components/PageHeader.vue';
import Spinner from '../../components/Spinner.vue';
import { tipoPlanificacao, usePlanificacao } from '../../composables/usePlanificacao';
import { rotuloClasse } from '../../ensino';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { formatDate } from '../../utils';

/**
 * Elaborar ou editar um documento de planificação, de duas formas: carregar um ficheiro Word ou
 * PDF (o texto e a tabela são lidos e preenchem o formulário, para rever) ou preencher o
 * formulário. O ficheiro de origem fica guardado com o documento.
 */
const route = useRoute();
const router = useRouter();
const { ambito, carregar: carregarAmbito, anos, classesPermitidas, disciplinasPermitidas, colunas, camposExtra } = usePlanificacao();

const id = computed(() => route.params.id ?? null);
const tipo = ref(route.params.tipo ?? null);
const definicao = computed(() => tipoPlanificacao(tipo.value));
const carregado = ref(false);
const modo = ref(null);
const lendo = ref(false);
const aGuardar = ref(false);
const erros = ref({});
const ficheiro = ref(null);
const ficheiroGuardado = ref(null);
const textoIntegral = ref('');
const pais = ref([]);
const erroCarregar = ref(null);
/** Envio do ficheiro em partes: identificador do carregamento e fracção enviada (0–1). */
const carregamento = ref(null);
const progresso = ref(null);
const TAMANHO_MAXIMO = 20 * 1024 * 1024;

const doc = reactive({
    titulo: '', classe: null, disciplina_id: null, ano_lectivo_id: null, trimestre: null, data_inicio: '', data_fim: '', plano_pai_id: null, documento_quinzenal_id: null,
    data: '', hora_inicio: '', duracao: 45, turma_ids: [], cabecalho: '', texto: '', campos: {}, linhas: [],
});

const aula = computed(() => tipo.value === 'aula');
const comTrimestre = computed(() => ['analitico', 'quinzenal'].includes(tipo.value));
const tipoPai = computed(() => ({ analitico: 'programa', quinzenal: 'analitico', aula: 'quinzenal' })[tipo.value] ?? null);
const colunasTabela = computed(() => colunas(tipo.value));
const camposAula = computed(() => camposExtra(tipo.value));
const trimestres = computed(() => [1, 2, 3].map((n) => ({ value: n, label: t('{n}.º trimestre', { n }) })));
const opcoesClasses = computed(() => classesPermitidas().map((c) => ({ value: c, label: rotuloClasse(c) })));
const opcoesDisciplinas = computed(() => disciplinasPermitidas(doc.classe));

/** Plano de aula: pares classe/disciplina que o professor lecciona, e as turmas de cada par. */
const parAula = ref(null);
const paresAula = computed(() => {
    const vistos = new Map();
    for (const item of ambito.value?.turmas_leccionadas ?? []) {
        const chave = `${item.classe}-${item.disciplina_id}`;
        if (!vistos.has(chave)) {
            const disciplina = ambito.value.disciplinas.find((d) => d.id === item.disciplina_id)?.nome ?? '';
            vistos.set(chave, { value: chave, label: `${disciplina} · ${rotuloClasse(item.classe)}`, classe: item.classe, disciplina_id: item.disciplina_id });
        }
    }
    return [...vistos.values()];
});
const turmasDoPar = computed(() => {
    const par = paresAula.value.find((p) => p.value === parAula.value);
    return par ? (ambito.value?.turmas_leccionadas ?? []).filter((item) => item.classe === par.classe && item.disciplina_id === par.disciplina_id) : [];
});
const paiEscolhido = computed(() => pais.value.find((p) => p.id === doc.plano_pai_id) ?? null);

/** Plano de aula: o plano quinzenal (ficheiro do arquivo) de que depende, da disciplina e classe escolhidas. */
const quinzenais = ref([]);
const quinzenalEscolhido = computed(() => quinzenais.value.find((q) => q.id === doc.documento_quinzenal_id) ?? null);
const opcoesQuinzenais = computed(() => quinzenais.value.map((q) => ({ value: q.id, label: `${q.titulo} (${formatDate(q.data_inicio)} – ${formatDate(q.data_fim)})` })));

async function carregarQuinzenais() {
    const par = paresAula.value.find((p) => p.value === parAula.value);
    if (!par) {
        quinzenais.value = [];
        return;
    }
    quinzenais.value = (await api.get('/planificacao/arquivo/quinzenal/documentos', { params: { classe: par.classe, disciplina_id: par.disciplina_id } })).data.data;
    if (doc.documento_quinzenal_id && !quinzenalEscolhido.value) doc.documento_quinzenal_id = null;
    // Sem escolha, o plano quinzenal cujo período inclui o dia da aula (ou o único que há).
    if (!doc.documento_quinzenal_id) {
        doc.documento_quinzenal_id = (doc.data ? quinzenais.value.find((q) => q.data_inicio <= doc.data && q.data_fim >= doc.data) : null)?.id
            ?? (quinzenais.value.length === 1 ? quinzenais.value[0].id : null);
    }
}

watch(() => doc.documento_quinzenal_id, () => {
    const q = quinzenalEscolhido.value;
    if (q && (!doc.data || doc.data < q.data_inicio || doc.data > q.data_fim)) doc.data = q.data_inicio;
});

const etiquetaTexto = computed(() => ({
    programa: t('Texto do programa (introdução, objectivos gerais, orientações metodológicas, avaliação…)'),
    analitico: t('Notas e orientações (opcional)'),
    quinzenal: t('Notas e orientações (opcional)'),
    aula: t('Observações (opcional)'),
})[tipo.value]);

function linhaVazia() {
    return Object.fromEntries(colunasTabela.value.map((coluna) => [coluna.chave, '']));
}

function preencher(dados) {
    Object.assign(doc, {
        titulo: dados.titulo ?? '', classe: dados.classe ?? null, disciplina_id: dados.disciplina_id ?? null, ano_lectivo_id: dados.ano_lectivo_id ?? null,
        trimestre: dados.trimestre ?? null, data_inicio: dados.data_inicio ?? '', data_fim: dados.data_fim ?? '', plano_pai_id: dados.plano_pai_id ?? null,
        documento_quinzenal_id: dados.documento_quinzenal_id ?? null,
        data: dados.data ?? '', hora_inicio: dados.hora_inicio ?? '', duracao: dados.duracao ?? 45, turma_ids: (dados.turmas ?? []).map((turma) => turma.id),
        cabecalho: (dados.cabecalho ?? []).join('\n'), texto: dados.texto ?? '', campos: { ...(dados.campos ?? {}) },
        linhas: (dados.linhas ?? []).map((linha) => ({ ...linhaVazia(), ...linha })),
    });
}

async function iniciar() {
    erroCarregar.value = null;
    try {
        await montar();
        carregado.value = true;
    } catch (error) {
        erroCarregar.value = parseError(error).message;
    }
}

onMounted(iniciar);

async function montar() {
    await carregarAmbito();
    if (id.value) {
        const { data } = await api.get(`/planificacoes/${id.value}`);
        tipo.value = data.data.tipo;
        preencher(data.data);
        ficheiroGuardado.value = data.data.ficheiro_nome;
        if (aula.value) parAula.value = `${data.data.classe}-${data.data.disciplina_id}`;
        modo.value = 'formulario';
    } else {
        const anoActivo = anos.value.find((a) => a.activo)?.value ?? null;
        preencher({ cabecalho: ambito.value.cabecalho_padrao, ano_lectivo_id: comTrimestre.value ? anoActivo : null, linhas: [linhaVazia()] });
        if (paresAula.value.length === 1) parAula.value = paresAula.value[0].value;
        // Vindo do arquivo ("Plano de aula" num plano quinzenal): fica ligado a esse plano.
        if (aula.value && route.query.quinzenal) {
            const quinzenal = (await api.get('/planificacao/arquivo/quinzenal/documentos')).data.data.find((q) => q.id === Number(route.query.quinzenal));
            if (quinzenal) {
                parAula.value = `${quinzenal.classe}-${quinzenal.disciplina_id}`;
                doc.documento_quinzenal_id = quinzenal.id;
                doc.data = quinzenal.data_inicio;
            }
        }
        // Vindo de um documento (ex.: "Plano quinzenal" a partir do plano analítico): herda os seus dados.
        if (route.query.pai) {
            const pai = (await api.get(`/planificacoes/${route.query.pai}`)).data.data;
            Object.assign(doc, { classe: pai.classe, disciplina_id: pai.disciplina_id, trimestre: pai.trimestre ?? doc.trimestre,
                ano_lectivo_id: pai.ano_lectivo_id ?? doc.ano_lectivo_id, plano_pai_id: pai.id, cabecalho: pai.cabecalho.join('\n') || doc.cabecalho });
            if (aula.value) {
                parAula.value = `${pai.classe}-${pai.disciplina_id}`;
                doc.data = pai.data_inicio;
            }
        }
    }
}

// Plano quinzenal: o período de duas semanas começa na data de início.
watch(() => doc.data_inicio, (inicio) => {
    if (tipo.value !== 'quinzenal' || !inicio) return;
    const fim = new Date(`${inicio}T00:00:00`);
    fim.setDate(fim.getDate() + 11);
    if (!doc.data_fim || doc.data_fim < inicio || (new Date(`${doc.data_fim}T00:00:00`) - new Date(`${inicio}T00:00:00`)) / 86400000 > 13) doc.data_fim = fim.toISOString().slice(0, 10);
});

/** Documentos a que este se pode subordinar (mesma classe, disciplina e, no quinzenal, trimestre). */
async function carregarPais() {
    const par = paresAula.value.find((p) => p.value === parAula.value);
    const classe = aula.value ? par?.classe : doc.classe;
    const disciplina = aula.value ? par?.disciplina_id : doc.disciplina_id;
    if (!tipoPai.value || !classe || !disciplina) {
        pais.value = [];
        return;
    }
    const params = { tipo: tipoPai.value, classe, disciplina_id: disciplina, trimestre: tipo.value === 'quinzenal' ? doc.trimestre || undefined : undefined };
    pais.value = (await api.get('/planificacoes', { params })).data.data;
    if (doc.plano_pai_id && !pais.value.some((p) => p.id === doc.plano_pai_id)) doc.plano_pai_id = null;
    if (aula.value && !doc.plano_pai_id && doc.data) doc.plano_pai_id = pais.value.find((p) => p.data_inicio <= doc.data && p.data_fim >= doc.data)?.id ?? null;
}
watch(() => [doc.classe, doc.disciplina_id, doc.trimestre, parAula.value, carregado.value], () => carregado.value && (aula.value ? carregarQuinzenais() : carregarPais()));
watch(parAula, (novo, antigo) => {
    if (antigo !== undefined && antigo !== null) doc.turma_ids = [];
    if (turmasDoPar.value.length === 1) doc.turma_ids = [turmasDoPar.value[0].turma_id];
});

async function lerFicheiro(event) {
    const escolhido = event.target.files?.[0];
    event.target.value = '';
    if (!escolhido) return;
    if (escolhido.size > TAMANHO_MAXIMO) {
        notify(t('O ficheiro tem {mb} MB; o máximo é 20 MB.', { mb: (escolhido.size / 1048576).toFixed(1) }), 'error');
        return;
    }
    ficheiro.value = escolhido;
    lendo.value = true;
    progresso.value = 0;
    erros.value = {};
    try {
        // Enviado em partes de 1 MB: um programa de ensino em PDF passa facilmente o limite do servidor.
        carregamento.value = await carregarFicheiro(escolhido, (fraccao) => (progresso.value = fraccao));
        const { data } = await api.post('/planificacoes/extrair', { tipo: tipo.value, ficheiro_carregamento: carregamento.value });
        const lido = data.data;
        const sugestoes = lido.sugestoes ?? {};
        textoIntegral.value = lido.texto_integral;
        if (lido.cabecalho.length) doc.cabecalho = lido.cabecalho.join('\n');
        doc.texto = lido.texto || doc.texto;
        doc.linhas = lido.linhas.length ? lido.linhas.map((linha) => ({ ...linhaVazia(), ...linha })) : doc.linhas;
        doc.campos = { ...doc.campos, ...lido.campos };
        if (sugestoes.classe && classesPermitidas().includes(sugestoes.classe)) doc.classe = sugestoes.classe;
        if (sugestoes.disciplina_id) doc.disciplina_id = sugestoes.disciplina_id;
        if (sugestoes.trimestre && comTrimestre.value) doc.trimestre = sugestoes.trimestre;
        if (sugestoes.ano) doc.ano_lectivo_id = anos.value.find((a) => a.label.startsWith(String(sugestoes.ano)))?.value ?? doc.ano_lectivo_id;
        if (aula.value) {
            if (sugestoes.data) doc.data = sugestoes.data;
            if (sugestoes.hora_inicio) doc.hora_inicio = sugestoes.hora_inicio;
            if (sugestoes.duracao) doc.duracao = sugestoes.duracao;
        }
        modo.value = 'formulario';
        notify(lido.linhas.length
            ? t('Ficheiro lido: {n} linhas da tabela. Reveja os dados antes de guardar.', { n: lido.linhas.length })
            : t('Ficheiro lido. Não foi reconhecida uma tabela: preencha-a a partir do texto extraído.'), lido.linhas.length ? 'success' : 'info');
    } catch (error) {
        const { message, errors } = parseError(error);
        notify(errors.ficheiro ?? errors.tamanho ?? errors.parte ?? message, 'error');
        ficheiro.value = null;
        carregamento.value = null;
    } finally {
        lendo.value = false;
        progresso.value = null;
    }
}

function moverLinha(indice, passo) {
    const destino = indice + passo;
    if (destino < 0 || destino >= doc.linhas.length) return;
    const [linha] = doc.linhas.splice(indice, 1);
    doc.linhas.splice(destino, 0, linha);
}

async function guardar() {
    aGuardar.value = true;
    erros.value = {};
    const par = paresAula.value.find((p) => p.value === parAula.value);
    const dados = {
        tipo: tipo.value, titulo: doc.titulo || null,
        classe: aula.value ? par?.classe : doc.classe, disciplina_id: aula.value ? par?.disciplina_id : doc.disciplina_id,
        ano_lectivo_id: comTrimestre.value ? doc.ano_lectivo_id : null, trimestre: comTrimestre.value ? doc.trimestre : null,
        data_inicio: tipo.value === 'quinzenal' ? doc.data_inicio : null, data_fim: tipo.value === 'quinzenal' ? doc.data_fim : null,
        plano_pai_id: aula.value ? null : doc.plano_pai_id, documento_quinzenal_id: aula.value ? doc.documento_quinzenal_id : null, data: aula.value ? doc.data : null, hora_inicio: aula.value ? doc.hora_inicio : null,
        duracao: aula.value ? Number(doc.duracao) : null, turma_ids: aula.value ? doc.turma_ids : null,
        cabecalho: doc.cabecalho.split('\n'), texto: doc.texto || null, campos: aula.value ? doc.campos : null, linhas: doc.linhas,
    };
    const corpo = new FormData();
    corpo.append('dados', JSON.stringify(dados));
    if (carregamento.value) corpo.append('ficheiro_carregamento', carregamento.value);
    if (id.value) corpo.append('_method', 'PUT');
    try {
        const { data } = await api.post(id.value ? `/planificacoes/${id.value}` : '/planificacoes', corpo);
        notify(t('Documento guardado.'));
        router.push({ name: 'planificacao', params: { id: data.data.id } });
    } catch (error) {
        const { message, errors } = parseError(error);
        erros.value = errors;
        notify(Object.keys(errors).length ? Object.values(errors)[0] : message, 'error');
    } finally {
        aGuardar.value = false;
    }
}
</script>

<template>
    <div v-if="erroCarregar" class="alert alert-danger d-flex flex-wrap align-items-center gap-2" role="alert">
        <Icon name="alert" :size="18" /> <span class="flex-grow-1">{{ erroCarregar }}</span>
        <button type="button" class="btn btn-sm btn-outline-danger" @click="iniciar">{{ $t('Tentar de novo') }}</button>
    </div>
    <Loading v-else-if="!carregado" />
    <template v-else>
        <PageHeader :title="id ? $t('Editar {documento}', { documento: $t(definicao.label).toLowerCase() }) : $t('Novo {documento}', { documento: $t(definicao.label).toLowerCase() })" :subtitle="$t(definicao.descricao)">
            <template #breadcrumb>
                <RouterLink :to="{ name: definicao.rota }" class="small text-decoration-none"><Icon name="back" :size="14" /> {{ $t(definicao.plural) }}</RouterLink>
            </template>
        </PageHeader>

        <!-- Escolha da forma de elaborar -->
        <div v-if="!modo" class="row g-3">
            <div class="col-md-6">
                <label class="card card-body h-100 cursor-pointer border-dashed" :class="{ 'opacity-50': lendo }">
                    <div class="d-flex align-items-center gap-3">
                        <span class="icon-circle bg-primary-subtle text-primary"><Spinner v-if="lendo" /><Icon v-else name="upload" /></span>
                        <div class="flex-grow-1">
                            <p class="fw-semibold mb-1">{{ $t('Carregar um ficheiro Word ou PDF') }}</p>
                            <div v-if="lendo" class="progress my-2" style="height: 0.4rem" role="progressbar" :aria-valuenow="Math.round((progresso ?? 1) * 100)" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar" :style="{ width: `${Math.round((progresso ?? 1) * 100)}%` }" />
                            </div>
                            <p v-if="lendo" class="text-xs text-body-secondary mb-1">{{ progresso !== null && progresso < 1 ? $t('A enviar… {p}%', { p: Math.round(progresso * 100) }) : $t('A ler o ficheiro…') }}</p>
                            <p class="small text-body-secondary mb-0">{{ $t('O texto e a tabela são lidos e preenchem o formulário. Reveja antes de guardar; o ficheiro fica anexado.') }} {{ $t('Até 20 MB.') }}</p>
                        </div>
                    </div>
                    <input type="file" class="visually-hidden" accept=".docx,.doc,.pdf" :disabled="lendo" @change="lerFicheiro" />
                </label>
            </div>
            <div class="col-md-6">
                <button type="button" class="card card-body h-100 text-start w-100" @click="modo = 'formulario'">
                    <div class="d-flex align-items-center gap-3">
                        <span class="icon-circle bg-primary-subtle text-primary"><Icon name="edit" /></span>
                        <div>
                            <p class="fw-semibold mb-1">{{ $t('Preencher o formulário') }}</p>
                            <p class="small text-body-secondary mb-0">{{ $t('Escreva o cabeçalho, o texto e a tabela directamente no sistema.') }}</p>
                        </div>
                    </div>
                </button>
            </div>
        </div>

        <form v-else class="d-grid gap-4" @submit.prevent="guardar">
            <!-- Identificação -->
            <div class="card card-body">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <h2 class="h6 fw-semibold mb-0 flex-grow-1">{{ $t('Identificação') }}</h2>
                    <span v-if="ficheiro || ficheiroGuardado" class="badge text-bg-info"><Icon name="file" :size="12" /> {{ ficheiro?.name ?? ficheiroGuardado }}</span>
                    <label class="btn btn-sm btn-outline-secondary mb-0" :class="{ disabled: lendo }">
                        <Spinner v-if="lendo" /><Icon v-else name="upload" :size="14" />
                        <template v-if="lendo">{{ progresso !== null && progresso < 1 ? $t('A enviar… {p}%', { p: Math.round(progresso * 100) }) : $t('A ler o ficheiro…') }}</template>
                        <template v-else>{{ ficheiro || ficheiroGuardado ? $t('Substituir ficheiro') : $t('Ler de um ficheiro') }}</template>
                        <input type="file" class="visually-hidden" accept=".docx,.doc,.pdf" :disabled="lendo" @change="lerFicheiro" />
                    </label>
                </div>

                <div v-if="aula" class="row g-3">
                    <div class="col-md-6">
                        <Field v-model="parAula" :label="$t('Disciplina e classe')" :options="paresAula" :error="erros.disciplina_id" required />
                        <p v-if="!paresAula.length" class="small text-danger mt-1 mb-0">{{ $t('Não tem turmas atribuídas no ano lectivo corrente.') }}</p>
                    </div>
                    <div class="col-md-6">
                        <Field v-model="doc.documento_quinzenal_id" :label="$t('Plano quinzenal')" :options="opcoesQuinzenais" :error="erros.documento_quinzenal_id" required />
                        <p v-if="parAula && !quinzenais.length" class="small text-warning-emphasis mt-1 mb-0">{{ $t('Ainda não há plano quinzenal desta disciplina e classe no arquivo da planificação.') }}</p>
                    </div>
                    <fieldset class="col-12">
                        <legend class="form-label small fw-medium mb-1">{{ $t('Turmas em que o plano será usado') }} <span class="text-danger">*</span></legend>
                        <div class="d-flex flex-wrap gap-3">
                            <label v-for="turma in turmasDoPar" :key="turma.turma_id" class="form-check mb-0">
                                <input v-model="doc.turma_ids" type="checkbox" :value="turma.turma_id" class="form-check-input" />
                                <span class="form-check-label small">{{ turma.turma }}</span>
                            </label>
                            <span v-if="!turmasDoPar.length" class="small text-body-secondary">{{ $t('Escolha primeiro a disciplina e a classe.') }}</span>
                        </div>
                        <p v-if="erros.turma_ids" class="small text-danger mt-1 mb-0">{{ erros.turma_ids }}</p>
                    </fieldset>
                    <div class="col-sm-4">
                        <Field v-model="doc.data" type="date" :label="$t('Dia')" :error="erros.data" required />
                        <p v-if="quinzenalEscolhido" class="form-text text-xs mt-1 mb-0">{{ $t('No período {inicio} – {fim}.', { inicio: formatDate(quinzenalEscolhido.data_inicio), fim: formatDate(quinzenalEscolhido.data_fim) }) }}</p>
                    </div>
                    <div class="col-sm-4"><Field v-model="doc.hora_inicio" type="time" :label="$t('Hora')" :error="erros.hora_inicio" required /></div>
                    <div class="col-sm-4"><Field v-model="doc.duracao" type="number" :label="$t('Tempo (minutos)')" :error="erros.duracao" required /></div>
                    <div v-for="campo in camposAula" :key="campo.chave" :class="['tema', 'tipo_aula'].includes(campo.chave) ? 'col-md-6' : 'col-12'">
                        <Field v-model="doc.campos[campo.chave]" :type="['tema', 'tipo_aula'].includes(campo.chave) ? 'text' : 'textarea'" :rows="2" :label="campo.label" :error="erros[`campos.${campo.chave}`]" />
                    </div>
                </div>

                <div v-else class="row g-3">
                    <div class="col-md-4"><Field v-model="doc.classe" :label="$t('Classe')" :options="opcoesClasses" :error="erros.classe" required /></div>
                    <div class="col-md-4"><Field v-model="doc.disciplina_id" :label="$t('Disciplina')" :options="opcoesDisciplinas" :error="erros.disciplina_id" required /></div>
                    <div v-if="!opcoesDisciplinas.length" class="col-12">
                        <div class="alert alert-warning small d-flex flex-wrap align-items-center gap-2 mb-0" role="alert">
                            <Icon name="alert" :size="16" />
                            <span class="flex-grow-1">{{ ambito?.disciplinas?.length ? $t('Não tem disciplinas no seu âmbito para esta classe. Peça a atribuição da função (delegado ou coordenador) na ficha de professor.') : $t('A escola ainda não tem disciplinas registadas. Registe-as primeiro em Disciplinas.') }}</span>
                            <RouterLink v-if="!ambito?.disciplinas?.length && auth.pode('disciplinas.gerir')" :to="{ name: 'disciplinas' }" class="btn btn-sm btn-warning">{{ $t('Registar disciplinas') }}</RouterLink>
                        </div>
                    </div>
                    <template v-if="comTrimestre">
                        <div class="col-6 col-md-2"><Field v-model="doc.trimestre" :label="$t('Trimestre')" :options="trimestres" :error="erros.trimestre" required /></div>
                        <div class="col-6 col-md-2"><Field v-model="doc.ano_lectivo_id" :label="$t('Ano lectivo')" :options="anos" :error="erros.ano_lectivo_id" required /></div>
                    </template>
                    <template v-if="tipo === 'quinzenal'">
                        <div class="col-sm-6 col-md-3"><Field v-model="doc.data_inicio" type="date" :label="$t('Início do período')" :error="erros.data_inicio" required /></div>
                        <div class="col-sm-6 col-md-3"><Field v-model="doc.data_fim" type="date" :label="$t('Fim do período')" :error="erros.data_fim" :hint="$t('Até duas semanas.')" required /></div>
                    </template>
                    <div v-if="tipoPai" class="col-md-6">
                        <Field
                            v-model="doc.plano_pai_id"
                            :label="tipoPai === 'programa' ? $t('Programa de ensino (opcional)') : $t('Plano analítico (opcional)')"
                            :options="pais.map((p) => ({ value: p.id, label: p.titulo }))"
                            :vazio="$t('— Nenhum —')"
                            :error="erros.plano_pai_id"
                        />
                    </div>
                </div>
                <div class="mt-3"><Field v-model="doc.titulo" :label="$t('Título')" :placeholder="$t('Vazio = título automático (documento, disciplina, classe e período)')" :error="erros.titulo" /></div>
            </div>

            <!-- Cabeçalho e texto -->
            <div class="row g-4">
                <div class="col-lg-5">
                    <div class="card card-body h-100">
                        <h2 class="h6 fw-semibold">{{ $t('Cabeçalho') }}</h2>
                        <Field v-model="doc.cabecalho" type="textarea" :rows="6" :hint="$t('Uma linha por entrada (ex.: REPÚBLICA DE MOÇAMBIQUE). O título com a disciplina, a classe e o período é acrescentado automaticamente.')" :error="erros.cabecalho" />
                    </div>
                </div>
                <div class="col-lg-7">
                    <div class="card card-body h-100">
                        <h2 class="h6 fw-semibold">{{ etiquetaTexto }}</h2>
                        <Field v-model="doc.texto" type="textarea" :rows="tipo === 'programa' ? 14 : 6" :error="erros.texto" />
                        <details v-if="textoIntegral" class="small mt-2">
                            <summary class="text-body-secondary">{{ $t('Ver todo o texto lido do ficheiro') }}</summary>
                            <pre class="bg-body-tertiary rounded-3 p-2 mt-2 mb-0 text-wrap" style="max-height: 20rem; overflow: auto">{{ textoIntegral }}</pre>
                        </details>
                    </div>
                </div>
            </div>

            <!-- Tabela -->
            <div class="card">
                <div class="card-header bg-surface d-flex flex-wrap align-items-center gap-2 py-3">
                    <h2 class="h6 fw-semibold mb-0 flex-grow-1">{{ $t('Tabela') }} <span class="text-body-secondary fw-normal">({{ doc.linhas.length }})</span></h2>
                    <button type="button" class="btn btn-sm btn-outline-primary" @click="doc.linhas.push(linhaVazia())"><Icon name="plus" :size="14" /> {{ $t('Acrescentar linha') }}</button>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-top mb-0">
                        <thead>
                            <tr>
                                <th style="width: 2rem">#</th>
                                <th v-for="coluna in colunasTabela" :key="coluna.chave" style="min-width: 11rem">{{ coluna.label }}</th>
                                <th style="width: 6rem" />
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(linha, indice) in doc.linhas" :key="indice">
                                <td class="text-body-tertiary small pt-2">{{ indice + 1 }}</td>
                                <td v-for="coluna in colunasTabela" :key="coluna.chave">
                                    <textarea v-model="linha[coluna.chave]" class="form-control form-control-sm" rows="3" :aria-label="`${coluna.label} (${indice + 1})`" />
                                </td>
                                <td class="text-nowrap">
                                    <button type="button" class="btn btn-sm btn-light" :disabled="indice === 0" :aria-label="$t('Subir')" @click="moverLinha(indice, -1)">↑</button>
                                    <button type="button" class="btn btn-sm btn-light ms-1" :disabled="indice === doc.linhas.length - 1" :aria-label="$t('Descer')" @click="moverLinha(indice, 1)">↓</button>
                                    <button type="button" class="btn btn-sm btn-light text-danger ms-1" :aria-label="$t('Remover linha')" @click="doc.linhas.splice(indice, 1)"><Icon name="trash" :size="14" /></button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-if="!doc.linhas.length" class="small text-body-secondary px-3 py-3 mb-0">{{ $t('Sem linhas. Use "Acrescentar linha".') }}</p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-primary" :disabled="aGuardar || lendo"><Spinner v-if="aGuardar" /> {{ $t('Guardar documento') }}</button>
                <RouterLink :to="id ? { name: 'planificacao', params: { id } } : { name: definicao.rota }" class="btn btn-outline-secondary">{{ $t('Cancelar') }}</RouterLink>
            </div>
        </form>
    </template>
</template>
