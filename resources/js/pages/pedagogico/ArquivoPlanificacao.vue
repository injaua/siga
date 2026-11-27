<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { baixar, carregarFicheiro, parseError } from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import Spinner from '../../components/Spinner.vue';
import DadosPlanificacao from '../../components/pedagogico/DadosPlanificacao.vue';
import { usePlanificacao } from '../../composables/usePlanificacao';
import { confirmar } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { formatBytes, formatDate, formatDateTime } from '../../utils';

/**
 * Arquivo da planificação: programas de ensino, planos analíticos e planos quinzenais são
 * ficheiros Word ou PDF guardados na pasta do tipo e em subpastas. Todos pré-visualizam, imprimem,
 * descarregam e enviam; só quem gere a planificação carrega, organiza e guarda documentos
 * recebidos. A pasta aberta fica no endereço (?pasta=12).
 *
 * Cada documento depende do anterior: programa (classe e disciplina) → plano analítico (ano e
 * trimestre) → plano quinzenal (período de até duas semanas) → planos de aula.
 */
const TAMANHO_MAXIMO = 50 * 1024 * 1024;
const route = useRoute();
const router = useRouter();
const tipo = computed(() => route.meta.tipoPlanificacao);
const DESCRICOES = {
    programa: 'Programas de ensino das disciplinas, em Word ou PDF, organizados em pastas.',
    analitico: 'Planos analíticos, em Word ou PDF, organizados em pastas.',
    quinzenal: 'Planos quinzenais, em Word ou PDF, organizados em pastas.',
};

const pastaId = computed(() => (route.query.pasta ? Number(route.query.pasta) : null));
const nomeTipo = ref('');
const pastas = ref([]);
const documentos = ref([]);
const caminho = ref([]);
const podeGerir = ref(false);
const pesquisa = ref('');
// Filtros iniciais do endereço (?classe=…&disciplina_id=…), por exemplo a partir do menu de uma função.
const filtros = reactive({ classe: route.query.classe ? Number(route.query.classe) : null, disciplina_id: route.query.disciplina_id ? Number(route.query.disciplina_id) : null });
const { ambito, carregar: carregarAmbito, disciplinas, classesPermitidas } = usePlanificacao();

/** O professor elabora o plano de aula a partir de um plano quinzenal de uma disciplina e classe que lecciona. */
function podeCriarPlanoAula(documento) {
    return tipo.value === 'quinzenal' && Boolean(ambito.value?.elabora?.aula)
        && (ambito.value?.lecciona ?? []).some((par) => par.classe === documento.classe && par.disciplina_id === documento.disciplina_id);
}
const opcoesClasses = ref([]);
carregarAmbito().then(() => (opcoesClasses.value = classesPermitidas().map((c) => ({ value: c, label: t('{n}.ª classe', { n: c }) }))));
const carregando = ref(true);
const erro = ref(null);

async function buscar() {
    carregando.value = true;
    erro.value = null;
    try {
        const { data } = await api.get(`/planificacao/arquivo/${tipo.value}`, {
            params: { pasta_id: pastaId.value ?? undefined, q: pesquisa.value || undefined, classe: filtros.classe ?? undefined, disciplina_id: filtros.disciplina_id ?? undefined },
        });
        documentos.value = data.data;
        pastas.value = data.pastas;
        caminho.value = data.caminho;
        nomeTipo.value = data.tipo.label;
        podeGerir.value = data.pode_gerir;
    } catch (error) {
        erro.value = parseError(error).message;
    } finally {
        carregando.value = false;
    }
}

watch(() => [tipo.value, pastaId.value], () => {
    pesquisa.value = '';
    // O programa de ensino é só da classe: sem filtro de disciplina.
    if (tipo.value === 'programa') filtros.disciplina_id = null;
    buscar();
}, { immediate: true });

watch(() => [filtros.classe, filtros.disciplina_id], buscar);

let temporizador;
watch(pesquisa, () => {
    clearTimeout(temporizador);
    temporizador = setTimeout(buscar, 300);
});

function abrirPasta(id) {
    router.push({ query: id ? { pasta: id } : {} });
}

