<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import api from '../../api';
import EmptyState from '../../components/EmptyState.vue';
import Field from '../../components/Field.vue';
import Icon from '../../components/Icon.vue';
import Loading from '../../components/Loading.vue';
import Modal from '../../components/Modal.vue';
import FiltroActivo from '../../components/FiltroActivo.vue';
import PageHeader from '../../components/PageHeader.vue';
import Pagination from '../../components/Pagination.vue';
import Spinner from '../../components/Spinner.vue';
import { useForm, useLista } from '../../composables/useForm';
import { t } from '../../i18n';
import { auth } from '../../stores/auth';

const route = useRoute();
const { itens, meta, carregando, carregar } = useLista();
const turmas = ref([]);
const filtros = ref({ q: '', turma_id: route.query.turma_id ? Number(route.query.turma_id) : null, classe: route.query.classe ? Number(route.query.classe) : null, sem_turma: false, page: 1 });
const modal = ref(false);
const { campos, errors, processing, reset, submit } = useForm();

const opcoesTurma = computed(() => turmas.value.map((turma) => ({ value: turma.id, label: t('{nome} ({classe}.ª classe)', { nome: turma.nome, classe: turma.classe }) })));
const opcoesSexo = computed(() => [{ value: 'M', label: t('Masculino') }, { value: 'F', label: t('Feminino') }]);

const buscar = () => carregar(() => api.get('/alunos', { params: { ...filtros.value, sem_turma: filtros.value.sem_turma ? 1 : 0 } }));

let temporizador;
watch(() => [filtros.value.q, filtros.value.turma_id, filtros.value.classe, filtros.value.sem_turma], () => {
    clearTimeout(temporizador);
    temporizador = setTimeout(() => {
        filtros.value.page = 1;
        buscar();
    }, 300);
});

onMounted(async () => {
    buscar();
    turmas.value = (await api.get('/turmas')).data.data;
});

function novo() {
    reset({
        name: '', email: '', password: '', numero_matricula: '', data_nascimento: null, sexo: null, bi: '',
        naturalidade: '', morada: '', encarregado_nome: '', encarregado_contacto: '', turma_id: filtros.value.turma_id,
    });
    modal.value = true;
}

async function guardar() {
    const dados = { ...campos };
    if (!dados.numero_matricula) delete dados.numero_matricula;
    if (!dados.password) delete dados.password;

    const ok = await submit(() => api.post('/alunos', dados), t('Aluno registado e matriculado.'));
    if (ok) {
        modal.value = false;
        buscar();
    }
}
</script>

