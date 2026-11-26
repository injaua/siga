<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import api, { baixar, carregarFicheiro, parseError } from '../api';
import EmptyState from '../components/EmptyState.vue';
import Field from '../components/Field.vue';
import Icon from '../components/Icon.vue';
import Loading from '../components/Loading.vue';
import Modal from '../components/Modal.vue';
import PageHeader from '../components/PageHeader.vue';
import Pagination from '../components/Pagination.vue';
import Spinner from '../components/Spinner.vue';
import Tabs from '../components/Tabs.vue';
import { confirmar } from '../composables/useForm';
import { t } from '../i18n';
import { auth } from '../stores/auth';
import { notify } from '../stores/toast';
import { formatBytes, formatDateTime } from '../utils';

/**
 * Documentos: os meus (arrumados em pastas e subpastas), os partilhados comigo, os recebidos
 * (enviados por outras pessoas, com mensagem e estado de leitura) e os que enviei. Os ficheiros
 * vão em partes de 1 MB, por isso documentos grandes (até 50 MB) passam o limite do servidor.
 */
const TAMANHO_MAXIMO = 50 * 1024 * 1024;
const VISIBILIDADES = computed(() => [
    { value: 'privado', label: t('Privado (só eu)') },
    { value: 'escola', label: t('Toda a escola') },
    { value: 'seleccionados', label: t('Perfis e pessoas seleccionados') },
]);

const vista = ref('meus');
const pastaId = ref(null);
const caminho = ref([]);
const pastas = ref([]);
const itens = ref([]);
const meta = ref(null);
const pagina = ref(1);
const carregando = ref(true);
const erro = ref(null);
const pesquisa = ref('');
const porLer = ref(0);
const destinatarios = ref({ perfis: [], utilizadores: [], categorias: [] });

const abas = computed(() => [
    { value: 'meus', label: t('Os meus documentos') },
    { value: 'partilhados', label: t('Partilhados comigo') },
    { value: 'recebidos', label: t('Recebidos'), count: porLer.value || undefined },
    { value: 'enviados', label: t('Enviados') },
]);
const caixa = computed(() => ['recebidos', 'enviados'].includes(vista.value));

async function buscar() {
    carregando.value = true;
    erro.value = null;
    try {
        const params = { q: pesquisa.value || undefined, page: pagina.value };
        const { data } = caixa.value
            ? await api.get(`/documentos/caixa/${vista.value}`, { params })
            : await api.get('/documentos', { params: { ...params, vista: vista.value, pasta_id: vista.value === 'meus' ? pastaId.value ?? undefined : undefined } });
        itens.value = data.data;
        meta.value = data.meta ?? null;
        pastas.value = data.pastas ?? [];
        caminho.value = data.caminho ?? [];
        porLer.value = data.recebidos_por_ler ?? porLer.value;
        auth.documentosPorLer = porLer.value;
    } catch (error) {
        erro.value = parseError(error).message;
    } finally {
        carregando.value = false;
    }
}

async function carregarDestinatarios(q = '') {
    destinatarios.value = (await api.get('/documentos/destinatarios', { params: { q } })).data.data;
}

onMounted(() => {
    buscar();
    carregarDestinatarios();
});

watch(vista, () => {
    pagina.value = 1;
    pesquisa.value = '';
    buscar();
});
let espera = null;
watch(pesquisa, () => {
    clearTimeout(espera);
    espera = setTimeout(() => {
        pagina.value = 1;
        buscar();
    }, 300);
});

function abrirPasta(id) {
    pastaId.value = id;
    pagina.value = 1;
    pesquisa.value = '';
    buscar();
}

function mudarPagina(numero) {
    pagina.value = numero;
    buscar();
}

function partilha(documento) {
    if (documento.visibilidade !== 'seleccionados') return VISIBILIDADES.value.find((v) => v.value === documento.visibilidade)?.label;
    return [...(documento.perfis_partilha ?? []).map((p) => p.nome), ...(documento.utilizadores_partilha ?? []).map((u) => u.name)].join(', ');
}

async function descarregar(documento) {
    await baixar(`/documentos/${documento.id}/ficheiro`, documento.nome_original);
    if (vista.value === 'recebidos') buscar();
}

/* ---------- Pastas ---------- */
const modalPasta = ref(null);
const nomePasta = ref('');
const erroPasta = ref(null);
const aGuardarPasta = ref(false);