/** Classe, disciplina e, conforme o tipo, o ano e trimestre ou o período. */
function descreverDados(documento) {
    const partes = [documento.classe ? t('{n}.ª classe', { n: documento.classe }) : null, documento.disciplina?.nome];
    if (documento.ano_lectivo) partes.push(`${documento.ano_lectivo.ano}${documento.trimestre ? ` · ${t('{n}.º trimestre', { n: documento.trimestre })}` : ''}`);
    if (documento.data_inicio) partes.push(`${formatDate(documento.data_inicio)} – ${formatDate(documento.data_fim)}`);
    return partes.filter(Boolean).join(' · ');
}

/** Dados de dependência de um documento, para os formulários. */
function dadosDe(documento = null) {
    return {
        classe: documento?.classe ?? null, disciplina_id: documento?.disciplina_id ?? null, documento_pai_id: documento?.documento_pai_id ?? null,
        ano_lectivo_id: documento?.ano_lectivo_id ?? null, trimestre: documento?.trimestre ?? null,
        data_inicio: documento?.data_inicio ?? '', data_fim: documento?.data_fim ?? '',
    };
}

/** Só os campos do tipo (os restantes herdam-se do documento de que este depende). */
function dependencias(dados) {
    const campos = { programa: ['classe'], analitico: ['documento_pai_id', 'disciplina_id', 'ano_lectivo_id', 'trimestre'], quinzenal: ['documento_pai_id', 'data_inicio', 'data_fim'] }[tipo.value] ?? [];
    return Object.fromEntries(campos.map((campo) => [campo, dados[campo] === '' ? null : dados[campo]]));
}

function iconeFicheiro(nome = '') {
    return /\.pdf$/i.test(nome) ? 'file' : 'text';
}

/* ---------- Pastas ---------- */
const modalPasta = ref(null);
const nomePasta = ref('');
const erroPasta = ref(null);
const aGuardarPasta = ref(false);

function novaPasta() {
    modalPasta.value = {};
    nomePasta.value = '';
    erroPasta.value = null;
}

function renomearPasta(pasta) {
    modalPasta.value = pasta;
    nomePasta.value = pasta.nome;
    erroPasta.value = null;
}

async function guardarPasta() {
    aGuardarPasta.value = true;
    erroPasta.value = null;
    try {
        const corpo = { nome: nomePasta.value, pasta_pai_id: modalPasta.value.id ? modalPasta.value.pasta_pai_id : pastaId.value };
        if (modalPasta.value.id) await api.put(`/planificacao/arquivo/${tipo.value}/pastas/${modalPasta.value.id}`, corpo);
        else await api.post(`/planificacao/arquivo/${tipo.value}/pastas`, corpo);
        modalPasta.value = null;
        buscar();
    } catch (error) {
        const { message, errors } = parseError(error);
        erroPasta.value = errors.nome ?? errors.pasta_pai_id ?? message;
    } finally {
        aGuardarPasta.value = false;
    }
}

async function eliminarPasta(pasta) {
    if (await confirmar(t('Eliminar a pasta {nome}?', { nome: pasta.nome }), () => api.delete(`/planificacao/arquivo/${tipo.value}/pastas/${pasta.id}`))) buscar();
}

/* ---------- Carregar ficheiros (em partes de 1 MB, até 50 MB cada) ---------- */
const modalCarregar = ref(false);
const ficheiros = ref([]);
const tituloUnico = ref('');
const progressos = ref({});
const aCarregar = ref(false);
const dadosCarregar = ref(dadosDe());
const errosCarregar = ref({});

function abrirCarregar() {
    ficheiros.value = [];
    tituloUnico.value = '';
    progressos.value = {};
    dadosCarregar.value = { ...dadosDe(), classe: filtros.classe, disciplina_id: tipo.value === 'analitico' ? filtros.disciplina_id : null };
    errosCarregar.value = {};
    modalCarregar.value = true;
}

function escolher(evento) {
    const escolhidos = [...evento.target.files];
    const invalidos = escolhidos.filter((f) => f.size > TAMANHO_MAXIMO || !/\.(pdf|docx?|odt)$/i.test(f.name));
    if (invalidos.length) notify(t('Só ficheiros Word ou PDF até 50 MB: {nomes}', { nomes: invalidos.map((f) => f.name).join(', ') }), 'error');
    ficheiros.value = escolhidos.filter((f) => !invalidos.includes(f)).slice(0, 20);
}

