<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../../api';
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
import { formatDate } from '../../utils';

/**
 * Biblioteca: catálogo, empréstimos e reservas (gestão), e os empréstimos e reservas do leitor.
 */
const podeGerir = computed(() => auth.pode('biblioteca.gerir'));
const tabs = computed(() => [
    { value: 'catalogo', label: t('Catálogo') },
    ...(podeGerir.value ? [{ value: 'emprestimos', label: t('Empréstimos') }, { value: 'reservas', label: t('Reservas') }] : []),
    { value: 'meus', label: t('Os meus livros') },
]);
const tab = ref('catalogo');
const meus = ref(null);
const reservas = ref([]);
const leitores = ref([]);
const livroAlvo = ref(null);
const emprestimosRef = ref(null);
const catalogoRef = ref(null);
const { campos, errors, processing, reset, submit } = useForm();

async function carregarMeus() {
    const { data } = await api.get('/biblioteca/meus');
    meus.value = { emprestimos: data.data, reservas: data.reservas };
}

async function carregarReservas() {
    reservas.value = (await api.get('/biblioteca/reservas')).data.data;
}

onMounted(() => {
    carregarMeus();
    if (podeGerir.value) carregarReservas();
});

async function procurarLeitores(q = '') {
    leitores.value = (await api.get('/documentos/destinatarios', { params: { q } }).catch(() => ({ data: { data: { utilizadores: [] } } }))).data.data.utilizadores
        .map((user) => ({ value: user.id, label: `${user.name} (${user.email})` }));
}

function emprestar(livro) {
    livroAlvo.value = livro;
    reset({ livro_id: livro.id, user_id: null, devolver_ate: '' });
    procurarLeitores();
}

async function guardar() {
    if (await submit((dados) => api.post('/biblioteca/emprestimos', dados), t('Empréstimo registado.'))) {
        livroAlvo.value = null;
        catalogoRef.value?.recarregar();
        carregarReservas();
    }
}

async function devolver(emprestimo, recarregar) {
    await api.post(`/biblioteca/emprestimos/${emprestimo.id}/devolucao`);
    notify(t('Devolução registada.'));
    recarregar();
}

async function reservar(livro) {
    await api.post(`/biblioteca/livros/${livro.id}/reservas`).then(() => notify(t('Livro reservado.'))).catch((erro) => notify(erro.response?.data?.message ?? t('Não foi possível reservar.'), 'error'));
    carregarMeus();
}

async function cancelarReserva(reserva) {
    if (await confirmar(t('Cancelar a reserva?'), () => api.delete(`/biblioteca/reservas/${reserva.id}`), t('Reserva cancelada.'))) {
        carregarMeus();
        if (podeGerir.value) carregarReservas();
    }
}
</script>