function novaPasta() {
    modalPasta.value = { id: null };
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
        if (modalPasta.value.id) await api.put(`/documentos/pastas/${modalPasta.value.id}`, corpo);
        else await api.post('/documentos/pastas', corpo);
        notify(t('Pasta guardada.'));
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
    if (await confirmar(t('Eliminar a pasta {nome}?', { nome: pasta.nome }), () => api.delete(`/documentos/pastas/${pasta.id}`))) buscar();
}

/* ---------- Carregar e editar documentos ---------- */
const modalDocumento = ref(false);
const editando = ref(null);
const ficheiros = ref([]);
const progressos = ref({});
const aGuardar = ref(false);
const errosDocumento = ref({});
const doc = reactive({ titulo: '', descricao: '', categoria: '', visibilidade: 'privado', perfis: [], utilizadores: [] });

function abrirDocumento(documento = null) {
    editando.value = documento;
    ficheiros.value = [];
    progressos.value = {};
    errosDocumento.value = {};
    Object.assign(doc, {
        titulo: documento?.titulo ?? '', descricao: documento?.descricao ?? '', categoria: documento?.categoria ?? '',
        visibilidade: documento?.visibilidade ?? 'privado',
        perfis: documento?.perfis_partilha?.map((p) => p.id) ?? [],
        utilizadores: documento?.utilizadores_partilha?.map((u) => u.id) ?? [],
    });
    modalDocumento.value = true;
}

function escolherFicheiros(event) {
    const escolhidos = [...(event.target.files ?? [])];
    const grandes = escolhidos.filter((f) => f.size > TAMANHO_MAXIMO);
    if (grandes.length) notify(t('{nome} excede 50 MB.', { nome: grandes[0].name }), 'error');
    ficheiros.value = escolhidos.filter((f) => f.size <= TAMANHO_MAXIMO).slice(0, editando.value ? 1 : 20);
    if (ficheiros.value.length === 1 && !doc.titulo) doc.titulo = ficheiros.value[0].name.replace(/\.[^.]+$/, '');
}

function alternar(lista, id) {
    lista.splice(0, lista.length, ...(lista.includes(id) ? lista.filter((x) => x !== id) : [...lista, id]));
}

async function guardarDocumento() {
    if (!editando.value && !ficheiros.value.length) {
        errosDocumento.value = { ficheiro: t('Escolha pelo menos um ficheiro.') };
        return;
    }
    aGuardar.value = true;
    errosDocumento.value = {};
    const varios = ficheiros.value.length > 1;
    try {
        for (const ficheiro of editando.value && !ficheiros.value.length ? [null] : ficheiros.value) {
            const corpo = {
                titulo: varios ? ficheiro.name.replace(/\.[^.]+$/, '') : doc.titulo,
                descricao: doc.descricao || null, categoria: doc.categoria || null, visibilidade: doc.visibilidade,
                perfis: doc.visibilidade === 'seleccionados' ? doc.perfis : [], utilizadores: doc.visibilidade === 'seleccionados' ? doc.utilizadores : [],
                ...(editando.value ? {} : { pasta_id: pastaId.value }),
            };
            if (ficheiro) corpo.ficheiro_carregamento = await carregarFicheiro(ficheiro, (fraccao) => (progressos.value = { ...progressos.value, [ficheiro.name]: fraccao }));
            await api.post(editando.value ? `/documentos/${editando.value.id}` : '/documentos', corpo);
        }
        notify(varios ? t('{n} documentos carregados.', { n: ficheiros.value.length }) : t('Documento guardado.'));
        modalDocumento.value = false;
        buscar();
    } catch (error) {
        const { message, errors } = parseError(error);
        errosDocumento.value = errors;
        notify(errors.ficheiro ?? errors.titulo ?? Object.values(errors)[0] ?? message, 'error');
    } finally {
        aGuardar.value = false;
    }
}

async function eliminar(documento) {
    if (await confirmar(t('Eliminar o documento {titulo}?', { titulo: documento.titulo }), () => api.delete(`/documentos/${documento.id}`))) buscar();
}

/* ---------- Enviar ---------- */
const modalEnviar = ref(null);
const envio = reactive({ perfis: [], utilizadores: [], mensagem: '' });
const aEnviar = ref(false);
const erroEnvio = ref(null);