async function carregar() {
    aCarregar.value = true;
    errosCarregar.value = {};
    let enviados = 0;
    try {
        for (const ficheiro of ficheiros.value) {
            const corpo = {
                ficheiro_carregamento: await carregarFicheiro(ficheiro, (fraccao) => (progressos.value = { ...progressos.value, [ficheiro.name]: fraccao })),
                titulo: ficheiros.value.length === 1 && tituloUnico.value ? tituloUnico.value : undefined,
                pasta_id: pastaId.value ?? undefined,
                ...dependencias(dadosCarregar.value),
            };
            await api.post(`/planificacao/arquivo/${tipo.value}`, corpo);
            enviados++;
        }
        notify(t('{n} ficheiro(s) carregado(s).', { n: enviados }));
        modalCarregar.value = false;
    } catch (error) {
        const { message, errors } = parseError(error);
        errosCarregar.value = errors;
        notify(errors.ficheiro ?? (Object.keys(errors).length ? t('Verifique os campos assinalados.') : message), 'error');
        ficheiros.value = ficheiros.value.slice(enviados);
    } finally {
        aCarregar.value = false;
        if (enviados) buscar();
    }
}

/* ---------- Pré-visualizar e imprimir ---------- */
const previsto = ref(null);
const urlPdf = ref(null);
const htmlPrevisto = ref(null);
const aPrever = ref(false);
const quadro = ref(null);

function libertarPdf() {
    if (urlPdf.value) URL.revokeObjectURL(urlPdf.value);
    urlPdf.value = null;
}
onBeforeUnmount(libertarPdf);

async function preVisualizar(documento) {
    previsto.value = documento;
    libertarPdf();
    htmlPrevisto.value = null;
    aPrever.value = true;
    try {
        const resposta = await api.get(`/planificacao/arquivo/documentos/${documento.id}/pre-visualizacao`, { responseType: 'blob' });
        if (resposta.data.type === 'application/pdf') {
            urlPdf.value = URL.createObjectURL(resposta.data);
        } else {
            const html = JSON.parse(await resposta.data.text()).data.html;
            htmlPrevisto.value = `<!doctype html><html><head><meta charset="utf-8"><title>${documento.titulo.replace(/</g, '&lt;')}</title>`
                + '<style>body{font-family:system-ui,sans-serif;font-size:12pt;margin:1.5cm;color:#111}table{border-collapse:collapse;width:100%;margin:.5rem 0}td{border:1px solid #888;padding:4px 6px;vertical-align:top}pre{white-space:pre-wrap}</style>'
                + `</head><body>${html}</body></html>`;
        }
    } catch (error) {
        notify(parseError(error).message, 'error');
        previsto.value = null;
    } finally {
        aPrever.value = false;
    }
}

function fecharPrevisualizacao() {
    previsto.value = null;
    libertarPdf();
    htmlPrevisto.value = null;
}

function imprimir() {
    const janela = quadro.value?.contentWindow;
    if (!janela) return;
    janela.focus();
    janela.print();
}

async function descarregar(documento) {
    try {
        await baixar(`/planificacao/arquivo/documentos/${documento.id}/ficheiro`, documento.nome_original);
    } catch (error) {
        notify(parseError(error).message, 'error');
    }
}

/* ---------- Enviar (caixa de Documentos) ---------- */
const podeEnviar = computed(() => auth.pode('documentos_partilhados.usar', 'documentos_partilhados.gerir'));
const modalEnviar = ref(null);
const envio = reactive({ perfis: [], utilizadores: [], mensagem: '' });
const destinatarios = ref({ perfis: [], utilizadores: [] });
const erroEnvio = ref(null);
const aEnviar = ref(false);

async function carregarDestinatarios(q = '') {
    destinatarios.value = (await api.get('/documentos/destinatarios', { params: { q } })).data.data;
}

function alternar(lista, id) {
    const indice = lista.indexOf(id);
    if (indice >= 0) lista.splice(indice, 1);
    else lista.push(id);
}

async function abrirEnviar(documento) {
    modalEnviar.value = documento;
    Object.assign(envio, { perfis: [], utilizadores: [], mensagem: '' });
    erroEnvio.value = null;
    if (!destinatarios.value.perfis.length) await carregarDestinatarios();
}

