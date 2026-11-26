<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import api from '../api';
import EmptyState from '../components/EmptyState.vue';
import Field from '../components/Field.vue';
import Icon from '../components/Icon.vue';
import Loading from '../components/Loading.vue';
import Modal from '../components/Modal.vue';
import PageHeader from '../components/PageHeader.vue';
import Pagination from '../components/Pagination.vue';
import Spinner from '../components/Spinner.vue';
import { confirmar, useForm } from '../composables/useForm';
import { t } from '../i18n';
import { auth } from '../stores/auth';
import { notify } from '../stores/toast';
import { formatDate, opcoesDe, rotulo } from '../utils';

/**
 * Galeria: álbuns de fotografias da escola. As imagens são obtidas pela API (privadas) e
 * mostradas a partir de URLs locais do navegador.
 */
const podeGerir = computed(() => auth.pode('galeria.gerir'));
const albuns = ref(null);
const meta = ref(null);
const album = ref(null);
const imagens = ref({});
const modal = ref(false);
const editando = ref(null);
const enviando = ref(false);
const ampliada = ref(null);
const { campos, errors, processing, reset, submit } = useForm();

async function imagem(foto) {
    if (!foto || imagens.value[foto.id]) return;
    const { data } = await api.get(`/galeria/fotos/${foto.id}`, { responseType: 'blob' });
    imagens.value = { ...imagens.value, [foto.id]: URL.createObjectURL(data) };
}

async function carregar(pagina = 1) {
    const { data } = await api.get('/galeria', { params: { page: pagina } });
    albuns.value = data.data;
    meta.value = data.meta;
    data.data.forEach((a) => imagem(a.fotos?.[0]));
}

onMounted(carregar);
onBeforeUnmount(() => Object.values(imagens.value).forEach((url) => URL.revokeObjectURL(url)));

async function abrirAlbum(item) {
    album.value = (await api.get(`/galeria/albuns/${item.id}`)).data.data;
    album.value.fotos.forEach(imagem);
}

function editar(item = null) {
    editando.value = item;
    reset({ titulo: item?.titulo ?? '', descricao: item?.descricao ?? '', data: item?.data ?? '', publico: item?.publico ?? 'todos', publicado: item?.publicado ?? false });
    modal.value = true;
}

async function guardar() {
    const pedido = (dados) => (editando.value ? api.put(`/galeria/albuns/${editando.value.id}`, dados) : api.post('/galeria/albuns', dados));
    if (await submit(pedido, t('Álbum guardado.'))) {
        modal.value = false;
        carregar();
        if (album.value && editando.value?.id === album.value.id) abrirAlbum(album.value);
    }
}

async function carregarFotos(event) {
    const ficheiros = [...event.target.files];
    event.target.value = '';
    if (!ficheiros.length) return;
    const corpo = new FormData();
    ficheiros.forEach((f) => corpo.append('fotos[]', f));
    enviando.value = true;
    try {
        const { data } = await api.post(`/galeria/albuns/${album.value.id}/fotos`, corpo);
        notify(t('{n} fotografias carregadas.', { n: data.data.carregadas }));
        abrirAlbum(album.value);
    } catch (erro) {
        notify(erro.response?.data?.message ?? t('Não foi possível carregar as fotografias.'), 'error');
    } finally {
        enviando.value = false;
    }
}

async function eliminarFoto(foto) {
    if (await confirmar(t('Eliminar esta fotografia?'), () => api.delete(`/galeria/fotos/${foto.id}`))) abrirAlbum(album.value);
}

async function eliminarAlbum() {
    if (await confirmar(t('Eliminar o álbum {titulo} e todas as fotografias?', { titulo: album.value.titulo }), () => api.delete(`/galeria/albuns/${album.value.id}`))) {
        album.value = null;
        carregar();
    }
}
</script>

