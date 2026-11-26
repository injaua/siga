<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api, { download, parseError } from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Modal from '../../components/Modal.vue';
import PageHeader from '../../components/PageHeader.vue';
import Tabs from '../../components/Tabs.vue';
import FolhaPresencas from '../../components/pedagogico/FolhaPresencas.vue';
import { confirmar, useForm } from '../../composables/useForm';
import Spinner from '../../components/Spinner.vue';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';
import { notify } from '../../stores/toast';
import { formatBytes, formatDate, formatDateTime, youtubeEmbed } from '../../utils';

const route = useRoute();
const router = useRouter();
const aula = ref(null);
const tab = ref('conteudo');
const modal = ref(null);
const ficheiro = ref(null);
const editandoConteudo = ref(null);
const form = useForm();

const ehProfessor = computed(() => aula.value && auth.user.professor_id === aula.value.turma_disciplina.professor_id);
const ehAluno = computed(() => auth.isAreaAluno);

const tabs = computed(() => {
    const lista = [
        { value: 'conteudo', label: t('Conteúdos'), count: aula.value?.conteudos.length },
        { value: 'materiais', label: t('Materiais'), count: aula.value?.materiais.length },
        { value: 'tarefas', label: t('Tarefas'), count: aula.value?.tarefas.length },
    ];
    if (ehProfessor.value || auth.isGestao) lista.push({ value: 'presencas', label: t('Presenças') });
    return lista;
});

async function carregar() {
    aula.value = (await api.get(`/aulas/${route.params.id}`)).data.data;
}
onMounted(carregar);

function abrir(tipo, valores, item = null) {
    editandoConteudo.value = item;
    ficheiro.value = null;
    form.reset(valores);
    modal.value = tipo;
}

async function guardarAula() {
    if (await form.submit((dados) => api.put(`/aulas/${aula.value.id}`, dados), t('Aula actualizada.'))) {
        modal.value = null;
        carregar();
    }
}

async function guardarConteudo() {
    const pedido = (dados) => (editandoConteudo.value ? api.put(`/conteudos/${editandoConteudo.value.id}`, dados) : api.post(`/aulas/${aula.value.id}/conteudos`, dados));
    if (await form.submit(pedido, t('Conteúdo guardado.'))) {
        modal.value = null;
        carregar();
    }
}

async function enviarMaterial() {
    const dados = new FormData();
    if (form.campos.titulo) dados.append('titulo', form.campos.titulo);
    if (ficheiro.value) dados.append('ficheiro', ficheiro.value);
    if (await form.submit(() => api.post(`/aulas/${aula.value.id}/materiais`, dados), t('Material anexado.'))) {
        modal.value = null;
        carregar();
    }
}

async function criarTarefa() {
    if (await form.submit((dados) => api.post(`/aulas/${aula.value.id}/tarefas`, { ...dados, data_limite: dados.data_limite?.replace('T', ' ') }), t('Tarefa criada.'))) {
        modal.value = null;
        tab.value = 'tarefas';
        carregar();
    }
}

async function eliminar(tipo, item) {
    const urls = { conteudo: `/conteudos/${item.id}`, material: `/materiais/${item.id}`, tarefa: `/tarefas/${item.id}` };
    if (await confirmar(t('Eliminar este item?'), () => api.delete(urls[tipo]))) carregar();
}

async function eliminarAula() {
    if (await confirmar(t('Eliminar a aula com todos os conteúdos, materiais, tarefas e presenças?'), () => api.delete(`/aulas/${aula.value.id}`))) {
        router.push({ name: 'turma-disciplina', params: { id: aula.value.turma_disciplina_id } });
    }
}

async function baixar(material) {
    try {
        await download(material.download_url, material.nome_original);
    } catch (error) {
        notify(parseError(error).message, 'error');
    }
}

function estadoTarefa(tarefa) {
    const s = tarefa.minha_submissao;
    if (s?.avaliada) return { texto: t('Avaliada: {nota} valores', { nota: s.nota }), classe: 'text-bg-success' };
    if (s) return { texto: t('Submetida'), classe: 'text-bg-primary' };
    if (tarefa.prazo_expirado) return { texto: t('Prazo terminado'), classe: 'text-bg-danger' };
    return { texto: t('Pendente'), classe: 'text-bg-warning' };
}