async function enviar() {
    aEnviar.value = true;
    erroEnvio.value = null;
    try {
        const { data } = await api.post(`/planificacao/arquivo/documentos/${modalEnviar.value.id}/enviar`, envio);
        notify(t('Documento enviado a {n} pessoa(s).', { n: data.data.enviados }));
        modalEnviar.value = null;
    } catch (error) {
        const { message, errors } = parseError(error);
        erroEnvio.value = Object.values(errors)[0] ?? message;
    } finally {
        aEnviar.value = false;
    }
}

/* ---------- Mover e renomear ---------- */
const modalMover = ref(null);
const todasPastas = ref([]);
const destinoMover = ref(null);
const tituloEditado = ref('');
const dadosEditados = ref(dadosDe());
const errosEditar = ref({});

async function abrirMover(documento) {
    modalMover.value = documento;
    destinoMover.value = documento.pasta_id ?? null;
    tituloEditado.value = documento.titulo;
    dadosEditados.value = dadosDe(documento);
    errosEditar.value = {};
    todasPastas.value = (await api.get(`/planificacao/arquivo/${tipo.value}/pastas`)).data.data;
}

/** Árvore das pastas do tipo, com o nível de cada uma (para indentar). */
const arvorePastas = computed(() => {
    const lista = [];
    const percorrer = (pai, nivel) => todasPastas.value.filter((p) => (p.pasta_pai_id ?? null) === pai).forEach((pasta) => {
        lista.push({ ...pasta, nivel });
        if (nivel < 10) percorrer(pasta.id, nivel + 1);
    });
    percorrer(null, 0);
    return lista;
});

async function guardarMover() {
    try {
        await api.put(`/planificacao/arquivo/documentos/${modalMover.value.id}`, { titulo: tituloEditado.value, pasta_id: destinoMover.value, ...dependencias(dadosEditados.value) });
        notify(t('Alterações guardadas.'));
        modalMover.value = null;
        buscar();
    } catch (error) {
        const { message, errors } = parseError(error);
        errosEditar.value = errors;
        notify(errors.documento ?? (Object.keys(errors).length ? t('Verifique os campos assinalados.') : message), 'error');
    }
}

async function eliminar(documento) {
    if (await confirmar(t('Eliminar o documento {titulo}?', { titulo: documento.titulo }), () => api.delete(`/planificacao/arquivo/documentos/${documento.id}`))) buscar();
}

/* ---------- Guardar aqui um documento recebido ---------- */
const modalRecebidos = ref(false);
const recebidos = ref([]);
const aCarregarRecebidos = ref(false);
const aGuardarRecebido = ref(null);
const dadosRecebido = ref(dadosDe());
const errosRecebido = ref({});

async function abrirRecebidos() {
    modalRecebidos.value = true;
    dadosRecebido.value = dadosDe();
    errosRecebido.value = {};
    aCarregarRecebidos.value = true;
    try {
        recebidos.value = (await api.get('/documentos/caixa/recebidos', { params: { per_page: 50 } })).data.data
            .filter((item) => /\.(pdf|docx?|odt)$/i.test(item.documento?.nome_original ?? ''));
    } finally {
        aCarregarRecebidos.value = false;
    }
}

async function guardarRecebido(item) {
    aGuardarRecebido.value = item.id;
    try {
        await api.post(`/planificacao/arquivo/${tipo.value}/recebidos/${item.id}`, { pasta_id: pastaId.value ?? undefined, ...dependencias(dadosRecebido.value) });
        notify(t('Documento guardado nesta pasta.'));
        modalRecebidos.value = false;
        buscar();
    } catch (error) {
        const { message, errors } = parseError(error);
        errosRecebido.value = errors;
        notify(Object.keys(errors).length ? t('Verifique os campos assinalados.') : message, 'error');
    } finally {
        aGuardarRecebido.value = null;
    }
}
</script>