<template>
    <PageHeader :title="album ? album.titulo : $t('Galeria')" :subtitle="album ? `${formatDate(album.data)} · ${album.descricao ?? ''}` : $t('Fotografias dos eventos e actividades da escola.')">
        <template v-if="album">
            <button class="btn btn-light" @click="album = null"><Icon name="back" :size="16" /> {{ $t('Álbuns') }}</button>
            <template v-if="podeGerir">
                <label class="btn btn-primary mb-0"><Spinner v-if="enviando" /><Icon v-else name="upload" :size="16" /> {{ $t('Carregar fotografias') }}<input type="file" class="d-none" accept="image/jpeg,image/png,image/webp" multiple @change="carregarFotos" /></label>
                <button class="btn btn-light" :title="$t('Editar')" @click="editar(album)"><Icon name="edit" :size="16" /></button>
                <button class="btn btn-light text-danger" :title="$t('Eliminar')" @click="eliminarAlbum"><Icon name="trash" :size="16" /></button>
            </template>
        </template>
        <button v-else-if="podeGerir" class="btn btn-primary" @click="editar()"><Icon name="plus" :size="16" /> {{ $t('Novo álbum') }}</button>
    </PageHeader>

    <Loading v-if="!albuns" />
    <template v-else-if="album">
        <p v-if="podeGerir" class="small"><span class="badge" :class="album.publicado ? 'text-bg-success' : 'text-bg-secondary'">{{ album.publicado ? $t('Publicado') : $t('Rascunho') }}</span> {{ $t('Para: {publico}', { publico: rotulo(album.publico) }) }}</p>
        <div class="row g-3">
            <div v-for="foto in album.fotos" :key="foto.id" class="col-6 col-md-4 col-xl-3">
                <div class="card h-100">
                    <button type="button" class="btn p-0 border-0" @click="ampliada = foto">
                        <div class="ratio ratio-4x3 bg-body-tertiary rounded-top"><img v-if="imagens[foto.id]" :src="imagens[foto.id]" :alt="foto.legenda ?? ''" class="object-fit-cover rounded-top" /></div>
                    </button>
                    <div class="card-body p-2 d-flex align-items-center gap-1">
                        <span class="small text-truncate flex-grow-1">{{ foto.legenda }}</span>
                        <button v-if="podeGerir" class="btn btn-sm btn-light text-danger" @click="eliminarFoto(foto)"><Icon name="trash" :size="14" /></button>
                    </div>
                </div>
            </div>
        </div>
        <EmptyState v-if="!album.fotos.length" :message="$t('O álbum ainda não tem fotografias.')" />
    </template>
    <template v-else>
        <div class="row g-3">
            <div v-for="item in albuns" :key="item.id" class="col-sm-6 col-lg-4 col-xl-3">
                <button type="button" class="card h-100 w-100 text-start p-0" @click="abrirAlbum(item)">
                    <div class="ratio ratio-4x3 bg-body-tertiary rounded-top">
                        <img v-if="imagens[item.fotos?.[0]?.id]" :src="imagens[item.fotos[0].id]" alt="" class="object-fit-cover rounded-top" />
                        <div v-else class="d-flex align-items-center justify-content-center text-body-tertiary"><Icon name="eye" :size="32" /></div>
                    </div>
                    <div class="card-body p-3">
                        <p class="fw-medium mb-0 text-truncate">{{ item.titulo }}</p>
                        <p class="text-xs text-body-secondary mb-0">{{ formatDate(item.data) }} · {{ $t('{n} fotografias', { n: item.fotos_count }) }}<span v-if="podeGerir && !item.publicado"> · {{ $t('Rascunho') }}</span></p>
                    </div>
                </button>
            </div>
        </div>
        <EmptyState v-if="!albuns.length" :message="$t('Ainda não há álbuns.')" />
        <Pagination :meta="meta" @page="carregar" />
    </template>

    <Modal v-if="ampliada" :title="ampliada.legenda ?? ''" size="xl" @close="ampliada = null">
        <img :src="imagens[ampliada.id]" alt="" class="img-fluid d-block mx-auto" />
    </Modal>

    <Modal v-if="modal" :title="editando ? $t('Editar álbum') : $t('Novo álbum')" @close="modal = false">
        <form id="form-album" class="d-grid gap-3" @submit.prevent="guardar">
            <Field v-model="campos.titulo" :label="$t('Título')" :error="errors.titulo" required />
            <Field v-model="campos.descricao" type="textarea" :rows="2" :label="$t('Descrição')" />
            <div class="row g-3">
                <div class="col-6"><Field v-model="campos.data" type="date" :label="$t('Data')" /></div>
                <div class="col-6"><Field v-model="campos.publico" :label="$t('Público')" :options="opcoesDe(['todos', 'funcionarios', 'professores', 'alunos', 'encarregados'])" required /></div>
            </div>
            <label class="form-check"><input v-model="campos.publicado" type="checkbox" class="form-check-input" /> <span class="form-check-label small">{{ $t('Publicado (visível para o público escolhido)') }}</span></label>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = false">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-album" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Guardar') }}</button>
        </template>
    </Modal>
</template>