<template>
    <PageHeader :title="$t('Alunos')" :subtitle="$t('Cadastro completo, matrícula, encarregados de educação e histórico.')">
        <button v-if="auth.pode('alunos.gerir')" class="btn btn-primary" @click="novo"><Icon name="plus" :size="16" /> {{ $t('Novo aluno') }}</button>
    </PageHeader>
    <FiltroActivo v-if="filtros.classe" :texto="$t('Só os alunos da {n}.ª classe.', { n: filtros.classe })" :limpar="{ name: 'alunos' }" />

    <div class="card">
        <div class="card-header bg-surface d-flex flex-wrap align-items-center gap-2 py-3">
            <input v-model="filtros.q" type="search" class="form-control" style="max-width: 18rem" :placeholder="$t('Nome ou nº de matrícula…')" />
            <select v-model="filtros.turma_id" class="form-select" style="max-width: 15rem">
                <option :value="null">{{ $t('Todas as turmas') }}</option>
                <option v-for="opcao in opcoesTurma" :key="opcao.value" :value="opcao.value">{{ opcao.label }}</option>
            </select>
            <div class="form-check ms-1">
                <input id="sem-turma" v-model="filtros.sem_turma" type="checkbox" class="form-check-input" />
                <label for="sem-turma" class="form-check-label small text-body-secondary">{{ $t('Sem matrícula activa') }}</label>
            </div>
        </div>
        <Loading v-if="carregando" />
        <div v-else class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ $t('Nº matrícula') }}</th>
                        <th>{{ $t('Nome') }}</th>
                        <th>{{ $t('Sexo') }}</th>
                        <th>{{ $t('Turma actual') }}</th>
                        <th>{{ $t('Encarregado') }}</th>
                        <th>{{ $t('Estado') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="aluno in itens" :key="aluno.id">
                        <td class="font-monospace text-xs">{{ aluno.numero_matricula }}</td>
                        <td>
                            <RouterLink :to="{ name: 'aluno', params: { id: aluno.id } }" class="fw-medium link-underline-opacity-0 link-underline-opacity-75-hover">{{ aluno.name }}</RouterLink>
                        </td>
                        <td>{{ aluno.sexo ?? '—' }}</td>
                        <td>
                            <span v-if="aluno.matricula_actual" class="badge text-bg-primary bg-opacity-10 text-primary">{{ aluno.matricula_actual.turma.nome }}</span>
                            <span v-else class="badge text-bg-warning">{{ $t('Sem turma') }}</span>
                        </td>
                        <td class="text-body-secondary small">
                            {{ aluno.encarregado_nome ?? '—' }}<br v-if="aluno.encarregado_contacto" /><span class="text-xs">{{ aluno.encarregado_contacto }}</span>
                        </td>
                        <td>
                            <span class="badge" :class="aluno.ativo ? 'text-bg-success' : 'text-bg-danger'">{{ aluno.ativo ? $t('Activo') : $t('Desactivado') }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
            <EmptyState v-if="!itens.length" :message="$t('Nenhum aluno encontrado.')" />
        </div>
        <Pagination :meta="meta" @page="(p) => { filtros.page = p; buscar(); }" />
    </div>

    <Modal v-if="modal" :title="$t('Novo aluno')" size="lg" @close="modal = false">
        <form id="form-aluno" class="row g-3" @submit.prevent="guardar">
            <div class="col-12"><Field v-model="campos.name" :label="$t('Nome completo')" :error="errors.name" required /></div>
            <div class="col-sm-6"><Field v-model="campos.email" :label="$t('Email (acesso ao sistema)')" type="email" :error="errors.email" required /></div>
            <div class="col-sm-6">
                <Field v-model="campos.password" :label="$t('Palavra-passe inicial')" type="password" :error="errors.password" :hint="$t('Se vazio, será o nº de matrícula.')" />
            </div>
            <div class="col-sm-6">
                <Field v-model="campos.numero_matricula" :label="$t('Nº de matrícula')" :error="errors.numero_matricula" :hint="$t('Gerado automaticamente se vazio.')" />
            </div>
            <div class="col-sm-6">
                <Field v-model="campos.turma_id" :label="$t('Matricular na turma')" :options="opcoesTurma" :error="errors.turma_id" :vazio="$t('— Sem turma por agora —')" />
            </div>
            <div class="col-sm-6"><Field v-model="campos.data_nascimento" :label="$t('Data de nascimento')" type="date" :error="errors.data_nascimento" /></div>
            <div class="col-sm-6"><Field v-model="campos.sexo" :label="$t('Sexo')" :options="opcoesSexo" :error="errors.sexo" /></div>
            <div class="col-sm-6"><Field v-model="campos.bi" :label="$t('Nº do BI / Cédula')" :error="errors.bi" /></div>
            <div class="col-sm-6"><Field v-model="campos.naturalidade" :label="$t('Naturalidade')" :error="errors.naturalidade" /></div>
            <div class="col-12"><Field v-model="campos.morada" :label="$t('Morada')" :error="errors.morada" /></div>
            <div class="col-sm-6"><Field v-model="campos.encarregado_nome" :label="$t('Encarregado de educação')" :error="errors.encarregado_nome" /></div>
            <div class="col-sm-6"><Field v-model="campos.encarregado_contacto" :label="$t('Contacto do encarregado')" :error="errors.encarregado_contacto" /></div>
            <p class="col-12 text-xs text-body-secondary mb-0">{{ $t('Para dar acesso ao encarregado de educação, crie a conta na ficha do aluno, depois de o registar.') }}</p>
        </form>
        <template #footer>
            <button class="btn btn-outline-secondary" @click="modal = false">{{ $t('Cancelar') }}</button>
            <button class="btn btn-primary" form="form-aluno" :disabled="processing"><Spinner v-if="processing" /> {{ $t('Registar aluno') }}</button>
        </template>
    </Modal>
</template>