<template>
    <PageHeader :title="nomeTipo || $t('Planificação')" :subtitle="$t(DESCRICOES[tipo] ?? '')">
        <template v-if="podeGerir">
            <button class="btn btn-outline-secondary" @click="novaPasta"><Icon name="plus" :size="16" /> {{ $t('Nova pasta') }}</button>
            <button v-if="podeEnviar" class="btn btn-outline-secondary" @click="abrirRecebidos"><Icon name="mail" :size="16" /> {{ $t('Guardar um recebido') }}</button>
            <button class="btn btn-primary" @click="abrirCarregar"><Icon name="upload" :size="16" /> {{ $t('Carregar ficheiros') }}</button>
        </template>
    </PageHeader>

    <div v-if="!podeGerir && !carregando" class="alert alert-light border small d-flex gap-2 align-items-center">
        <Icon name="info" :size="16" /> {{ $t('Pode consultar, pré-visualizar, imprimir e enviar estes documentos. O carregamento cabe à direcção pedagógica, aos delegados e aos coordenadores.') }}
    </div>

    <div class="card">
        <div class="card-header bg-surface d-flex flex-wrap align-items-center gap-2 py-3">
            <nav class="flex-grow-1 min-w-0" :aria-label="$t('Pasta actual')">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item">
                        <a v-if="pastaId" href="#" class="text-decoration-none" @click.prevent="abrirPasta(null)"><Icon name="home" :size="14" /> {{ nomeTipo }}</a>
                        <span v-else><Icon name="home" :size="14" /> {{ nomeTipo }}</span>
                    </li>
                    <li v-for="(parte, i) in caminho" :key="parte.id" class="breadcrumb-item" :class="{ active: i === caminho.length - 1 }">
                        <a v-if="i < caminho.length - 1" href="#" class="text-decoration-none" @click.prevent="abrirPasta(parte.id)">{{ parte.nome }}</a>
                        <span v-else>{{ parte.nome }}</span>
                    </li>
                </ol>
            </nav>
            <select v-model="filtros.classe" class="form-select" style="max-width: 10rem" :aria-label="$t('Classe')">
                <option :value="null">{{ $t('Todas as classes') }}</option>
                <option v-for="c in opcoesClasses" :key="c.value" :value="c.value">{{ c.label }}</option>
            </select>
            <select v-if="tipo !== 'programa'" v-model="filtros.disciplina_id" class="form-select" style="max-width: 12rem" :aria-label="$t('Disciplina')">
                <option :value="null">{{ $t('Todas as disciplinas') }}</option>
                <option v-for="d in disciplinas" :key="d.value" :value="d.value">{{ d.label }}</option>
            </select>
            <input v-model="pesquisa" type="search" class="form-control" style="max-width: 16rem" :placeholder="$t('Pesquisar…')" :aria-label="$t('Pesquisar…')" />
        </div>

        <div v-if="erro" class="alert alert-danger d-flex align-items-center gap-2 m-3 mb-0" role="alert">
            <Icon name="alert" :size="18" /> <span class="flex-grow-1">{{ erro }}</span>
            <button type="button" class="btn btn-sm btn-outline-danger" @click="buscar">{{ $t('Tentar de novo') }}</button>
        </div>
        <Loading v-if="carregando" />
        <template v-else>
            <EmptyState v-if="!pastas.length && !documentos.length" :message="pesquisa ? $t('Nenhum registo encontrado.') : podeGerir ? $t('Esta pasta está vazia. Carregue ficheiros ou crie uma pasta.') : $t('Esta pasta está vazia.')" />
            <div v-else class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ $t('Nome') }}</th>
                            <th>{{ tipo === 'programa' ? $t('Classe') : $t('Classe e disciplina') }}</th>
                            <th>{{ $t('Carregado por') }}</th>
                            <th>{{ $t('Tamanho') }}</th>
                            <th>{{ $t('Data') }}</th>
                            <th class="text-end">{{ $t('Acções') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="pasta in pastas" :key="`p${pasta.id}`">
                            <td style="min-width: 14rem">
                                <a href="#" class="d-flex align-items-center gap-2 fw-medium text-decoration-none" @click.prevent="abrirPasta(pasta.id)">
                                    <span class="icon-circle bg-warning-subtle text-warning-emphasis" style="width: 2rem; height: 2rem"><Icon name="file" :size="15" /></span>
                                    {{ pasta.nome }}
                                </a>
                            </td>
                            <td class="small text-body-secondary">{{ $t('Pasta') }}</td>
                            <td />
                            <td class="small text-body-secondary">{{ $t('{n} itens', { n: pasta.documentos_count + pasta.subpastas_count }) }}</td>
                            <td class="small text-nowrap">{{ formatDateTime(pasta.updated_at?.replace('T', ' ').slice(0, 16)) }}</td>
                            <td class="text-end text-nowrap">
                                <template v-if="podeGerir">
                                    <button class="btn btn-sm btn-light" :title="$t('Renomear')" :aria-label="$t('Renomear')" @click="renomearPasta(pasta)"><Icon name="edit" :size="15" /></button>
                                    <button class="btn btn-sm btn-light text-danger ms-1" :title="$t('Eliminar')" :aria-label="$t('Eliminar')" @click="eliminarPasta(pasta)"><Icon name="trash" :size="15" /></button>
                                </template>
                            </td>
                        </tr>
                        <tr v-for="documento in documentos" :key="documento.id">
                            <td style="min-width: 14rem">
                                <a href="#" class="d-flex align-items-center gap-2 text-decoration-none text-body" @click.prevent="preVisualizar(documento)">
                                    <span class="icon-circle bg-primary-subtle text-primary" style="width: 2rem; height: 2rem"><Icon :name="iconeFicheiro(documento.nome_original)" :size="15" /></span>
                                    <span class="min-w-0">
                                        <span class="d-block fw-medium text-break">{{ documento.titulo }}</span>
                                        <span class="d-block text-xs text-body-secondary text-break">{{ documento.nome_original }}</span>
                                        <span v-if="documento.pai" class="d-block text-xs text-body-secondary text-break"><Icon name="link" :size="11" /> {{ documento.pai.titulo }}</span>
                                    </span>
                                </a>
                            </td>
                            <td class="small">
                                {{ descreverDados(documento) || '—' }}
                                <span v-if="documento.filhos_count || documento.planos_aula_count" class="d-block text-xs text-body-secondary">
                                    {{ $t('{n} documento(s) dependem deste', { n: documento.filhos_count + documento.planos_aula_count }) }}
                                </span>
                            </td>
                            <td class="small">{{ documento.autor?.name ?? '—' }}</td>
                            <td class="small text-nowrap">{{ formatBytes(documento.tamanho) }}</td>
                            <td class="small text-nowrap">{{ formatDateTime(documento.created_at?.replace('T', ' ').slice(0, 16)) }}</td>
                            <td class="text-end text-nowrap">
                                <RouterLink v-if="podeCriarPlanoAula(documento)" :to="{ name: 'planificacao-nova', params: { tipo: 'aula' }, query: { quinzenal: documento.id } }" class="btn btn-sm btn-outline-primary me-1">
                                    <Icon name="plus" :size="14" /> {{ $t('Plano de aula') }}
                                </RouterLink>
                                <button class="btn btn-sm btn-light" :title="$t('Pré-visualizar e imprimir')" :aria-label="$t('Pré-visualizar e imprimir')" @click="preVisualizar(documento)"><Icon name="eye" :size="15" /></button>
                                <button class="btn btn-sm btn-light ms-1" :title="$t('Descarregar')" :aria-label="$t('Descarregar')" @click="descarregar(documento)"><Icon name="download" :size="15" /></button>
                                <button v-if="podeEnviar" class="btn btn-sm btn-light ms-1" :title="$t('Enviar')" :aria-label="$t('Enviar')" @click="abrirEnviar(documento)"><Icon name="mail" :size="15" /></button>
                                <template v-if="podeGerir">
                                    <button class="btn btn-sm btn-light ms-1" :title="$t('Editar')" :aria-label="$t('Editar')" @click="abrirMover(documento)"><Icon name="arrow" :size="15" /></button>
                                    <button class="btn btn-sm btn-light text-danger ms-1" :title="$t('Eliminar')" :aria-label="$t('Eliminar')" @click="eliminar(documento)"><Icon name="trash" :size="15" /></button>
                                </template>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </div>

    <!-- Pasta: nova ou renomear -->
    <Modal v-if="modalPasta" :title="modalPasta.id ? $t('Renomear pasta') : $t('Nova pasta')" @close="modalPasta = null">
        <form id="form-pasta-planificacao" @submit.prevent="guardarPasta">
            <Field v-model="nomePasta" :label="$t('Nome da pasta')" :error="erroPasta" required />
            <p v-if="!modalPasta.id" class="small text-body-secondary mt-2 mb-0">{{ $t('Criada em: {local}', { local: [nomeTipo, ...caminho.map((c) => c.nome)].join(' › ') }) }}</p>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modalPasta = null">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-pasta-planificacao" :disabled="aGuardarPasta || !nomePasta"><Spinner v-if="aGuardarPasta" /> {{ $t('Guardar') }}</button>
        </template>
    </Modal>

    <!-- Carregar ficheiros -->
    <Modal v-if="modalCarregar" :title="$t('Carregar ficheiros')" @close="modalCarregar = false">
        <form id="form-carregar-planificacao" class="row g-3" @submit.prevent="carregar">
            <div class="col-12">
                <label class="form-label small">{{ $t('Ficheiros Word ou PDF (até 20 de cada vez, 50 MB cada)') }}</label>
                <input type="file" class="form-control" multiple accept=".pdf,.doc,.docx,.odt" required @change="escolher" />
                <ul v-if="ficheiros.length" class="small text-body-secondary mt-2 mb-0 ps-3">
                    <li v-for="ficheiro in ficheiros" :key="ficheiro.name">
                        {{ ficheiro.name }} ({{ formatBytes(ficheiro.size) }})
                        <span v-if="progressos[ficheiro.name] !== undefined" class="ms-1">· {{ Math.round(progressos[ficheiro.name] * 100) }}%</span>
                    </li>
                </ul>
            </div>
            <div v-if="ficheiros.length <= 1" class="col-12"><Field v-model="tituloUnico" :label="$t('Título')" :hint="$t('Sem título, usa-se o nome do ficheiro.')" /></div>
            <DadosPlanificacao v-model="dadosCarregar" :tipo="tipo" :erros="errosCarregar" />
            <p class="col-12 small text-body-secondary mb-0">{{ $t('Guardados em: {local}', { local: [nomeTipo, ...caminho.map((c) => c.nome)].join(' › ') }) }}</p>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modalCarregar = false">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-carregar-planificacao" :disabled="aCarregar || !ficheiros.length"><Spinner v-if="aCarregar" /> {{ $t('Carregar') }}</button>
        </template>
    </Modal>

    <!-- Pré-visualização e impressão -->
    <Modal v-if="previsto" :title="previsto.titulo" size="xl" @close="fecharPrevisualizacao">
        <Loading v-if="aPrever" />
        <template v-else>
            <p v-if="htmlPrevisto" class="small text-body-secondary">{{ $t('Pré-visualização do texto (o servidor não converteu o Word em PDF). Para ver a formatação original, descarregue o ficheiro.') }}</p>
            <iframe v-if="urlPdf" ref="quadro" :src="urlPdf" :title="previsto.titulo" class="w-100 border rounded" style="height: 70vh" />
            <iframe v-else-if="htmlPrevisto" ref="quadro" :srcdoc="htmlPrevisto" :title="previsto.titulo" class="w-100 border rounded bg-white" style="height: 70vh" />
        </template>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="descarregar(previsto)"><Icon name="download" :size="15" /> {{ $t('Descarregar') }}</button>
            <button class="btn btn-primary" :disabled="aPrever || (!urlPdf && !htmlPrevisto)" @click="imprimir"><Icon name="print" :size="15" /> {{ $t('Imprimir') }}</button>
        </template>
    </Modal>

    <!-- Enviar -->
    <Modal v-if="modalEnviar" :title="$t('Enviar «{titulo}»', { titulo: modalEnviar.titulo })" size="lg" @close="modalEnviar = null">
        <form id="form-enviar-planificacao" class="row g-3" @submit.prevent="enviar">
            <div class="col-md-6">
                <p class="form-label small fw-medium mb-1">{{ $t('Pessoas') }}</p>
                <input type="search" class="form-control form-control-sm mb-1" :placeholder="$t('Pesquisar…')" @input="carregarDestinatarios($event.target.value)" />
                <div class="border rounded p-2 overflow-y-auto" style="max-height: 12rem">
                    <label v-for="u in destinatarios.utilizadores.filter((u) => u.id !== auth.user?.id)" :key="u.id" class="form-check small d-block">
                        <input type="checkbox" class="form-check-input" :checked="envio.utilizadores.includes(u.id)" @change="alternar(envio.utilizadores, u.id)" /> {{ u.name }}
                    </label>
                </div>
            </div>
            <div class="col-md-6">
                <p class="form-label small fw-medium mb-1">{{ $t('Ou todos os de um perfil') }}</p>
                <div class="border rounded p-2 overflow-y-auto" style="max-height: 14rem">
                    <label v-for="p in destinatarios.perfis" :key="p.id" class="form-check small d-block"><input type="checkbox" class="form-check-input" :checked="envio.perfis.includes(p.id)" @change="alternar(envio.perfis, p.id)" /> {{ p.nome }}</label>
                </div>
            </div>
            <div class="col-12"><Field v-model="envio.mensagem" type="textarea" :rows="3" :label="$t('Mensagem (opcional)')" /></div>
            <p v-if="erroEnvio" class="col-12 small text-danger mb-0" role="alert">{{ erroEnvio }}</p>
            <p class="col-12 text-xs text-body-secondary mb-0">{{ $t('Os destinatários recebem o documento em Documentos › Recebidos.') }}</p>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modalEnviar = null">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-enviar-planificacao" :disabled="aEnviar || (!envio.utilizadores.length && !envio.perfis.length)"><Spinner v-if="aEnviar" /><Icon v-else name="mail" :size="15" /> {{ $t('Enviar') }}</button>
        </template>
    </Modal>

    <!-- Renomear ou mover -->
    <Modal v-if="modalMover" :title="$t('Editar documento')" size="lg" @close="modalMover = null">
        <div class="row g-3 mb-3">
            <div class="col-12"><Field v-model="tituloEditado" :label="$t('Título')" required /></div>
            <DadosPlanificacao v-model="dadosEditados" :tipo="tipo" :erros="errosEditar" />
            <p v-if="modalMover.filhos_count || modalMover.planos_aula_count" class="col-12 small text-warning-emphasis mb-0">{{ $t('Há documentos que dependem deste: só pode mudar o título e a pasta.') }}</p>
        </div>
        <p class="form-label small fw-medium mb-1">{{ $t('Pasta') }}</p>
        <div class="border rounded p-2 overflow-y-auto" style="max-height: 16rem">
            <label class="form-check small d-flex align-items-center gap-1 mb-1">
                <input v-model="destinoMover" type="radio" :value="null" class="form-check-input mt-0" /> <Icon name="home" :size="14" /> {{ nomeTipo }}
            </label>
            <label v-for="pasta in arvorePastas" :key="pasta.id" class="form-check small d-flex align-items-center gap-1 mb-1" :style="{ paddingLeft: `${1.5 + pasta.nivel * 1.25}rem` }">
                <input v-model="destinoMover" type="radio" :value="pasta.id" class="form-check-input mt-0" /> <Icon name="file" :size="14" class="text-warning-emphasis" /> {{ pasta.nome }}
            </label>
        </div>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modalMover = null">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" :disabled="!tituloEditado" @click="guardarMover">{{ $t('Guardar') }}</button>
        </template>
    </Modal>

    <!-- Guardar um documento recebido nesta pasta -->
    <Modal v-if="modalRecebidos" :title="$t('Guardar um recebido')" size="lg" @close="modalRecebidos = false">
        <p class="small text-body-secondary">{{ $t('Documentos Word ou PDF que recebeu (Documentos › Recebidos). O escolhido é copiado para: {local}', { local: [nomeTipo, ...caminho.map((c) => c.nome)].join(' › ') }) }}</p>
        <div class="row g-3 mb-3"><DadosPlanificacao v-model="dadosRecebido" :tipo="tipo" :erros="errosRecebido" /></div>
        <Loading v-if="aCarregarRecebidos" />
        <EmptyState v-else-if="!recebidos.length" :message="$t('Não tem documentos Word ou PDF recebidos.')" />
        <ul v-else class="list-group">
            <li v-for="item in recebidos" :key="item.id" class="list-group-item d-flex flex-wrap align-items-center gap-2">
                <div class="flex-grow-1 min-w-0">
                    <p class="fw-medium mb-0 text-break">{{ item.documento.titulo }}</p>
                    <p class="text-xs text-body-secondary mb-0">{{ item.documento.nome_original }} · {{ $t('de {nome}', { nome: item.remetente?.name ?? '—' }) }} · {{ formatDateTime(item.created_at?.replace('T', ' ').slice(0, 16)) }}</p>
                </div>
                <button class="btn btn-sm btn-primary" :disabled="aGuardarRecebido !== null" @click="guardarRecebido(item)"><Spinner v-if="aGuardarRecebido === item.id" /> {{ $t('Guardar aqui') }}</button>
            </li>
        </ul>
    </Modal>
</template>