const iconeConteudo = { texto: 'text', video: 'video', link: 'link' };
const tiposConteudo = computed(() => [
    { value: 'texto', label: t('Texto') },
    { value: 'link', label: t('Link') },
    { value: 'video', label: t('Vídeo (URL)') },
]);
</script>

<template>
    <Loading v-if="!aula" />
    <template v-else>
        <PageHeader :title="aula.titulo" :subtitle="`${aula.turma_disciplina.disciplina.nome} · ${aula.turma_disciplina.turma.nome} · ${formatDate(aula.data_aula)}`">
            <template #breadcrumb>
                <RouterLink :to="{ name: 'turma-disciplina', params: { id: aula.turma_disciplina_id } }" class="d-inline-flex align-items-center gap-1 small text-body-secondary text-decoration-none mb-1">
                    <Icon name="back" :size="14" /> {{ aula.turma_disciplina.disciplina.nome }}
                </RouterLink>
            </template>
            <template v-if="ehProfessor">
                <button class="btn btn-outline-secondary" @click="abrir('aula', { titulo: aula.titulo, descricao: aula.descricao, data: aula.data_aula })">
                    <Icon name="edit" :size="16" /> {{ $t('Editar') }}
                </button>
                <button class="btn btn-light text-danger" :title="$t('Eliminar')" @click="eliminarAula"><Icon name="trash" :size="16" /></button>
            </template>
        </PageHeader>

        <p v-if="aula.descricao" class="card card-body small mb-4" style="white-space: pre-line">{{ aula.descricao }}</p>

        <Tabs v-model="tab" :tabs="tabs" />

        <!-- Conteúdos -->
        <div v-if="tab === 'conteudo'" class="d-grid gap-3">
            <div v-if="ehProfessor" class="d-flex justify-content-end">
                <button class="btn btn-outline-secondary btn-sm" @click="abrir('conteudo', { tipo: 'texto', titulo: '', conteudo: '' })">
                    <Icon name="plus" :size="14" /> {{ $t('Adicionar conteúdo') }}
                </button>
            </div>
            <article v-for="c in aula.conteudos" :key="c.id" class="card card-body">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                    <h3 class="h6 fw-semibold d-flex align-items-center gap-2 mb-0">
                        <Icon :name="iconeConteudo[c.tipo]" :size="18" class="text-primary" /> {{ c.titulo || $t('Conteúdo') }}
                    </h3>
                    <div v-if="ehProfessor" class="d-flex gap-1">
                        <button class="btn btn-sm btn-light" :title="$t('Editar')" @click="abrir('conteudo', { tipo: c.tipo, titulo: c.titulo, conteudo: c.conteudo }, c)"><Icon name="edit" :size="14" /></button>
                        <button class="btn btn-sm btn-light text-danger" :title="$t('Eliminar')" @click="eliminar('conteudo', c)"><Icon name="trash" :size="14" /></button>
                    </div>
                </div>
                <p v-if="c.tipo === 'texto'" class="small mb-0" style="white-space: pre-line">{{ c.conteudo }}</p>
                <div v-else-if="c.tipo === 'video' && youtubeEmbed(c.conteudo)" class="ratio ratio-16x9 rounded-3 overflow-hidden bg-body-tertiary">
                    <iframe :src="youtubeEmbed(c.conteudo)" allowfullscreen :title="$t('Vídeo da aula')" />
                </div>
                <a v-else :href="c.conteudo" target="_blank" rel="noopener noreferrer" class="small text-break">{{ c.conteudo }}</a>
            </article>
            <div v-if="!aula.conteudos.length" class="card"><EmptyState :message="$t('Sem conteúdos nesta aula.')" /></div>
        </div>

        <!-- Materiais -->
        <div v-else-if="tab === 'materiais'" class="card">
            <div v-if="ehProfessor" class="card-header bg-surface d-flex justify-content-end py-3">
                <button class="btn btn-outline-secondary btn-sm" @click="abrir('material', { titulo: '' })"><Icon name="upload" :size="14" /> {{ $t('Anexar ficheiro') }}</button>
            </div>
            <ul class="list-group list-group-flush">
                <li v-for="m in aula.materiais" :key="m.id" class="list-group-item d-flex align-items-center gap-3 py-3">
                    <Icon name="file" class="text-body-tertiary" />
                    <div class="min-w-0 flex-grow-1">
                        <p class="fw-medium text-truncate mb-0">{{ m.titulo }}</p>
                        <p class="text-xs text-body-secondary mb-0">{{ m.nome_original }} · {{ formatBytes(m.tamanho) }}</p>
                    </div>
                    <button class="btn btn-outline-secondary btn-sm" @click="baixar(m)"><Icon name="download" :size="14" /> {{ $t('Descarregar') }}</button>
                    <button v-if="ehProfessor" class="btn btn-sm btn-light text-danger" :title="$t('Eliminar')" @click="eliminar('material', m)"><Icon name="trash" :size="14" /></button>
                </li>
            </ul>
            <EmptyState v-if="!aula.materiais.length" :message="$t('Sem materiais anexados.')" />
        </div>

        <!-- Tarefas -->
        <div v-else-if="tab === 'tarefas'" class="d-grid gap-2">
            <div v-if="ehProfessor" class="d-flex justify-content-end">
                <button class="btn btn-outline-secondary btn-sm" @click="abrir('tarefa', { titulo: '', descricao: '', data_limite: '' })"><Icon name="plus" :size="14" /> {{ $t('Nova tarefa') }}</button>
            </div>
            <div v-for="tarefa in aula.tarefas" :key="tarefa.id" class="card card-body d-flex flex-row flex-wrap align-items-center justify-content-between gap-2">
                <div class="min-w-0">
                    <RouterLink :to="{ name: 'tarefa', params: { id: tarefa.id } }" class="fw-semibold link-body-emphasis link-underline-opacity-0 link-underline-opacity-75-hover">{{ tarefa.titulo }}</RouterLink>
                    <p class="d-flex align-items-center gap-1 small text-body-secondary mb-0">
                        <Icon name="clock" :size="14" /> {{ $t('Prazo') }}: {{ formatDateTime(tarefa.data_limite) }}
                    </p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span v-if="ehAluno" class="badge" :class="estadoTarefa(tarefa).classe">{{ estadoTarefa(tarefa).texto }}</span>
                    <span v-else class="badge text-bg-light border">{{ $t('{n} submissões', { n: tarefa.submissoes_count }) }}</span>
                    <RouterLink :to="{ name: 'tarefa', params: { id: tarefa.id } }" class="btn btn-outline-secondary btn-sm">{{ ehAluno ? $t('Abrir') : $t('Ver submissões') }}</RouterLink>
                    <button v-if="ehProfessor" class="btn btn-sm btn-light text-danger" :title="$t('Eliminar')" @click="eliminar('tarefa', tarefa)"><Icon name="trash" :size="14" /></button>
                </div>
            </div>
            <div v-if="!aula.tarefas.length" class="card"><EmptyState :message="$t('Sem tarefas nesta aula.')" /></div>
        </div>

        <FolhaPresencas v-else-if="tab === 'presencas'" :aula-id="aula.id" :pode-editar="ehProfessor" />

        <!-- Modais -->
        <Modal v-if="modal === 'aula'" :title="$t('Editar aula')" @close="modal = null">
            <form id="f-aula" class="d-grid gap-3" @submit.prevent="guardarAula">
                <Field v-model="form.campos.titulo" :label="$t('Título / sumário')" :error="form.errors.value.titulo" required />
                <Field v-model="form.campos.data" :label="$t('Data')" type="date" :error="form.errors.value.data" required />
                <Field v-model="form.campos.descricao" :label="$t('Descrição')" type="textarea" :error="form.errors.value.descricao" />
            </form>
            <template #footer>
                <button class="btn btn-outline-secondary" @click="modal = null">{{ $t('Cancelar') }}</button>
                <button class="btn btn-primary" form="f-aula" :disabled="form.processing.value"><Spinner v-if="form.processing.value" /> {{ $t('Guardar') }}</button>
            </template>
        </Modal>

        <Modal v-if="modal === 'conteudo'" :title="editandoConteudo ? $t('Editar conteúdo') : $t('Adicionar conteúdo')" @close="modal = null">
            <form id="f-cont" class="d-grid gap-3" @submit.prevent="guardarConteudo">
                <Field v-model="form.campos.tipo" :label="$t('Tipo')" :options="tiposConteudo" :error="form.errors.value.tipo" required />
                <Field v-model="form.campos.titulo" :label="$t('Título')" :error="form.errors.value.titulo" />
                <Field
                    v-model="form.campos.conteudo"
                    :label="form.campos.tipo === 'texto' ? $t('Texto') : $t('Endereço (URL)')"
                    :type="form.campos.tipo === 'texto' ? 'textarea' : 'url'"
                    :rows="10"
                    :placeholder="form.campos.tipo === 'video' ? 'https://www.youtube.com/watch?v=…' : form.campos.tipo === 'link' ? 'https://…' : ''"
                    :error="form.errors.value.conteudo"
                    required
                />
            </form>
            <template #footer>
                <button class="btn btn-outline-secondary" @click="modal = null">{{ $t('Cancelar') }}</button>
                <button class="btn btn-primary" form="f-cont" :disabled="form.processing.value"><Spinner v-if="form.processing.value" /> {{ $t('Guardar') }}</button>
            </template>
        </Modal>

        <Modal v-if="modal === 'material'" :title="$t('Anexar material')" size="sm" @close="modal = null">
            <form id="f-mat" class="d-grid gap-3" @submit.prevent="enviarMaterial">
                <Field v-model="form.campos.titulo" :label="$t('Título')" :error="form.errors.value.titulo" :hint="$t('Se vazio, usa o nome do ficheiro.')" />
                <div>
                    <label for="material-ficheiro" class="form-label small fw-medium mb-1">{{ $t('Ficheiro') }}<span class="text-danger"> *</span></label>
                    <input
                        id="material-ficheiro"
                        type="file"
                        class="form-control"
                        :class="{ 'is-invalid': form.errors.value.ficheiro }"
                        required
                        accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.odt,.odp,.txt,.jpg,.jpeg,.png,.zip"
                        @change="ficheiro = $event.target.files[0]"
                    />
                    <div v-if="form.errors.value.ficheiro" class="text-xs text-danger mt-1">{{ form.errors.value.ficheiro }}</div>
                    <div v-else class="form-text text-xs mt-1">{{ $t('PDF, Word, PowerPoint, Excel, imagens ou ZIP. Máx. 20 MB.') }}</div>
                </div>
            </form>
            <template #footer>
                <button class="btn btn-outline-secondary" @click="modal = null">{{ $t('Cancelar') }}</button>
                <button class="btn btn-primary" form="f-mat" :disabled="form.processing.value">
                    <Spinner v-if="form.processing.value" /> {{ form.processing.value ? $t('A enviar…') : $t('Anexar') }}
                </button>
            </template>
        </Modal>

        <Modal v-if="modal === 'tarefa'" :title="$t('Nova tarefa')" @close="modal = null">
            <form id="f-tar" class="d-grid gap-3" @submit.prevent="criarTarefa">
                <Field v-model="form.campos.titulo" :label="$t('Título')" :error="form.errors.value.titulo" required />
                <Field v-model="form.campos.descricao" :label="$t('Enunciado / instruções')" type="textarea" :rows="6" :error="form.errors.value.descricao" />
                <Field v-model="form.campos.data_limite" :label="$t('Prazo de entrega')" type="datetime-local" :error="form.errors.value.data_limite" required />
            </form>
            <template #footer>
                <button class="btn btn-outline-secondary" @click="modal = null">{{ $t('Cancelar') }}</button>
                <button class="btn btn-primary" form="f-tar" :disabled="form.processing.value"><Spinner v-if="form.processing.value" /> {{ $t('Criar tarefa') }}</button>
            </template>
        </Modal>
    </template>
</template>