function abrirEnviar(documento) {
    modalEnviar.value = documento;
    Object.assign(envio, { perfis: [], utilizadores: [], mensagem: '' });
    erroEnvio.value = null;
}

async function enviar() {
    aEnviar.value = true;
    erroEnvio.value = null;
    try {
        const { data } = await api.post(`/documentos/${modalEnviar.value.id}/enviar`, envio);
        notify(t('Documento enviado a {n} pessoa(s).', { n: data.data.enviados }));
        modalEnviar.value = null;
        if (vista.value === 'enviados') buscar();
    } catch (error) {
        const { message, errors } = parseError(error);
        erroEnvio.value = Object.values(errors)[0] ?? message;
    } finally {
        aEnviar.value = false;
    }
}

/* ---------- Mover ---------- */
const modalMover = ref(null);
const todasPastas = ref([]);
const destinoMover = ref(null);

async function abrirMover(documento) {
    modalMover.value = documento;
    destinoMover.value = documento.pasta_id ?? null;
    todasPastas.value = (await api.get('/documentos/pastas')).data.data;
}

/** Pastas em árvore (indentadas pela profundidade). */
const arvore = computed(() => {
    const filhos = (pai) => todasPastas.value.filter((p) => (p.pasta_pai_id ?? null) === pai);
    const lista = [];
    const percorrer = (pai, nivel) => filhos(pai).forEach((pasta) => {
        lista.push({ ...pasta, nivel });
        if (nivel < 10) percorrer(pasta.id, nivel + 1);
    });
    percorrer(null, 0);
    return lista;
});

async function mover() {
    try {
        await api.post(`/documentos/${modalMover.value.id}/mover`, { pasta_id: destinoMover.value });
        notify(t('Documento movido.'));
        modalMover.value = null;
        buscar();
    } catch (error) {
        notify(parseError(error).message, 'error');
    }
}

async function marcarLido(envioRecebido) {
    await api.post(`/documentos/recebidos/${envioRecebido.id}/lido`);
    buscar();
}

function iconeFicheiro(nome = '') {
    return /\.(jpe?g|png|webp|gif)$/i.test(nome) ? 'eye' : 'file';
}
</script>