<template>
    <PageHeader :title="$t('Biblioteca')" :subtitle="$t('Catálogo, empréstimos e reservas.')" />
    <Tabs v-model="tab" :tabs="tabs" />

    <RecursoCrud
        v-if="tab === 'catalogo'"
        ref="catalogoRef"
        endpoint="/biblioteca/livros"
        :titulo="$t('livro')"
        :pode-gerir="podeGerir"
        :padrao="{ exemplares: 1 }"
        :colunas="[
            { chave: 'titulo', label: $t('Título') },
            { chave: 'autor', label: $t('Autor') },
            { chave: 'categoria', label: $t('Categoria') },
            { chave: 'localizacao', label: $t('Estante') },
            { chave: 'disponiveis', label: $t('Disponíveis'), valor: (l) => `${l.disponiveis}/${l.exemplares}`, classe: 'text-center' },
        ]"
        :campos="[
            { chave: 'titulo', label: $t('Título'), obrigatorio: true, col: 'col-12' },
            { chave: 'autor', label: $t('Autor') },
            { chave: 'editora', label: $t('Editora') },
            { chave: 'isbn', label: 'ISBN', col: 'col-md-4' },
            { chave: 'ano', label: $t('Ano'), tipo: 'number', col: 'col-md-4' },
            { chave: 'exemplares', label: $t('Exemplares'), tipo: 'number', obrigatorio: true, col: 'col-md-4' },
            { chave: 'categoria', label: $t('Categoria') },
            { chave: 'localizacao', label: $t('Estante / localização') },
        ]"
    >
        <template #accoes="{ item }">
            <button v-if="podeGerir && item.disponiveis > 0" class="btn btn-sm btn-outline-primary" @click="emprestar(item)">{{ $t('Emprestar') }}</button>
            <button v-if="auth.pode('biblioteca.consultar') && item.disponiveis === 0" class="btn btn-sm btn-outline-secondary" @click="reservar(item)">{{ $t('Reservar') }}</button>
        </template>
    </RecursoCrud>

    <RecursoCrud
        v-else-if="tab === 'emprestimos'"
        ref="emprestimosRef"
        endpoint="/biblioteca/emprestimos"
        :filtros="[{ chave: 'estado', label: $t('Todos'), opcoes: [{ value: 'em_curso', label: $t('Em curso') }, { value: 'atrasados', label: $t('Em atraso') }, { value: 'devolvidos', label: $t('Devolvidos') }] }]"
        :colunas="[
            { chave: 'livro', label: $t('Livro'), valor: (e) => e.livro?.titulo },
            { chave: 'leitor', label: $t('Leitor'), valor: (e) => e.leitor?.name },
            { chave: 'emprestado_em', label: $t('Emprestado'), formato: 'data' },
            { chave: 'devolver_ate', label: $t('Devolver até'), formato: 'data' },
            { chave: 'devolvido_em', label: $t('Devolvido'), formato: 'data' },
        ]"
    >
        <template #accoes="{ item, recarregar }">
            <span v-if="!item.devolvido_em && item.devolver_ate < new Date().toISOString().slice(0, 10)" class="badge text-bg-danger me-2">{{ $t('Atrasado') }}</span>
            <button v-if="!item.devolvido_em" class="btn btn-sm btn-outline-success" @click="devolver(item, recarregar)">{{ $t('Devolver') }}</button>
        </template>
    </RecursoCrud>

    <div v-else-if="tab === 'reservas'" class="card">
        <ul class="list-group list-group-flush small">
            <li v-for="reserva in reservas" :key="reserva.id" class="list-group-item d-flex align-items-center gap-2">
                <span class="flex-grow-1">{{ reserva.livro?.titulo }} · {{ reserva.leitor?.name }}</span>
                <button class="btn btn-sm btn-light text-danger" @click="cancelarReserva(reserva)"><Icon name="x" :size="14" /></button>
            </li>
            <li v-if="!reservas.length" class="list-group-item text-body-secondary">{{ $t('Sem reservas activas.') }}</li>
        </ul>
    </div>

    <div v-else-if="meus" class="row g-4">
        <div class="col-lg-7">
            <div class="card">
                <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('Empréstimos') }}</h2>
                <ul class="list-group list-group-flush small">
                    <li v-for="e in meus.emprestimos" :key="e.id" class="list-group-item">
                        <strong>{{ e.livro?.titulo }}</strong> · {{ $t('devolver até {data}', { data: formatDate(e.devolver_ate) }) }}
                        <span v-if="e.devolvido_em" class="badge text-bg-light border ms-1">{{ $t('Devolvido') }}</span>
                    </li>
                    <li v-if="!meus.emprestimos.length" class="list-group-item text-body-secondary">{{ $t('Sem empréstimos.') }}</li>
                </ul>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card">
                <h2 class="card-header bg-surface h6 fw-semibold py-3 mb-0">{{ $t('Reservas') }}</h2>
                <ul class="list-group list-group-flush small">
                    <li v-for="r in meus.reservas" :key="r.id" class="list-group-item d-flex align-items-center">
                        <span class="flex-grow-1">{{ r.livro?.titulo }}</span>
                        <button class="btn btn-sm btn-light text-danger" @click="cancelarReserva(r)"><Icon name="x" :size="14" /></button>
                    </li>
                    <li v-if="!meus.reservas.length" class="list-group-item text-body-secondary">{{ $t('Sem reservas.') }}</li>
                </ul>
            </div>
        </div>
    </div>

    <Modal v-if="livroAlvo" :title="$t('Emprestar: {titulo}', { titulo: livroAlvo.titulo })" @close="livroAlvo = null">
        <form id="form-emprestimo" class="d-grid gap-3" @submit.prevent="guardar">
            <input type="search" class="form-control" :placeholder="$t('Pesquisar leitor pelo nome…')" @input="procurarLeitores($event.target.value)" />
            <Field v-model="campos.user_id" :label="$t('Leitor')" :options="leitores" :error="errors.user_id" required />
            <Field v-model="campos.devolver_ate" type="date" :label="$t('Devolver até (por omissão, 14 dias)')" :error="errors.devolver_ate" />
            <div v-if="errors.livro_id" class="small text-danger">{{ errors.livro_id }}</div>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="livroAlvo = null">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-emprestimo" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Emprestar') }}</button>
        </template>
    </Modal>
</template>
