<script setup>
import { computed, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { baixar, carregarFicheiro, parseError } from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import Pagination from '../../components/Pagination.vue';
import Spinner from '../../components/Spinner.vue';
import Tabs from '../../components/Tabs.vue';
import { confirmar } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { formatBytes, formatDateTime } from '../../utils';

/**
 * Processos individuais: três pastas (alunos, funcionários e professores), cada uma com uma
 * subpasta por pessoa, onde se carregam os documentos individuais dessa pessoa.
 * A pasta e a pessoa abertas ficam no endereço (?tipo=alunos&pessoa=12).
 */
const TAMANHO_MAXIMO = 20 * 1024 * 1024;
const route = useRoute();
const router = useRouter();

const abas = computed(() => [
    { value: 'alunos', label: t('Processo individual dos alunos') },
    { value: 'funcionarios', label: t('Processo individual dos funcionários') },
    { value: 'professores', label: t('Processos individuais dos professores') },
]);
const tipo = computed({
    get: () => (abas.value.some((aba) => aba.value === route.query.tipo) ? route.query.tipo : 'alunos'),
    set: (valor) => router.replace({ query: { tipo: valor } }),
});
const pessoaId = computed(() => (route.query.pessoa ? Number(route.query.pessoa) : null));
const nomeTipo = computed(() => abas.value.find((aba) => aba.value === tipo.value)?.label);
const podeGerir = computed(() => auth.pode('processos_individuais.gerir'));

const pessoas = ref([]);
const meta = ref(null);
const pagina = ref(1);
const pesquisa = ref('');
const pessoa = ref(null);
const carregando = ref(true);
const erro = ref(null);

async function buscar() {
    carregando.value = true;
    erro.value = null;
    try {
        if (pessoaId.value) {
            pessoa.value = (await api.get(`/processos-individuais/${tipo.value}/${pessoaId.value}`)).data.data;
        } else {
            pessoa.value = null;
            const { data } = await api.get(`/processos-individuais/${tipo.value}`, { params: { q: pesquisa.value || undefined, page: pagina.value } });
            pessoas.value = data.data;
            meta.value = data.meta;
        }
    } catch (error) {
        erro.value = parseError(error).message;
    } finally {
        carregando.value = false;
    }
}

watch(() => [tipo.value, pessoaId.value], () => {
    pagina.value = 1;
    buscar();
}, { immediate: true });

let temporizador;
watch(pesquisa, () => {
    clearTimeout(temporizador);
    temporizador = setTimeout(() => {
        pagina.value = 1;
        buscar();
    }, 300);
});

function abrirPessoa(id) {
    router.push({ query: { tipo: tipo.value, ...(id ? { pessoa: id } : {}) } });
}

/* Carregamento de documentos para a pasta aberta. */
const modal = ref(false);
const ficheiros = ref([]);
const titulo = ref('');
const categoria = ref('');
const errosCarregar = ref({});
const aEnviar = ref(false);
const progressos = ref({});
const CATEGORIAS = computed(() => [t('Identificação'), t('Certificados e diplomas'), t('Contrato e nomeação'), t('Fotografia'), t('Saúde'), t('Outros')]);

function abrirCarregar() {
    ficheiros.value = [];
    titulo.value = '';
    categoria.value = '';
    errosCarregar.value = {};
    progressos.value = {};
    modal.value = true;
}

function escolher(evento) {
    const escolhidos = [...evento.target.files];
    const grandes = escolhidos.filter((ficheiro) => ficheiro.size > TAMANHO_MAXIMO);
    if (grandes.length) notify(t('Cada ficheiro pode ter até 20 MB: {nomes}', { nomes: grandes.map((f) => f.name).join(', ') }), 'error');
    ficheiros.value = escolhidos.filter((ficheiro) => ficheiro.size <= TAMANHO_MAXIMO).slice(0, 20);
}

/** Cada ficheiro vai em partes de 1 MB (passa o limite de upload do servidor) e fica na pasta da pessoa. */
async function carregar() {
    aEnviar.value = true;
    errosCarregar.value = {};
    let enviados = 0;
    try {
        for (const ficheiro of ficheiros.value) {
            const corpo = {
                ficheiro_carregamento: await carregarFicheiro(ficheiro, (fraccao) => (progressos.value = { ...progressos.value, [ficheiro.name]: fraccao })),
                titulo: ficheiros.value.length === 1 && titulo.value ? titulo.value : undefined,
                categoria: categoria.value || undefined,
            };
            await api.post(`/processos-individuais/${tipo.value}/${pessoa.value.id}/documentos`, corpo);
            enviados++;
        }
        notify(t('Documentos carregados.'));
        modal.value = false;
    } catch (error) {
        const { message, errors } = parseError(error);
        errosCarregar.value = errors;
        notify(errors.ficheiro ?? Object.values(errors)[0] ?? message, 'error');
        // Os já enviados ficam na pasta; só falta escolher de novo os restantes.
        ficheiros.value = ficheiros.value.slice(enviados);
    } finally {
        aEnviar.value = false;
        if (enviados) buscar();
    }
}

async function descarregar(documento) {
    try {
        await baixar(`/processos-individuais/documentos/${documento.id}/ficheiro`, documento.nome_original);
    } catch (error) {
        notify(parseError(error).message, 'error');
    }
}

async function eliminar(documento) {
    if (await confirmar(t('Eliminar o documento {titulo}?', { titulo: documento.titulo }), () => api.delete(`/processos-individuais/documentos/${documento.id}`))) buscar();
}

function iconeFicheiro(nome = '') {
    return /\.(jpe?g|png|webp)$/i.test(nome) ? 'eye' : 'file';
}
</script>

<template>
    <PageHeader :title="$t('Processos individuais')" :subtitle="$t('Pastas dos alunos, funcionários e professores, com uma subpasta para cada pessoa e os seus documentos individuais.')">
        <button v-if="pessoa && podeGerir" class="btn btn-primary" @click="abrirCarregar"><Icon name="upload" :size="16" /> {{ $t('Carregar documentos') }}</button>
    </PageHeader>

    <Tabs v-model="tipo" :tabs="abas" />

    <div class="card">
        <div class="card-header bg-surface d-flex flex-wrap align-items-center gap-2 py-3">
            <nav class="flex-grow-1 min-w-0" :aria-label="$t('Pasta actual')">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><Icon name="home" :size="14" /> {{ $t('Processos individuais') }}</li>
                    <li class="breadcrumb-item" :class="{ active: !pessoaId }">
                        <a v-if="pessoaId" href="#" class="text-decoration-none" @click.prevent="abrirPessoa(null)">{{ nomeTipo }}</a>
                        <span v-else>{{ nomeTipo }}</span>
                    </li>
                    <li v-if="pessoaId" class="breadcrumb-item active">{{ pessoa?.nome ?? '…' }}</li>
                </ol>
            </nav>
            <input v-if="!pessoaId" v-model="pesquisa" type="search" class="form-control" style="max-width: 16rem" :placeholder="$t('Pesquisar…')" :aria-label="$t('Pesquisar…')" />
        </div>

        <div v-if="erro" class="alert alert-danger d-flex align-items-center gap-2 m-3 mb-0" role="alert">
            <Icon name="alert" :size="18" /> <span class="flex-grow-1">{{ erro }}</span>
            <button type="button" class="btn btn-sm btn-outline-danger" @click="buscar">{{ $t('Tentar de novo') }}</button>
        </div>
        <Loading v-if="carregando" />

        <!-- Subpastas: uma por pessoa -->
        <template v-else-if="!pessoaId">
            <EmptyState v-if="!pessoas.length" :message="pesquisa ? $t('Nenhum registo encontrado.') : $t('Ainda não há pessoas registadas neste tipo.')" />
            <div v-else class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ $t('Nome') }}</th>
                            <th>{{ $t('Detalhe') }}</th>
                            <th>{{ $t('Documentos') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in pessoas" :key="item.id">
                            <td style="min-width: 14rem">
                                <a href="#" class="d-flex align-items-center gap-2 fw-medium text-decoration-none" @click.prevent="abrirPessoa(item.id)">
                                    <span class="icon-circle bg-warning-subtle text-warning-emphasis" style="width: 2rem; height: 2rem"><Icon name="file" :size="15" /></span>
                                    {{ item.nome }}
                                </a>
                            </td>
                            <td class="small text-body-secondary">{{ item.detalhe || '—' }}</td>
                            <td class="small text-body-secondary">{{ $t('{n} itens', { n: item.documentos_count }) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pagination :meta="meta" @page="(p) => { pagina = p; buscar(); }" />
        </template>

        <!-- Subpasta aberta: documentos da pessoa -->
        <template v-else-if="pessoa">
            <div class="px-3 pt-3 small text-body-secondary">
                <span v-if="pessoa.detalhe">{{ pessoa.detalhe }} · </span><code class="text-break">{{ pessoa.pasta }}</code>
            </div>
            <EmptyState v-if="!pessoa.documentos.length" :message="podeGerir ? $t('Esta pasta está vazia. Carregue os documentos individuais desta pessoa.') : $t('Esta pasta está vazia.')" />
            <div v-else class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ $t('Documento') }}</th>
                            <th>{{ $t('Carregado por') }}</th>
                            <th>{{ $t('Tamanho') }}</th>
                            <th>{{ $t('Data') }}</th>
                            <th class="text-end">{{ $t('Acções') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="documento in pessoa.documentos" :key="documento.id">
                            <td style="min-width: 14rem">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="icon-circle bg-primary-subtle text-primary" style="width: 2rem; height: 2rem"><Icon :name="iconeFicheiro(documento.nome_original)" :size="15" /></span>
                                    <div class="min-w-0">
                                        <p class="fw-medium mb-0 text-break">{{ documento.titulo }}</p>
                                        <p class="text-xs text-body-secondary mb-0 text-break">{{ documento.nome_original }}<template v-if="documento.categoria"> · {{ documento.categoria }}</template></p>
                                    </div>
                                </div>
                            </td>
                            <td class="small">{{ documento.autor?.name ?? '—' }}</td>
                            <td class="small text-nowrap">{{ formatBytes(documento.tamanho) }}</td>
                            <td class="small text-nowrap">{{ formatDateTime(documento.created_at?.replace('T', ' ').slice(0, 16)) }}</td>
                            <td class="text-end text-nowrap">
                                <button class="btn btn-sm btn-light" :title="$t('Descarregar')" :aria-label="$t('Descarregar')" @click="descarregar(documento)"><Icon name="download" :size="15" /></button>
                                <button v-if="podeGerir" class="btn btn-sm btn-light text-danger ms-1" :title="$t('Eliminar')" :aria-label="$t('Eliminar')" @click="eliminar(documento)"><Icon name="trash" :size="15" /></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </div>

    <Modal v-if="modal" :title="$t('Carregar documentos: {nome}', { nome: pessoa?.nome })" @close="modal = false">
        <form id="form-processo" class="row g-3" @submit.prevent="carregar">
            <div class="col-12">
                <label class="form-label small">{{ $t('Ficheiros (PDF, Word, Excel ou imagem — até 20 ficheiros de 20 MB cada)') }}</label>
                <input type="file" class="form-control" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.odt,.ods,.txt,.jpg,.jpeg,.png,.webp" required @change="escolher" />
                <ul v-if="ficheiros.length" class="small text-body-secondary mt-2 mb-0 ps-3">
                    <li v-for="ficheiro in ficheiros" :key="ficheiro.name">
                        {{ ficheiro.name }} ({{ formatBytes(ficheiro.size) }})
                        <span v-if="progressos[ficheiro.name] !== undefined" class="ms-1">· {{ Math.round(progressos[ficheiro.name] * 100) }}%</span>
                    </li>
                </ul>
            </div>
            <div v-if="ficheiros.length <= 1" class="col-12"><Field v-model="titulo" :label="$t('Título')" :hint="$t('Sem título, usa-se o nome do ficheiro.')" :error="errosCarregar.titulo" /></div>
            <div class="col-12"><Field v-model="categoria" :label="$t('Categoria')" :options="CATEGORIAS.map((c) => ({ value: c, label: c }))" :error="errosCarregar.categoria" /></div>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = false">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-processo" :disabled="aEnviar || !ficheiros.length"><Spinner v-if="aEnviar" /> {{ $t('Carregar') }}</button>
        </template>
    </Modal>
</template>