<template>
    <PageHeader :title="$t('Documentos')" :subtitle="$t('Guarde os seus documentos em pastas, partilhe-os e envie-os às pessoas da escola.')">
        <template v-if="vista === 'meus'">
            <button class="btn btn-outline-secondary" @click="novaPasta"><Icon name="plus" :size="16" /> {{ $t('Nova pasta') }}</button>
            <button class="btn btn-primary" @click="abrirDocumento()"><Icon name="upload" :size="16" /> {{ $t('Carregar ficheiros') }}</button>
        </template>
    </PageHeader>

    <Tabs v-model="vista" :tabs="abas" />

    <div class="card">
        <div class="card-header bg-surface d-flex flex-wrap align-items-center gap-2 py-3">
            <nav v-if="vista === 'meus'" class="flex-grow-1 min-w-0" :aria-label="$t('Pasta actual')">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="#" class="text-decoration-none" @click.prevent="abrirPasta(null)"><Icon name="home" :size="14" /> {{ $t('Os meus documentos') }}</a></li>
                    <li v-for="(parte, i) in caminho" :key="parte.id" class="breadcrumb-item" :class="{ active: i === caminho.length - 1 }">
                        <a v-if="i < caminho.length - 1" href="#" class="text-decoration-none" @click.prevent="abrirPasta(parte.id)">{{ parte.nome }}</a>
                        <span v-else>{{ parte.nome }}</span>
                    </li>
                </ol>
            </nav>
            <span v-else class="flex-grow-1" />
            <input v-model="pesquisa" type="search" class="form-control" style="max-width: 16rem" :placeholder="$t('Pesquisar…')" :aria-label="$t('Pesquisar…')" />
        </div>

        <div v-if="erro" class="alert alert-danger d-flex align-items-center gap-2 m-3 mb-0" role="alert">
            <Icon name="alert" :size="18" /> <span class="flex-grow-1">{{ erro }}</span>
            <button type="button" class="btn btn-sm btn-outline-danger" @click="buscar">{{ $t('Tentar de novo') }}</button>
        </div>
        <Loading v-if="carregando" />

        <!-- Os meus documentos e os partilhados -->
        <template v-else-if="!caixa">
            <EmptyState v-if="!pastas.length && !itens.length" :message="vista === 'meus' ? $t('Esta pasta está vazia. Carregue ficheiros ou crie uma pasta.') : $t('Ainda não há documentos partilhados consigo.')" />
            <div v-else class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ $t('Nome') }}</th>
                            <th>{{ vista === 'meus' ? $t('Partilha') : $t('Autor') }}</th>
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
                            <td class="small text-body-secondary">{{ $t('{n} itens', { n: pasta.documentos_count + pasta.subpastas_count }) }}</td>
                            <td class="small text-nowrap">{{ formatDateTime(pasta.updated_at?.replace('T', ' ').slice(0, 16)) }}</td>
                            <td class="text-end text-nowrap">
                                <button class="btn btn-sm btn-light" :title="$t('Renomear')" :aria-label="$t('Renomear')" @click="renomearPasta(pasta)"><Icon name="edit" :size="15" /></button>
                                <button class="btn btn-sm btn-light text-danger ms-1" :title="$t('Eliminar')" :aria-label="$t('Eliminar')" @click="eliminarPasta(pasta)"><Icon name="trash" :size="15" /></button>
                            </td>
                        </tr>
                        <tr v-for="documento in itens" :key="documento.id">
                            <td style="min-width: 14rem">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="icon-circle bg-primary-subtle text-primary" style="width: 2rem; height: 2rem"><Icon :name="iconeFicheiro(documento.nome_original)" :size="15" /></span>
                                    <div class="min-w-0">
                                        <p class="fw-medium mb-0 text-break">{{ documento.titulo }}</p>
                                        <p class="text-xs text-body-secondary mb-0 text-break">{{ documento.nome_original }}<template v-if="documento.categoria"> · {{ documento.categoria }}</template></p>
                                    </div>
                                </div>
                            </td>
                            <td class="small">
                                {{ vista === 'meus' ? partilha(documento) : documento.autor?.name }}
                                <span v-if="documento.envios_count" class="badge text-bg-light border ms-1" :title="$t('Enviado a {n} pessoa(s)', { n: documento.envios_count })"><Icon name="mail" :size="11" /> {{ documento.envios_count }}</span>
                            </td>
                            <td class="small text-nowrap">{{ formatBytes(documento.tamanho) }}</td>
                            <td class="small text-nowrap">{{ formatDateTime(documento.created_at?.replace('T', ' ').slice(0, 16)) }}</td>
                            <td class="text-end text-nowrap">
                                <button class="btn btn-sm btn-light" :title="$t('Descarregar')" :aria-label="$t('Descarregar')" @click="descarregar(documento)"><Icon name="download" :size="15" /></button>
                                <button class="btn btn-sm btn-light ms-1" :title="$t('Enviar')" :aria-label="$t('Enviar')" @click="abrirEnviar(documento)"><Icon name="mail" :size="15" /></button>
                                <template v-if="vista === 'meus'">
                                    <button class="btn btn-sm btn-light ms-1" :title="$t('Mover para…')" :aria-label="$t('Mover para…')" @click="abrirMover(documento)"><Icon name="arrow" :size="15" /></button>
                                </template>
                                <template v-if="documento.editavel">
                                    <button class="btn btn-sm btn-light ms-1" :title="$t('Editar')" :aria-label="$t('Editar')" @click="abrirDocumento(documento)"><Icon name="edit" :size="15" /></button>
                                    <button class="btn btn-sm btn-light text-danger ms-1" :title="$t('Eliminar')" :aria-label="$t('Eliminar')" @click="eliminar(documento)"><Icon name="trash" :size="15" /></button>
                                </template>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>

        <!-- Recebidos e enviados -->
        <template v-else>
            <EmptyState v-if="!itens.length" :message="vista === 'recebidos' ? $t('Ainda não recebeu documentos.') : $t('Ainda não enviou documentos.')" />
            <ul v-else class="list-group list-group-flush">
                <li v-for="item in itens" :key="item.id" class="list-group-item d-flex flex-wrap align-items-start gap-3 py-3" :class="{ 'bg-brand-50': vista === 'recebidos' && !item.lido_em }">
                    <span class="icon-circle bg-primary-subtle text-primary"><Icon name="mail" :size="16" /></span>
                    <div class="flex-grow-1 min-w-0">
                        <p class="mb-0">
                            <span class="fw-semibold text-break">{{ item.documento?.titulo }}</span>
                            <span v-if="vista === 'recebidos' && !item.lido_em" class="badge text-bg-primary ms-2">{{ $t('Novo') }}</span>
                        </p>
                        <p class="small text-body-secondary mb-0">
                            {{ vista === 'recebidos' ? $t('De {nome}', { nome: item.remetente?.name ?? '—' }) : $t('Para {nome}', { nome: item.destinatario?.name ?? '—' }) }}
                            · {{ formatDateTime(item.created_at?.replace('T', ' ').slice(0, 16)) }}
                            · {{ item.documento?.nome_original }} ({{ formatBytes(item.documento?.tamanho) }})
                            <template v-if="vista === 'enviados'"> · {{ item.lido_em ? $t('Lido') : $t('Por ler') }}</template>
                        </p>
                        <p v-if="item.mensagem" class="small bg-body-tertiary rounded-3 px-3 py-2 mt-2 mb-0" style="white-space: pre-line">{{ item.mensagem }}</p>
                    </div>
                    <div class="d-flex gap-1">
                        <button class="btn btn-sm btn-light" :title="$t('Descarregar')" :aria-label="$t('Descarregar')" @click="descarregar(item.documento)"><Icon name="download" :size="15" /></button>
                        <template v-if="vista === 'recebidos'">
                            <button class="btn btn-sm btn-light" :title="$t('Reencaminhar')" :aria-label="$t('Reencaminhar')" @click="abrirEnviar(item.documento)"><Icon name="arrow" :size="15" /></button>
                            <button v-if="!item.lido_em" class="btn btn-sm btn-light" :title="$t('Marcar como lido')" :aria-label="$t('Marcar como lido')" @click="marcarLido(item)"><Icon name="check" :size="15" /></button>
                        </template>
                    </div>
                </li>
            </ul>
        </template>
        <Pagination :meta="meta" @page="mudarPagina" />
    </div>

    <!-- Nova pasta / renomear -->
    <Modal v-if="modalPasta" :title="modalPasta.id ? $t('Renomear pasta') : $t('Nova pasta')" size="sm" @close="modalPasta = null">
        <form id="form-pasta" @submit.prevent="guardarPasta">
            <Field v-model="nomePasta" :label="$t('Nome da pasta')" :error="erroPasta" required />
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modalPasta = null">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-pasta" :disabled="aGuardarPasta"><Spinner v-if="aGuardarPasta" /> {{ $t('Guardar') }}</button>
        </template>
    </Modal>

    <!-- Carregar / editar documento -->
    <Modal v-if="modalDocumento" :title="editando ? $t('Editar documento') : $t('Carregar ficheiros')" size="lg" @close="!aGuardar && (modalDocumento = false)">
        <form id="form-documento" class="row g-3" @submit.prevent="guardarDocumento">
            <div class="col-12">
                <label class="form-label small fw-medium mb-1">{{ editando ? $t('Substituir ficheiro (opcional)') : $t('Ficheiros') }}<span v-if="!editando" class="text-danger"> *</span></label>
                <input type="file" class="form-control" :multiple="!editando" :disabled="aGuardar" @change="escolherFicheiros" />
                <p class="form-text text-xs mt-1 mb-0">{{ editando ? $t('Até 50 MB.') : $t('Pode escolher vários ficheiros (até 20, cada um até 50 MB). Ficam na pasta actual.') }}</p>
                <div v-if="errosDocumento.ficheiro" class="text-xs text-danger mt-1">{{ errosDocumento.ficheiro }}</div>
                <ul v-if="ficheiros.length" class="list-unstyled small mt-2 mb-0 d-grid gap-1">
                    <li v-for="ficheiro in ficheiros" :key="ficheiro.name" class="d-flex align-items-center gap-2">
                        <Icon name="file" :size="14" class="text-body-tertiary flex-shrink-0" />
                        <span class="text-truncate flex-grow-1">{{ ficheiro.name }} <span class="text-body-secondary">({{ formatBytes(ficheiro.size) }})</span></span>
                        <span v-if="progressos[ficheiro.name] !== undefined" class="progress flex-shrink-0" style="width: 6rem; height: 0.4rem"><span class="progress-bar" :style="{ width: `${Math.round(progressos[ficheiro.name] * 100)}%` }" /></span>
                    </li>
                </ul>
            </div>
            <template v-if="ficheiros.length <= 1">
                <div class="col-md-8"><Field v-model="doc.titulo" :label="$t('Título')" :error="errosDocumento.titulo" required /></div>
                <div class="col-md-4"><Field v-model="doc.categoria" :label="$t('Categoria')" list="categorias-documentos" /></div>
                <datalist id="categorias-documentos"><option v-for="c in destinatarios.categorias" :key="c" :value="c" /></datalist>
                <div class="col-12"><Field v-model="doc.descricao" type="textarea" :rows="2" :label="$t('Descrição')" /></div>
            </template>
            <p v-else class="col-12 small text-body-secondary mb-0">{{ $t('Cada ficheiro fica com o seu nome como título.') }}</p>
            <div class="col-12"><Field v-model="doc.visibilidade" :label="$t('Partilhar com')" :options="VISIBILIDADES" required /></div>
            <template v-if="doc.visibilidade === 'seleccionados'">
                <div class="col-md-6">
                    <p class="form-label small fw-medium mb-1">{{ $t('Perfis') }}</p>
                    <div class="border rounded p-2 overflow-y-auto" style="max-height: 12rem">
                        <label v-for="p in destinatarios.perfis" :key="p.id" class="form-check small d-block"><input type="checkbox" class="form-check-input" :checked="doc.perfis.includes(p.id)" @change="alternar(doc.perfis, p.id)" /> {{ p.nome }}</label>
                    </div>
                </div>
                <div class="col-md-6">
                    <p class="form-label small fw-medium mb-1">{{ $t('Pessoas') }}</p>
                    <input type="search" class="form-control form-control-sm mb-1" :placeholder="$t('Pesquisar…')" @input="carregarDestinatarios($event.target.value)" />
                    <div class="border rounded p-2 overflow-y-auto" style="max-height: 10rem">
                        <label v-for="u in destinatarios.utilizadores" :key="u.id" class="form-check small d-block"><input type="checkbox" class="form-check-input" :checked="doc.utilizadores.includes(u.id)" @change="alternar(doc.utilizadores, u.id)" /> {{ u.name }}</label>
                    </div>
                </div>
            </template>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" :disabled="aGuardar" @click="modalDocumento = false">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-documento" :disabled="aGuardar"><Spinner v-if="aGuardar" /> {{ aGuardar ? $t('A enviar…') : $t('Guardar') }}</button>
        </template>
    </Modal>

    <!-- Enviar -->
    <Modal v-if="modalEnviar" :title="$t('Enviar «{titulo}»', { titulo: modalEnviar.titulo })" size="lg" @close="modalEnviar = null">
        <form id="form-enviar" class="row g-3" @submit.prevent="enviar">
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
            <p class="col-12 text-xs text-body-secondary mb-0">{{ $t('Os destinatários recebem o documento em Documentos › Recebidos, mesmo que seja privado.') }}</p>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modalEnviar = null">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-enviar" :disabled="aEnviar || (!envio.utilizadores.length && !envio.perfis.length)"><Spinner v-if="aEnviar" /><Icon v-else name="mail" :size="15" /> {{ $t('Enviar') }}</button>
        </template>
    </Modal>

    <!-- Mover -->
    <Modal v-if="modalMover" :title="$t('Mover «{titulo}»', { titulo: modalMover.titulo })" @close="modalMover = null">
        <div class="list-group small">
            <label class="list-group-item d-flex align-items-center gap-2">
                <input v-model="destinoMover" type="radio" :value="null" class="form-check-input mt-0" /> <Icon name="home" :size="14" /> {{ $t('Os meus documentos (raiz)') }}
            </label>
            <label v-for="pasta in arvore" :key="pasta.id" class="list-group-item d-flex align-items-center gap-2" :style="{ paddingLeft: `${1 + pasta.nivel * 1.25}rem` }">
                <input v-model="destinoMover" type="radio" :value="pasta.id" class="form-check-input mt-0" /> <Icon name="file" :size="14" class="text-warning-emphasis" /> {{ pasta.nome }}
            </label>
        </div>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modalMover = null">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" @click="mover">{{ $t('Mover') }}</button>
        </template>
    </Modal>
</template>
